"""Pembayaran per kelompok kelas — dua jenis kelas (diatur di "Pengaturan lanjutan" form Edit Kelompok):
- Kelas Reguler (billing_mode 'per_murid'): tiap anggota ditagih `fee_per_student` per bulan
  → report_card_app_payment, tampil di tagihan LMS anak masing-masing.
- Kelas Mitra   (billing_mode 'lembaga'): kelas dikaitkan ke MITRA (classgroup.partner_id). Kesepakatan
  (nilai, pertemuan, siklus bulanan|per sesi) milik mitra; tagihan → report_card_app_partnerbill (lihat partners.py).
  Tabel lama report_card_app_classpayment tidak dipakai lagi (datanya sudah disalin).
"""
from datetime import date

from django.contrib import messages
from django.contrib.auth.decorators import login_required
from django.db import IntegrityError, transaction
from django.shortcuts import get_object_or_404, redirect
from django.utils import timezone

from .models import Partner, ReportCardAppClassgroup as CG
from .models import ReportCardAppPayment as Pay, ReportCardAppStudent as Student

BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
         'Agustus', 'September', 'Oktober', 'November', 'Desember']
from .free_months import free_ids, chargeable_payments

VIA = [('transfer_bank', 'Transfer bank'), ('cash', 'Tunai'), ('ewallet', 'E-wallet')]


def _bulan_dari(val, default=None):
    """'2026-10' → (2026, 10)."""
    try:
        y, m = (int(x) for x in (val or '').split('-')[:2])
        if 2000 <= y <= 2100 and 1 <= m <= 12:
            return y, m
    except ValueError:
        pass
    return default


def _urut(bulan, tahun):
    return tahun * 12 + (BULAN.index(bulan) if bulan in BULAN else 0)


def billing_context(g):
    from .package_billing import live_accounts,current_package,decorate_many
    from .models import BillingPackage,PartnerBill
    ctx={'via_choices':VIA,'bulan_ini':'paket berjalan','today':date.today().isoformat(),'package_mode':True}
    accounts=decorate_many(live_accounts().filter(class_group_id=g.id))
    if g.is_lembaga:
        p=Partner.objects.filter(pk=g.partner_id).first() if g.partner_id else None
        bills=list(PartnerBill.objects.filter(class_group_id=g.id).order_by('-id')[:12])
        packages = BillingPackage.objects.in_bulk([b.billing_package_id for b in bills if b.billing_package_id])
        for b in bills:
            b._package_for_display = packages.get(b.billing_package_id)
            b.sisa = max(0, b.jumlah - b.jumlah_dibayar)
            b.via_label = dict(VIA).get(b.via, b.via)
        ctx.update(partner=p,bills=bills,kesepakatan=((f'{p.pertemuan_per_siklus} pertemuan per bulan · tagihan otomatis tanggal 1' if p.siklus == 'kalender' else f'{p.pertemuan_per_siklus} pertemuan per paket') if p else ''),total_dibayar=sum(b.jumlah_dibayar for b in bills),total_sisa=sum(b.sisa for b in bills),ada_bulan_ini=True,package_account=accounts[0] if accounts else None)
    else:
        accs={a.student_id:a for a in accounts}
        from .student_visibility import active_students
        rows=[]
        for member in active_students().filter(class_group_id=g.id).order_by('nama_lengkap'):
            account=accs.get(member.pk);pkg=account.current if account else None
            pay=pkg.invoice if pkg else None
            rows.append({'student':member,'account':account,'package':pkg,'pay':pay,'free':bool(pkg and pkg.is_free),'inactive':False})
        ctx.update(member_bills=rows,n_lunas=sum(bool(r['pay'] and r['pay'].status=='lunas') for r in rows),n_ditagih=sum(bool(r['pay'] and not r['free']) for r in rows),n_tanpa=sum(not r['pay'] and not r['free'] for r in rows),n_gratis=sum(r['free'] for r in rows),terkumpul=sum(r['pay'].jumlah_dibayar for r in rows if r['pay'] and not r['free']),ditagih=sum(r['pay'].jumlah for r in rows if r['pay'] and not r['free']))
    return ctx


def terapkan_jenis(g, post):
    """Set jenis kelas dari form (Buat/Edit Kelompok). Kembalikan pesan error atau None (tanpa .save()).

    - reguler → konfigurasi BAWAAN (config.KELAS_REGULER_DEFAULT): tarif per anak & kuota pertemuan, tanpa mitra.
    - mitra   → wajib pilih mitra; pertemuan/bulan & nilai mengikuti kesepakatan mitra.
    """
    from .config import KELAS_REGULER_DEFAULT as D
    jenis = post.get('jenis') or ('mitra' if post.get('billing_mode') == 'lembaga' else 'reguler')
    if jenis == 'mitra':
        pid = post.get('partner_id') or ''
        p = Partner.objects.filter(pk=pid).first() if pid.isdigit() else None
        if p is None:
            return 'Kelas Mitra wajib memilih mitranya.'
        g.billing_mode, g.partner_id = 'lembaga', p.id
        g.kapasitas = None                       # Kelas Mitra: tanpa batas kapasitas
        sinkron_dari_mitra(g, p)
    else:
        g.billing_mode, g.partner_id = 'per_murid', None
        g.fee_per_student, g.meetings_per_month = D['tarif'], D['pertemuan']
        g.institution_fee, g.institution_name = 0, ''
    return None


def sinkron_dari_mitra(g, p):
    """Konfigurasi Kelas Mitra mengikuti kesepakatan: nilai + (siklus bulanan) jumlah pertemuan per bulan."""
    g.institution_fee, g.institution_name = p.nilai_kesepakatan, p.nama
    if p.siklus == 'bulanan' and p.pertemuan_per_siklus:
        g.meetings_per_month = min(31, p.pertemuan_per_siklus)
    if p.mulai and not g.billing_start:
        g.billing_start = p.mulai


@login_required
def create_bill(request,pk):
    g=get_object_or_404(CG,pk=pk)
    if request.method=='POST':
        from .package_billing import refresh
        refresh(provision=True)
        messages.success(request,'Paket dan tagihan disinkronkan dari sesi belajar. Pergantian bulan tidak menerbitkan tagihan baru sebelum kuota paket terpakai.')
    return redirect(f"{redirect('panel:classgroup_detail',pk=pk).url}#pembayaran")


def _tandai(obj, request):
    from .models import BillingPackage
    with transaction.atomic():
        Student.objects.select_for_update().get(pk=obj.student_id)
        if obj.billing_package_id and BillingPackage.objects.filter(pk=obj.billing_package_id,is_free=True).exists():
            messages.error(request, 'Paket ini gratis. Ubah ketentuan gratis paket sebelum mencatat pembayaran.')
            return False
        aksi = request.POST.get('aksi')
        if aksi == 'lunas':
            obj.status, obj.jumlah_dibayar = 'lunas', obj.jumlah
            tgl = request.POST.get('tanggal_bayar')
            try:
                obj.tanggal_bayar = date.fromisoformat(tgl) if tgl else date.today()
            except ValueError:
                obj.tanggal_bayar = date.today()
            via = request.POST.get('via') or ''
            obj.via = via if via in dict(VIA) else obj.via
        elif aksi == 'belum':
            obj.status, obj.jumlah_dibayar, obj.tanggal_bayar = 'belum', 0, None
        else:
            return False
        obj.updated_at = timezone.now()
        obj.save(update_fields=['status', 'jumlah_dibayar', 'tanggal_bayar', 'via', 'updated_at'])
        return True


@login_required
def mark_class_bill(request, pk, bill_id):
    from .models import PartnerBill
    from .partners import tandai
    bill = get_object_or_404(PartnerBill, pk=bill_id, class_group_id=pk)
    if request.method == 'POST' and tandai(bill, request.POST):
        messages.success(request, f'Tagihan mitra {bill.periode}: ' + ('lunas.' if bill.status == 'lunas' else 'dikembalikan ke belum lunas.'))
    return redirect(f"{redirect('panel:classgroup_detail', pk=pk).url}#pembayaran")


@login_required
def mark_member_bill(request, pk, pay_id):
    pay = get_object_or_404(chargeable_payments(), pk=pay_id, student__class_group_id=pk)
    if request.method == 'POST' and _tandai(pay, request):
        messages.success(request, f'{pay.student.nama_lengkap} · {pay.bulan} {pay.tahun}: ' + ('lunas.' if pay.status == 'lunas' else 'dikembalikan ke belum lunas.'))
    return redirect(f"{redirect('panel:classgroup_detail', pk=pk).url}#pembayaran")
