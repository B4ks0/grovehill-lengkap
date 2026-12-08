"""Paket pertemuan lintas bulan. Django dan Laravel memakai engine MySQL yang sama."""
from datetime import date
from django.db import connection,transaction
from django.db.models import Q,Exists,OuterRef
from django.utils import timezone
from django.core.exceptions import ValidationError
from .models import (BillingAccount as Account,BillingPackage as Package,BillingGrant as Grant,
                     ReportCardAppStudent as Student,ReportCardAppClassgroup as Group,
                     ReportCardAppLessonsession as Session,ReportCardAppPayment as Pay,Users,Partner)
from .student_visibility import active_students

BULAN=['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember']


def ensure_accounts():
    """Buat pengaturan hanya ketika sudah ada sumber sesi. Harga yang belum diketahui tetap nol."""
    existing=set(Account.objects.values_list('source_key',flat=True))
    groups=Group.objects.in_bulk();partners=Partner.objects.in_bulk()
    sessions=list(Session.objects.values('student_id','class_group_id','tanggal').order_by('tanggal','id'))
    student_sessions={};group_sessions={}
    for s in sessions:
        target=group_sessions if s['class_group_id'] else student_sessions
        target.setdefault(s['class_group_id'] or s['student_id'],[]).append(s['tanggal'])
    latest_prices={}
    for pay in Pay.objects.values('student_id','tahun','bulan','jumlah'):
        if pay['bulan'] not in BULAN:continue
        stamp=(pay['tahun'],BULAN.index(pay['bulan']))
        if pay['student_id'] not in latest_prices or stamp>latest_prices[pay['student_id']][0]:latest_prices[pay['student_id']]=(stamp,pay['jumlah'])
    now=timezone.now()
    valid_keys=set()
    for s in active_students():
        g=groups.get(s.class_group_id)
        if g and g.billing_mode=='lembaga':continue
        key=f'student:{s.pk}:'+ (f'class:{g.pk}' if g else 'private')
        valid_keys.add(key)
        if key in existing:continue
        dates=group_sessions.get(g.pk,[]) if g else student_sessions.get(s.pk,[])
        if g:dates=[d for d in dates if d>=s.created_at.date()]
        if not dates:continue
        Account.objects.get_or_create(source_key=key,defaults=dict(student_id=s.pk,class_group_id=g.pk if g else None,label=g.name if g else 'Privat',anchor_date=dates[0],session_quota=g.meetings_per_month if g else 8,price=g.fee_per_student if g else latest_prices.get(s.pk,(None,0))[1],excused_limit=2,enabled=True,created_at=now,updated_at=now))
    for g in groups.values():
        if not g.is_active or g.billing_mode!='lembaga':continue
        key=f'class:{g.pk}:partner:{g.partner_id or 0}'
        valid_keys.add(key)
        if key in existing:continue
        dates=group_sessions.get(g.pk,[])
        if not dates:continue
        partner=partners.get(g.partner_id)
        Account.objects.get_or_create(source_key=key,defaults=dict(class_group_id=g.pk,partner_id=g.partner_id,label=g.name,anchor_date=dates[0],session_quota=(1 if partner.siklus=='per_sesi' else partner.pertemuan_per_siklus) if partner else g.meetings_per_month,price=partner.nilai_kesepakatan if partner else 0,excused_limit=0,enabled=True,created_at=now,updated_at=now))

    Account.objects.exclude(source_key__in=valid_keys).filter(enabled=True).update(enabled=False,updated_at=now)


@transaction.atomic
def refresh(account_id=None,*,provision=False):
    if provision:ensure_accounts()
    with connection.cursor() as c:
        c.execute('CALL gh_refresh_billing(%s,%s)',[account_id,timezone.now().date()])
        while c.nextset():pass


def live_accounts():
    inactive=Users.objects.filter(role='student',is_active=0).exclude(backend_student_id=None).values('backend_student_id')
    return Account.objects.filter(enabled=True).exclude(student_id__in=inactive)


def current_package(account):
    packages=Package.objects.filter(account=account).order_by('package_no')
    return packages.filter(state='active').first() or packages.exclude(state='completed').first() or packages.last()


def payment_exclusion_sql(alias='p'):
    """Penerimaan dan tagihan yang disiapkan terlihat; paket gratis tetap dikecualikan."""
    return (f"(COALESCE({alias}.status,'')<>'batal' AND ({alias}.status='lunas' OR COALESCE({alias}.jumlah_dibayar,0)>0 OR "
            f"({alias}.billing_package_id IS NOT NULL AND EXISTS(SELECT 1 FROM report_card_app_billingpackage bp WHERE bp.id={alias}.billing_package_id AND bp.is_free=0 AND (bp.state IN ('active','completed') OR {alias}.prepared_on IS NOT NULL))) OR "
            f"({alias}.billing_package_id IS NULL AND NOT EXISTS(SELECT 1 FROM report_card_app_classroomfreemonth fm WHERE fm.student_id={alias}.student_id AND fm.enabled=1 AND YEAR(fm.period_start)={alias}.tahun AND ELT(MONTH(fm.period_start),"+
            ','.join("'"+b+"'" for b in BULAN)+f")={alias}.bulan))))")


def chargeable_payments(qs=None):
    qs=Pay.objects.all() if qs is None else qs
    paid=Q(status='lunas')|Q(jumlah_dibayar__gt=0)
    active=Package.objects.filter(pk=OuterRef('billing_package_id'),is_free=False).filter(Q(state__in=['active','completed']) | Q(pk__in=Pay.objects.filter(prepared_on__isnull=False).values('billing_package_id')))
    from .models import ClassroomFreeMonth
    from django.db.models import Case, When, Value, CharField
    month_label = Case(*[When(period_start__month=i + 1, then=Value(name))
                        for i, name in enumerate(BULAN)], output_field=CharField())
    free = ClassroomFreeMonth.objects.filter(enabled=True, student_id=OuterRef('student_id'),
        period_start__year=OuterRef('tahun')).annotate(month_name=month_label).filter(month_name=OuterRef('bulan'))
    return qs.exclude(status='batal').filter(paid | Exists(active) | (Q(billing_package_id__isnull=True) & ~Exists(free)))


def decorate(account):
    s=Student.objects.filter(pk=account.student_id).first() if account.student_id else None
    account.student_name=s.nama_lengkap if s else account.label
    account.program='classroom' if account.class_group_id else 'privat'
    account.current=current_package(account)
    if account.current:
        account.current.remaining=max(0,account.current.session_quota-account.current.used_sessions)
        account.current.invoice=Pay.objects.filter(billing_package_id=account.current.pk).first()
    return account


def validate_grant(grant):
    # package_count=0 means no end package; positive values remain limited grants.
    if grant.package_count not in (0,1,2) or grant.from_package<1:
        raise ValidationError('Pilih 1, 2 paket, atau tanpa batas; mulai dari paket ke-1 atau setelahnya.')
    if not grant.account.student_id:
        raise ValidationError('Gratis per anak berlaku untuk Privat atau Classroom yang ditagih per anak.')
    others=list(Grant.objects.filter(account=grant.account,enabled=True).exclude(pk=grant.pk))
    total=sum(g.package_count for g in others)
    if grant.enabled and grant.package_count and total+grant.package_count>2:
        raise ValidationError('Maksimal dua paket untuk gratis terbatas. Gunakan tanpa batas jika memang disetujui.')
    end=grant.from_package+grant.package_count if grant.package_count else float('inf')
    if grant.enabled:
        for other in others:
            other_end=other.from_package+other.package_count if other.package_count else float('inf')
            if grant.from_package<other_end and other.from_package<end:
                raise ValidationError('Paket ini sudah memiliki ketentuan gratis. Edit ketentuan yang ada.')
    affected=Package.objects.filter(account=grant.account,package_no__gte=grant.from_package)
    if grant.package_count:affected=affected.filter(package_no__lt=end)
    if grant.enabled and Pay.objects.filter(billing_package_id__in=affected.values('id')).filter(Q(status='lunas')|Q(jumlah_dibayar__gt=0)).exists():
        raise ValidationError('Paket ini sudah menerima pembayaran. Pilih paket berikutnya.')
    if grant.pk:
        old=Grant.objects.get(pk=grant.pk)
        if (old.from_package,old.package_count,old.enabled)!=(grant.from_package,grant.package_count,grant.enabled):
            used=Package.objects.filter(account=old.account,package_no__gte=old.from_package,used_sessions__gt=0)
            if old.package_count:used=used.filter(package_no__lt=old.from_package+old.package_count)
            # Extensions are safe; removing an already-used benefit is not.
            if grant.enabled:
                removed=Q(package_no__lt=grant.from_package)
                if grant.package_count:removed |= Q(package_no__gte=end)
                used=used.filter(removed)
            if used.exists():
                raise ValidationError('Manfaat yang sudah dipakai tidak boleh dihapus atau dipindahkan.')


def validate_payment_form(form,data):
    value=data.get('billing_package_id') or getattr(form.instance,'billing_package_id',None)
    if value:
        pkg=Package.objects.select_related('account').filter(pk=value).first()
        student=data.get('student')
        if not pkg or not student or pkg.account.student_id!=student.pk:form.add_error('billing_package_id','Paket tidak cocok dengan pelajar.');return
        if pkg.is_free and not (getattr(form.instance,'jumlah_dibayar',0)>0):form.add_error(None,'Paket ini gratis; pengaturan gratis dikelola dari Gratis paket.');return
        if pkg.starts_on:data['bulan']=BULAN[pkg.starts_on.month-1];data['tahun']=pkg.starts_on.year
    elif not form.instance.pk:
        form.add_error(None,'Buat tagihan dari halaman Paket belajar agar kuota dan tanggal awalnya tercatat.')


def refresh_after_source_change(sender,instance,**kwargs):
    if kwargs.get('raw'):return
    def run():
        try:refresh(provision=True)
        except Exception:
            # Perubahan data utama tidak hilang; halaman keuangan akan mencoba sinkronisasi kembali.
            import logging;logging.getLogger(__name__).exception('Sinkronisasi paket setelah perubahan sesi belum berhasil')
    transaction.on_commit(run)


def partner_exclusion_sql(alias='b'):
    return (f"({alias}.status='lunas' OR COALESCE({alias}.jumlah_dibayar,0)>0 OR {alias}.billing_package_id IS NULL OR EXISTS(SELECT 1 FROM report_card_app_billingpackage bp WHERE bp.id={alias}.billing_package_id AND bp.is_free=0 AND bp.state IN ('active','completed')))")


# Perubahan kesepakatan kelas/mitra diterapkan ke paket yang belum terbit.
def capture_terms(sender, instance, **kwargs):
    if kwargs.get('raw') or not instance.pk:return
    fields=('fee_per_student','meetings_per_month') if sender is Group else ('nilai_kesepakatan','pertemuan_per_siklus','siklus')
    instance._billing_old_terms=sender.objects.filter(pk=instance.pk).values(*fields).first()


def apply_terms(sender, instance, **kwargs):
    old=getattr(instance,'_billing_old_terms',None)
    if kwargs.get('raw') or not old:return
    updates={}
    if sender is Group:
        accounts=Account.objects.filter(class_group_id=instance.pk,student_id__isnull=False)
        if old['fee_per_student']!=instance.fee_per_student:updates['price']=instance.fee_per_student
        if old['meetings_per_month']!=instance.meetings_per_month:updates['session_quota']=instance.meetings_per_month
    else:
        accounts=Account.objects.filter(partner_id=instance.pk,student_id__isnull=True)
        if old['nilai_kesepakatan']!=instance.nilai_kesepakatan:updates['price']=instance.nilai_kesepakatan
        if any(old[f]!=getattr(instance,f) for f in ('siklus','pertemuan_per_siklus')):updates['session_quota']=1 if instance.siklus=='per_sesi' else instance.pertemuan_per_siklus
    if updates:accounts.update(**updates,updated_at=timezone.now())


def decorate_many(accounts):
    """Muat nama, paket, dan pembayaran sekaligus agar panel tidak membaca per baris."""
    accounts=list(accounts)
    if not accounts:return accounts
    names=dict(Student.objects.filter(pk__in=[a.student_id for a in accounts if a.student_id]).values_list('pk','nama_lengkap'))
    packages={}
    for pkg in Package.objects.filter(account_id__in=[a.pk for a in accounts]).order_by('package_no'):
        packages.setdefault(pkg.account_id,[]).append(pkg)
    current_ids=[]
    for acc in accounts:
        choices=packages.get(acc.pk,[])
        acc.student_name=names.get(acc.student_id,acc.label)
        acc.program='classroom' if acc.class_group_id else 'privat'
        acc.current=next((p for p in choices if p.state=='active'),None) or next((p for p in choices if p.state!='completed'),None) or (choices[-1] if choices else None)
        if acc.current:current_ids.append(acc.current.pk)
    invoices={p.billing_package_id:p for p in Pay.objects.filter(billing_package_id__in=current_ids)}
    for acc in accounts:
        if acc.current:
            acc.current.remaining=max(0,acc.current.session_quota-acc.current.used_sessions)
            acc.current.invoice=invoices.get(acc.current.pk)
    return accounts
