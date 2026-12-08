"""Statistik dashboard panel: keuangan, murid, pembelajaran, penilaian, website.

Semua angka dibaca langsung dari Hostinger; agregat independen digabung dalam satu query.
Kegagalan pembacaan ditandai sebagai data belum tersedia, bukan angka nol.
"""
from datetime import date
from contextvars import ContextVar
import logging
import json

from django.db import connection, DatabaseError

_read_errors = ContextVar('dashboard_read_errors', default=None)
logger = logging.getLogger(__name__)

BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
         'Agustus', 'September', 'Oktober', 'November', 'Desember']
BULAN_PENDEK = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des']
HARI = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min']
URUT_BULAN = "FIELD(p.bulan," + ",".join(f"'{b}'" for b in BULAN) + ")"


def _q(sql, params=None, default=None):
    # Once a read fails, stop retrying every dashboard section on a broken link.
    # build() will mark the whole result unavailable instead of showing zeros.
    if _read_errors.get():
        return [] if default is None else default
    try:
        with connection.cursor() as c:
            c.execute(sql, params or [])
            cols = [d[0] for d in c.description]
            return [dict(zip(cols, r)) for r in c.fetchall()]
    except DatabaseError as exc:
        errors = _read_errors.get()
        if errors is None:
            raise
        errors.append(type(exc).__name__)
        logger.warning('Dashboard Hostinger: pembacaan database gagal (%s).', type(exc).__name__)
        return [] if default is None else default



def _batch_q(specs):
    """Several independent read-only summaries in one Hostinger round trip.

    Column names and ordering below are fixed by the application. Values still
    use driver parameters. No cache: every call reads the current database.
    """
    parts, values = [], []
    for index, (sql, params, columns, order) in enumerate(specs):
        fields = ','.join("'%s',d.`%s`" % (name, name) for name in columns)
        ordering = 'ORDER BY ' + order if order else ''
        parts.append(f"SELECT {index} AS dataset, JSON_OBJECT({fields}) AS payload, "
                     f"ROW_NUMBER() OVER ({ordering}) AS position FROM ({sql}) d")
        values.extend(params or [])
    rows = _q(' UNION ALL '.join(parts) + ' ORDER BY dataset, position', values)
    result = [[] for _ in specs]
    for row in rows:
        item = json.loads(row['payload'])
        # JSON encodes DATE as text; restore the type used by upcoming sessions.
        if item.get('tanggal'):
            item['tanggal'] = date.fromisoformat(item['tanggal'])
        result[int(row['dataset'])].append(item)
    return result


def _one(sql, params=None):
    rows = _q(sql, params)
    return rows[0] if rows else {}


def _n(v):
    return int(v or 0)


def _bulan_mundur(hari_ini, n):
    """n bulan terakhir (termasuk bulan ini), dari yang terlama: [(tahun, idx 1-12), ...]."""
    y, m = hari_ini.year, hari_ini.month
    out = []
    for _ in range(n):
        out.append((y, m))
        m -= 1
        if m == 0:
            y, m = y - 1, 12
    return out[::-1]


def _bars(rows, keys):
    """Skala batang: tinggi tiap segmen dalam persen dari nilai total terbesar."""
    puncak = max([sum(r[k] for k in keys) for r in rows] + [1])
    for r in rows:
        r['total'] = sum(r[k] for k in keys)
        for k in keys:
            r[k + '_pct'] = round(r[k] * 100 / puncak, 1)
    return rows


# Semua tagihan: Kelas Reguler/privat per murid (payment) + Kelas Mitra ke mitranya (partnerbill).
from .free_months import payment_exclusion_sql
from .package_billing import partner_exclusion_sql

SEMUA_TAGIHAN = ("(SELECT tahun, bulan, jumlah, jumlah_dibayar, status FROM report_card_app_payment p WHERE "
                 + payment_exclusion_sql("p")
                 + " UNION ALL SELECT tahun, bulan, jumlah, jumlah_dibayar, status FROM report_card_app_partnerbill b WHERE "
                 + partner_exclusion_sql("b") + ") x")

BUKAN_LEMBAGA = "COALESCE(g.billing_mode,'per_murid')<>'lembaga'"
VISIBLE_SESSIONS = ("((ls.class_group_id IS NOT NULL AND EXISTS"
                    " (SELECT 1 FROM report_card_app_classgroup g WHERE g.id=ls.class_group_id AND g.is_active=1))"
                    " OR (ls.class_group_id IS NULL AND NOT EXISTS"
                    " (SELECT 1 FROM users u WHERE u.backend_student_id=ls.student_id"
                    " AND u.role='student' AND u.is_active=0)))")


def _gabung_paket(rows, pending):
    """Satu daftar keuangan: paket terdaftar menyatu dengan pembayaran aktual."""
    combined = [dict(row) for row in rows]
    by_invoice = {r['id']: r for r in combined if r['jenis'] == 'murid'}
    for package in pending:
        if package['is_free']:
            continue
        tambahan = max(_n(package['price']) - _n(package.get('recognized_amount')), 0)
        if not tambahan:
            continue
        existing = by_invoice.get(package.get('recognized_invoice_id'))
        if existing:
            existing['forecast_on'] = package['starts_on']
            existing['jumlah'] += tambahan
            existing['sisa'] = max(existing['jumlah'] - existing['dibayar'], 0)
            if existing['sisa']:
                existing['status'] = 'belum'
            continue
        starts = package['starts_on']
        combined.append({
            'jenis': 'murid', 'id': 'paket-' + str(package['id']),
            'sid': package['sid'], 'gid': package.get('gid'), 'account_id': package.get('account_id'),
            'nama': package['nama'], 'grup': package['grup'],
            'program': 'Kelas Reguler' if package.get('gid') else 'Privat',
            'ym': starts.year * 12 + starts.month - 1,
            'bulan': BULAN[starts.month - 1], 'tahun': starts.year,
            'jumlah': tambahan, 'dibayar': 0, 'sisa': tambahan,
            'status': 'belum', 'gratis': False, 'nonaktif': False,
            'tanggal_bayar': None, 'forecast_on': starts, 'via': '', 'via_label': 'Belum dicatat',
            'periode': f"Paket {package['package_no']} · {package['session_quota']} pertemuan",
        })
    return combined


def _sumber_penghasilan(rows):
    """Pie total tagihan lunas/belum lunas; memakai periode/filter dashboard yang sama."""
    from math import cos, sin, pi
    from hashlib import sha256
    totals = {}
    for row in rows:
        amount = max(int(row.get('jumlah') or 0), 0)
        if not amount:
            continue
        name = 'Privat' if row.get('program') == 'Privat' else (row.get('grup') or 'Kelas lainnya')
        totals[name] = totals.get(name, 0) + amount
    total = sum(totals.values())
    known = {'1A': '#225ea8', '1B': '#218577', 'PPA': '#bc7824',
             'Privat': '#7752a3', 'Kelas Sukur': '#b44d67'}
    palette = ['#426d98', '#788b32', '#a76136', '#45818c', '#986394']
    segments, angle = [], -pi / 2
    for name, amount in sorted(totals.items(), key=lambda item: (-item[1], item[0])):
        end = angle + 2 * pi * amount / total
        x1, y1 = 100 + 94 * cos(angle), 100 + 94 * sin(angle)
        x2, y2 = 100 + 94 * cos(end), 100 + 94 * sin(end)
        path = f'M 100 100 L {x1:.4f} {y1:.4f} A 94 94 0 {int(end-angle > pi)} 1 {x2:.4f} {y2:.4f} Z'
        color = known.get(name, palette[int(sha256(name.encode()).hexdigest()[:8], 16) % len(palette)])
        segments.append({'nama': name, 'jumlah': amount, 'persen': round(amount * 100 / total, 1),
                         'warna': color, 'path': path, 'full': amount == total})
        angle = end
    return {'total': total, 'segments': segments}


def _kalender_keuangan(year, month, entries, undated=()):
    from calendar import Calendar
    from collections import defaultdict

    days = defaultdict(list)
    for day, row, amount in entries:
        if (day.year, day.month) == (year, month) and amount > 0:
            days[day.day].append({'nama': row['nama'], 'grup': row['grup'], 'amount': amount})
    return {
        'label': f"{BULAN[month - 1]} {year}",
        'total': sum(item['amount'] for items in days.values() for item in items),
        'undated': sum(undated),
        'weeks': [[{'day': day, 'items': days.get(day, []),
                    'total': sum(item['amount'] for item in days.get(day, []))}
                   for day in week] for week in Calendar().monthdayscalendar(year, month)],
    }


def _ringkasan_keuangan(rows, hari_ini):
    """Semua kartu, grafik, rincian bulan, dan kelas memakai daftar yang sama."""
    from .finance import _jumlahkan, _kelompok
    th, bl = hari_ini.year, BULAN[hari_ini.month - 1]
    receipts = [(r['tanggal_bayar'], r, r['dibayar']) for r in rows if r.get('tanggal_bayar')]
    grafik = []
    for y, m in _bulan_mundur(hari_ini, 12):
        month_rows = [r for r in rows if r['ym'] == y * 12 + m - 1]
        month_rows.sort(key=lambda r: (r['status'] == 'lunas', r['program'], r['grup'] or '', r['nama']))
        total = _jumlahkan(month_rows)
        grafik.append({
            'label': BULAN_PENDEK[m - 1], 'th': str(y)[2:], 'bulan': f"{BULAN[m - 1]} {y}",
            'diterima': total['diterima'], 'sisa': total['sisa'], 'n': total['n'], 'lunas': total['lunas'],
            'key': f"{y:04d}-{m:02d}", 'ym': y * 12 + m - 1,
            'calendar': _kalender_keuangan(y, m, receipts,
                         (r['dibayar'] for r in month_rows if not r.get('tanggal_bayar'))),
            'detail': {'total': total, 'rows': month_rows,
                       'penghasilan': _sumber_penghasilan(month_rows),
                       'per_program': _kelompok(month_rows, lambda r: r['program']),
                       'per_kelas': _kelompok(month_rows, lambda r: r['grup'] or '—', urut=lambda k: k['nama'])},
        })
    _bars(grafik, ['diterima', 'sisa'])
    current = grafik[-1]['detail']['total']
    total = _jumlahkan(rows)
    tunggakan = []
    for row in rows:
        if row['sisa'] > 0:
            item = dict(row)
            item['lama'] = th * 12 + hari_ini.month - 1 - row['ym']
            tunggakan.append(item)
    tunggakan.sort(key=lambda r: (-r['lama'], r['grup'] or '', r['nama']))
    terisi = [g for g in grafik if g['n']]
    next_year, next_month_index = divmod(th * 12 + hari_ini.month, 12)
    next_period = next_year * 12 + next_month_index
    next_invoices = [r for r in rows if r['ym'] == next_period]
    next_rows = [r for r in next_invoices if r['sisa'] > 0]
    estimates = [(r['forecast_on'], r, r['sisa']) for r in next_rows if r.get('forecast_on')]
    undated_estimates = [r['sisa'] for r in next_rows if not r.get('forecast_on')]
    billed_partners = {(r.get('pid'), r.get('gid')) for r in next_invoices if r['jenis'] == 'lembaga'}
    from calendar import monthrange
    for row in grafik[-1]['detail']['rows']:
        key = (row.get('pid'), row.get('gid'))
        if not row.get('calendar_recurring') or key in billed_partners or row['jumlah'] <= 0:
            continue
        billed_partners.add(key)
        paid = row.get('tanggal_bayar')
        if paid:
            day = min(paid.day, monthrange(next_year, next_month_index + 1)[1])
            estimates.append((date(next_year, next_month_index + 1, day), row, row['jumlah']))
        else:
            undated_estimates.append(row['jumlah'])
    forecast = _kalender_keuangan(next_year, next_month_index + 1, estimates, undated_estimates)
    return {
        'bulan_ini': f"{bl} {th}", 'tahun': th,
        'tagih_ini': current['ditagih'], 'bayar_ini': current['diterima'],
        'sisa_ini': current['sisa'], 'pct_ini': current['pct'],
        'n_ini': current['n'], 'lunas_ini': current['lunas'],
        'tahun_bayar': sum(r['dibayar'] for r in rows if r['tahun'] == th),
        'tahun_lalu_bayar': sum(r['dibayar'] for r in rows if r['tahun'] == th - 1),
        'total_bayar': total['diterima'], 'piutang': total['sisa'],
        'n_belum': len(tunggakan),
        'rata_bulanan': round(sum(g['diterima'] for g in terisi) / len(terisi)) if terisi else 0,
        'grafik': grafik, 'tunggakan': tunggakan, 'forecast_calendar': forecast,
    }


def _keuangan(hari_ini, selection=None):
    try:
        from .finance import _semua_tagihan
        invoices = _semua_tagihan()
        pending = _paket_belum_mulai(hari_ini)
        scheduled = {p['recognized_invoice_id']: p['starts_on'] for p in pending}
        for invoice in invoices:
            if invoice['jenis'] == 'murid' and invoice['id'] in scheduled:
                invoice['forecast_on'] = scheduled[invoice['id']]
        rows = _gabung_paket(invoices, pending)
        from .dashboard_finance_filter import filter_rows
        return _ringkasan_keuangan(filter_rows(rows, selection), hari_ini)
    except DatabaseError as exc:
        errors = _read_errors.get()
        if errors is None:
            raise
        errors.append(type(exc).__name__)
        logger.warning('Dashboard Hostinger: pembacaan keuangan gagal (%s).', type(exc).__name__)
        return {}


def _paket_belum_mulai(hari_ini):
    """Paket mendatang untuk prediksi; pembayaran aktual tetap dibaca apa adanya."""
    return _q(
        "SELECT bp.id, bp.account_id, bp.package_no, bp.session_quota, bp.price, bp.is_free, bp.starts_on,"
        " COALESCE(pay.paid_amount,0) paid_amount, COALESCE(pay.settled_amount,0) settled_amount,"
        " COALESCE(pay.recognized_amount,0) recognized_amount, pay.recognized_invoice_id,"
        " s.id sid, a.class_group_id gid, s.nama_lengkap nama, COALESCE(g.name,'Privat') grup"
        " FROM report_card_app_billingpackage bp"
        " JOIN report_card_app_billingaccount a ON a.id=bp.account_id AND a.enabled=1"
        " JOIN report_card_app_student s ON s.id=a.student_id"
        " LEFT JOIN report_card_app_classgroup g ON g.id=a.class_group_id"
        " LEFT JOIN (SELECT p.billing_package_id, SUM(COALESCE(p.jumlah_dibayar,0)) paid_amount,"
        " SUM(CASE WHEN p.status='lunas' THEN GREATEST(p.jumlah,COALESCE(p.jumlah_dibayar,0)) ELSE COALESCE(p.jumlah_dibayar,0) END) settled_amount,"
        f" SUM(CASE WHEN {payment_exclusion_sql('p')} THEN p.jumlah ELSE 0 END) recognized_amount,"
        f" MAX(CASE WHEN {payment_exclusion_sql('p')} THEN p.id ELSE NULL END) recognized_invoice_id"
        " FROM report_card_app_payment p WHERE p.billing_package_id IS NOT NULL GROUP BY p.billing_package_id) pay ON pay.billing_package_id=bp.id"
        " WHERE bp.state='planned' AND bp.starts_on>%s"
        " AND (g.id IS NULL OR g.is_active=1)"
        " AND NOT EXISTS (SELECT 1 FROM users u WHERE u.backend_student_id=s.id AND u.role='student' AND u.is_active=0)"
        " AND NOT EXISTS (SELECT 1 FROM report_card_app_billingpackage earlier"
        " WHERE earlier.account_id=a.id AND earlier.package_no<bp.package_no AND earlier.state IN ('active','planned'))"
        " ORDER BY bp.starts_on, s.nama_lengkap, bp.id", [hari_ini])


def _murid(hari_ini):
    _batchrows = _batch_q([
        (
            "SELECT SUM(is_active=1) aktif, SUM(is_active=0) nonaktif FROM users WHERE role='student'",
            None,
            ['aktif', 'nonaktif'], '',
        ),
        (
            "SELECT CASE s.program WHEN 'privat' THEN 'Privat' WHEN 'classroom' THEN 'Classroom' ELSE 'Lainnya' END label,"
                 " COUNT(*) n FROM report_card_app_student s LEFT JOIN users u ON u.backend_student_id=s.id"
                 " WHERE COALESCE(u.is_active,1)=1 GROUP BY label ORDER BY n DESC",
            None,
            ['label', 'n'], 'n DESC',
        ),
        (
            "SELECT g.id, g.name label, g.meetings_per_month, COUNT(s.id) n FROM report_card_app_classgroup g"
                  " LEFT JOIN report_card_app_student s ON s.class_group_id=g.id"
                  " AND NOT EXISTS (SELECT 1 FROM users u WHERE u.backend_student_id=s.id AND u.role='student' AND u.is_active=0)"
                  " WHERE g.is_active=1"
                  " GROUP BY g.id, g.name, g.meetings_per_month ORDER BY g.name",
            None,
            ['id', 'label', 'meetings_per_month', 'n'], 'label',
        ),
        (
            "SELECT COALESCE(NULLIF(s.cefr_level,''),'Belum diisi') label, COUNT(*) n FROM report_card_app_student s"
              " LEFT JOIN users u ON u.backend_student_id=s.id WHERE COALESCE(u.is_active,1)=1"
              " GROUP BY label ORDER BY label='Belum diisi', label",
            None,
            ['label', 'n'], "label='Belum diisi',label",
        ),
        (
            "SELECT status, COUNT(*) n FROM inquiries GROUP BY status",
            None,
            ['status', 'n'], 'status',
        ),
        (
            "SELECT COUNT(*) n FROM inquiries WHERE created_at >= %s",
            [hari_ini.replace(day=1)],
            ['n'], '',
        ),
        (
            "SELECT SUM(is_active=1) aktif, COUNT(*) total FROM report_card_app_instructor",
            None,
            ['aktif', 'total'], '',
        ),
    ])
    akun = (_batchrows[0][0] if _batchrows[0] else {})
    program = _batchrows[1]
    kelompok = _batchrows[2]
    cefr = _batchrows[3]
    daftar = _batchrows[4]
    daftar_baru = (_batchrows[5][0] if _batchrows[5] else {})
    instruktur = (_batchrows[6][0] if _batchrows[6] else {})
    for lst in (program, kelompok, cefr):
        top = max([_n(r['n']) for r in lst] + [1])
        for r in lst:
            r['n'] = _n(r['n'])
            r['pct'] = round(r['n'] * 100 / top)
    return {
        'aktif': _n(akun.get('aktif')), 'nonaktif': _n(akun.get('nonaktif')),
        'program': program, 'kelompok': kelompok, 'cefr': cefr,
        'daftar': {r['status']: _n(r['n']) for r in daftar}, 'daftar_baru': _n(daftar_baru.get('n')),
        'instruktur_aktif': _n(instruktur.get('aktif')), 'instruktur_total': _n(instruktur.get('total')),
    }


def _belajar(hari_ini):
    awal = hari_ini.replace(day=1)
    _batchrows = _batch_q([
        (
            "SELECT DATE_FORMAT(tanggal,'%%Y-%%m') m, SUM(status='completed') selesai,"
        " SUM(status<>'completed' OR status IS NULL) terjadwal FROM report_card_app_lessonsession ls"
        f" WHERE tanggal IS NOT NULL AND {VISIBLE_SESSIONS} GROUP BY m",
            None,
            ['m', 'selesai', 'terjadwal'], 'm',
        ),
        (
            "SELECT COUNT(*) total, SUM(status='completed') selesai,"
                " SUM(tanggal BETWEEN %s AND LAST_DAY(%s)) bulan_ini,"
                " SUM(tanggal BETWEEN %s AND LAST_DAY(%s) AND status='completed') bulan_ini_selesai,"
                " SUM(tanggal >= %s AND COALESCE(status,'')<>'completed') akan_datang,"
                " SUM(tanggal < %s AND COALESCE(status,'')<>'completed') lewat_belum_selesai"
                f" FROM report_card_app_lessonsession ls WHERE {VISIBLE_SESSIONS}",
            [awal, awal, awal, awal, hari_ini, hari_ini],
            ['total', 'selesai', 'bulan_ini', 'bulan_ini_selesai', 'akan_datang', 'lewat_belum_selesai'], '',
        ),
        (
            "SELECT ls.id, ls.tanggal, ls.topik, COALESCE(g.name, s.nama_lengkap) siapa"
                 " FROM report_card_app_lessonsession ls LEFT JOIN report_card_app_student s ON s.id=ls.student_id"
                 " LEFT JOIN report_card_app_classgroup g ON g.id=ls.class_group_id"
                 " WHERE ls.tanggal >= %s AND COALESCE(ls.status,'')<>'completed'"
                 f" AND {VISIBLE_SESSIONS}"
                 " ORDER BY ls.tanggal, ls.id LIMIT 6",
            [hari_ini],
            ['id', 'tanggal', 'topik', 'siapa'], 'tanggal,id',
        ),
        (
            "SELECT kind, SUM(status='published') terbit, SUM(status<>'published') draf FROM report_card_app_libraryitem GROUP BY kind ORDER BY terbit DESC",
            None,
            ['kind', 'terbit', 'draf'], 'terbit DESC',
        ),
        (
            "SELECT (SELECT COUNT(*) FROM report_card_app_librarytopic) topik,"
        " (SELECT COUNT(*) FROM report_card_app_sessionlibrary) tautan_sesi,"
        " (SELECT COUNT(DISTINCT library_item_id) FROM report_card_app_sessionlibrary) item_dipakai,"
        " (SELECT COUNT(*) FROM library_guides) panduan,"
        " (SELECT COUNT(*) FROM library_guide_steps) langkah_panduan,"
        " (SELECT COUNT(*) FROM library_guide_progress) panduan_dikerjakan,"
        " (SELECT SUM(is_published=1) FROM learning_activities) paket_terbit,"
        " (SELECT COUNT(*) FROM learning_activities) paket_total,"
        " (SELECT COUNT(*) FROM report_card_app_learningmaterial) materi,"
        " (SELECT COUNT(*) FROM report_card_app_assignmenttemplate) template,"
        " (SELECT COUNT(*) FROM report_card_app_individualassignment) tugas",
            None,
            ['topik', 'tautan_sesi', 'item_dipakai', 'panduan', 'langkah_panduan', 'panduan_dikerjakan', 'paket_terbit', 'paket_total', 'materi', 'template', 'tugas'], '',
        ),
    ])
    rows = {r['m']: r for r in _batchrows[0]}
    grafik = []
    bulan = _bulan_mundur(hari_ini, 7)
    y, m = hari_ini.year, hari_ini.month
    for _ in range(2):  # 2 bulan ke depan (sesi yang sudah dijadwalkan)
        m += 1
        if m == 13:
            y, m = y + 1, 1
        bulan.append((y, m))
    for y, m in bulan:
        r = rows.get(f"{y}-{m:02d}", {})
        grafik.append({'label': BULAN_PENDEK[m - 1], 'th': str(y)[2:], 'bulan': f"{BULAN[m - 1]} {y}",
                       'selesai': _n(r.get('selesai')), 'terjadwal': _n(r.get('terjadwal')),
                       'kini': (y, m) == (hari_ini.year, hari_ini.month)})
    _bars(grafik, ['selesai', 'terjadwal'])

    sesi = (_batchrows[1][0] if _batchrows[1] else {})
    berikut = _batchrows[2]
    pustaka = _batchrows[3]
    for p in pustaka:
        p['terbit'], p['draf'] = _n(p['terbit']), _n(p['draf'])
    lain = (_batchrows[4][0] if _batchrows[4] else {})
    for b in berikut:
        t = b['tanggal']
        b['tgl'] = f"{HARI[t.weekday()]}, {t.day} {BULAN_PENDEK[t.month - 1]}" if t else '—'
    artikel = sum(p['terbit'] for p in pustaka if p['kind'] == 'artikel')
    return {'artikel_terbit': artikel, 'media_terbit': sum(p['terbit'] for p in pustaka) - artikel,
            'draf': sum(p['draf'] for p in pustaka),
            'grafik': grafik, 'sesi': {k: _n(v) for k, v in sesi.items()}, 'berikut': berikut,
            'pustaka': pustaka, 'lain': {k: _n(v) for k, v in lain.items()}}


def _nilai(hari_ini):
    awal = hari_ini.replace(day=1)
    _batchrows = _batch_q([
        (
            "SELECT COUNT(*) total, SUM(assessed_on >= %s) bulan_ini, AVG(score) rata,"
                 " COUNT(DISTINCT student_id) murid, COUNT(DISTINCT skill_key) skill"
                 " FROM bloom_skill_assessments",
            [awal],
            ['total', 'bulan_ini', 'rata', 'murid', 'skill'], '',
        ),
        (
            "SELECT ROUND(score/20) bintang, COUNT(*) n FROM bloom_skill_assessments GROUP BY bintang",
            None,
            ['bintang', 'n'], 'bintang',
        ),
        (
            "SELECT (SELECT COUNT(*) FROM bloom_indicators) indikator,"
        " (SELECT COUNT(*) FROM bloom_session_skills) skill_sesi,"
        " (SELECT COUNT(*) FROM submissions) jawaban,"
        " (SELECT SUM(score IS NULL) FROM submissions) belum_dinilai,"
        " (SELECT COUNT(*) FROM report_card_app_quizresult) kuis,"
        " (SELECT ROUND(AVG(best_score*100/NULLIF(total,0))) FROM report_card_app_quizresult) kuis_rata,"
        " (SELECT COUNT(*) FROM report_card_app_reportcard) rapor,"
        " (SELECT COUNT(*) FROM student_learning_profiles) profil",
            None,
            ['indikator', 'skill_sesi', 'jawaban', 'belum_dinilai', 'kuis', 'kuis_rata', 'rapor', 'profil'], '',
        ),
    ])
    bloom = (_batchrows[0][0] if _batchrows[0] else {})
    sebaran = {_n(r['bintang']): _n(r['n']) for r in _batchrows[1]}
    total = sum(sebaran.values()) or 1
    bintang = [{'bintang': b, 'n': sebaran.get(b, 0), 'pct': round(sebaran.get(b, 0) * 100 / total)} for b in range(5, 0, -1)]
    lain = (_batchrows[2][0] if _batchrows[2] else {})
    rata = bloom.get('rata')
    return {'total': _n(bloom.get('total')), 'bulan_ini': _n(bloom.get('bulan_ini')),
            'rata_bintang': round(float(rata) / 20, 1) if rata is not None else None,
            'murid': _n(bloom.get('murid')), 'skill': _n(bloom.get('skill')),
            'bintang': bintang, 'lain': {k: (None if v is None else _n(v)) for k, v in lain.items()}}


def _website():
    return {k: _n(v) for k, v in _one(
        "SELECT (SELECT SUM(is_active=1) FROM report_card_app_homeposter) poster_aktif,"
        " (SELECT COUNT(*) FROM report_card_app_homeposter) poster,"
        " (SELECT SUM(status='published') FROM blog_articles) blog_terbit,"
        " (SELECT COUNT(*) FROM blog_articles) blog,"
        " (SELECT COUNT(*) FROM report_card_app_carouselslide) slide").items()}


def build(force=False, finance_selection=None):
    """Selalu LIVE: dihitung ulang dari database Hostinger tiap dashboard dibuka (tanpa cache)."""
    hari_ini = date.today()
    errors = []
    token = _read_errors.set(errors)
    base = {'hari_ini': hari_ini, 'hari_ini_teks': f"{hari_ini.day} {BULAN[hari_ini.month - 1]} {hari_ini.year}"}
    try:
        from .student_growth import read_rows
        data = {'growth_rows': read_rows(), 'uang': _keuangan(hari_ini, finance_selection), 'murid': _murid(hari_ini),
                'belajar': _belajar(hari_ini), 'nilai': _nilai(hari_ini), 'web': _website()}
        return {**base, 'data_unavailable': True} if errors else {**base, **data, 'data_unavailable': False}
    finally:
        _read_errors.reset(token)
