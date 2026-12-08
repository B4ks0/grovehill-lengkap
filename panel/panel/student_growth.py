"""Recorded student growth, independent from invoices, grants or account count.

Use canonical student.created_at, never profile.updated_at or first payment.
Class filtering describes current membership, not an invented transfer history.
"""
from datetime import date, timedelta
import math
import json

MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']
PERIODS = [('all','Sejak awal'),('month','Bulan ini'),('30','30 hari'),
           ('90','90 hari'),('12m','12 bulan'),('custom','Pilih tanggal')]


def read_rows():
    from .dashboard_stats import _q
    return _q("""
        SELECT DATE(s.created_at) recorded_on,
               CASE WHEN g.id IS NOT NULL AND g.is_active=0 THEN 'arsip'
                    WHEN s.class_group_id IS NOT NULL THEN CONCAT('kelas:',s.class_group_id)
                    WHEN s.program='classroom' THEN 'belum-kelas'
                    ELSE 'privat' END cohort,
               MAX(g.name) group_name, COUNT(*) added,
               JSON_ARRAYAGG(JSON_OBJECT(
                   'id',s.id, 'name',s.nama_lengkap,
                   'class_label',CASE WHEN g.name IS NOT NULL THEN g.name
                       WHEN s.class_group_id IS NOT NULL THEN CONCAT('Kelas #',s.class_group_id)
                       WHEN s.program='classroom' THEN 'Belum masuk kelas' ELSE 'Privat' END,
                   'active',CASE WHEN g.is_active=0 OR EXISTS (
                       SELECT 1 FROM users u WHERE u.backend_student_id=s.id
                        AND u.role='student' AND u.is_active=0) THEN 0 ELSE 1 END
               )) members_json,
               SUM(CASE WHEN g.is_active=0 OR EXISTS (
                   SELECT 1 FROM users u WHERE u.backend_student_id=s.id
                    AND u.role='student' AND u.is_active=0) THEN 0 ELSE 1 END) active
        FROM report_card_app_student s
        LEFT JOIN report_card_app_classgroup g ON g.id=s.class_group_id
        GROUP BY recorded_on, cohort ORDER BY recorded_on, cohort
    """)


def _date(value):
    try:
        return date.fromisoformat(value or '')
    except (ValueError, TypeError):
        return None


def _month_start(d, offset=0):
    n=d.year*12+d.month-1+offset
    return date(n//12,n%12+1,1)


def summarize(params, rows, groups, today=None):
    today = today or date.today()
    choices = [{'value':'kelas:'+str(g['id']), 'label':g.get('label',g.get('name',''))} for g in groups]
    choices.append({'value':'privat','label':'Privat'})
    seen = {r['cohort'] for r in rows}
    if 'belum-kelas' in seen:choices.append({'value':'belum-kelas','label':'Belum masuk kelas'})
    if 'arsip' in seen:choices.append({'value':'arsip','label':'Riwayat kelas nonaktif'})
    # Retain a recorded cohort even if its class row no longer exists.
    known={c['value'] for c in choices}
    for row in rows:
        if row['cohort'] not in known:
            choices.append({'value':row['cohort'],'label':row['group_name'] or 'Kelas tanpa data'})
            known.add(row['cohort'])
    allowed={c['value'] for c in choices}
    selected=(set(params.getlist('growth_class')) & allowed if params.get('growth_filter')=='1' else allowed)
    for choice in choices:choice['checked']=choice['value'] in selected
    relevant=[dict(r) for r in rows if r['cohort'] in selected]
    for row in relevant:
        raw = row.get('members_json') or []
        row['members'] = json.loads(raw) if isinstance(raw, str) else raw
    dated=[r for r in relevant if r['recorded_on'] and r['recorded_on']<=today]
    missing=sum(int(r['added']) for r in relevant if not r['recorded_on'])
    future=sum(int(r['added']) for r in relevant if r['recorded_on'] and r['recorded_on']>today)
    first=min((r['recorded_on'] for r in dated),default=today)
    period=params.get('growth_period','all')
    if period not in dict(PERIODS):period='all'
    end=today;warning=''
    if period=='month':start=today.replace(day=1)
    elif period in ('30','90'):start=today-timedelta(days=int(period)-1)
    elif period=='12m':start=_month_start(today,-11)
    elif period=='custom':
        start=_date(params.get('growth_from'));end=_date(params.get('growth_to'))
        if not start or not end:
            start,end=first,today;warning='Lengkapi kedua tanggal untuk memilih rentang sendiri.'
        elif end<start:
            start,end=end,start;warning='Urutan tanggal disesuaikan dari yang paling awal.'
        end=min(end,today)
        if start>end:start=end;warning='Data hanya ditampilkan sampai hari ini.'
    else:start=first
    before=sum(int(r['added']) for r in dated if r['recorded_on']<start)
    added=sum(int(r['added']) for r in dated if start<=r['recorded_on']<=end)
    ending=before+added
    span=(end-start).days+1
    mode='day' if span<=31 else ('week' if span<=100 else ('month' if span<=1100 else 'year'))
    buckets=[];cursor=start
    while cursor<=end:
        if mode=='day':next_date=cursor+timedelta(days=1);label=f'{cursor.day} {MONTHS[cursor.month-1]}'
        elif mode=='week':next_date=cursor+timedelta(days=7);label=f'{cursor.day} {MONTHS[cursor.month-1]}'
        elif mode=='month':next_date=_month_start(cursor,1);label=f'{MONTHS[cursor.month-1]} {cursor.year}'
        else:next_date=date(cursor.year+1,1,1);label=str(cursor.year)
        stop=min(end,next_date-timedelta(days=1))
        count=sum(int(r['added']) for r in dated if cursor<=r['recorded_on']<=stop)
        cumulative=(buckets[-1]['total'] if buckets else before)+count
        detail_label=f'{cursor.day} {MONTHS[cursor.month-1]} {cursor.year}'
        if stop != cursor:detail_label+=f' – {stop.day} {MONTHS[stop.month-1]} {stop.year}'
        members = [member for row in dated if cursor <= row['recorded_on'] <= stop
                   for member in row['members']]
        members.sort(key=lambda member: (member['name'].casefold(), member['id']))
        buckets.append({'label':label,'detail_label':detail_label,'from':cursor,'to':stop,
                        'added':count,'total':cumulative,'members':members,
                        'members_id':'growth-members-'+cursor.isoformat()})
        cursor=next_date
    # Fixed SVG viewBox; coordinates are integers and never locale-formatted decimals.
    ceiling=max(ending,1);n=len(buckets);points=[]
    for i,bucket in enumerate(buckets):
        bucket['x']=round(45+i*690/max(n-1,1)) if n>1 else 390
        bucket['y']=round(190-bucket['total']*155/ceiling)
        step=max(1,math.ceil(n/8))
        bucket['label_visible']=i in (0,n-1) or (i%step==0 and n-1-i>=step)
        points.append(f"{bucket['x']},{bucket['y']}")
    return {'choices':choices,'all':selected==allowed,'period':period,'periods':PERIODS,
            'from':start.isoformat(),'to':end.isoformat(),
            'from_label':f'{start.day} {MONTHS[start.month-1]} {start.year}',
            'to_label':f'{end.day} {MONTHS[end.month-1]} {end.year}','before':before,'added':added,
            'total':ending,'percent':round(added*100/before,1) if before else None,
            'active_now':sum(int(r['active']) for r in dated),'missing':missing,'future':future,
            'first':first if dated else None,'latest':max((r['recorded_on'] for r in dated),default=None),
            'rows':buckets,'points':' '.join(points),'ceiling':ceiling,
            'mid':round(ceiling/2),'warning':warning,'has_data':bool(dated),
            'resolution':{'day':'harian','week':'mingguan','month':'bulanan','year':'tahunan'}[mode]}
