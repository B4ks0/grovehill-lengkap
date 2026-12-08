"""Kelas Mitra: mitra pembiaya + kesepakatannya + tagihannya.

Model bisnis (lihat penjelasan pemilik):
- Kelas Reguler  → ditagih per siswa, tarif seragam (tabel report_card_app_payment).
- Kelas Mitra    → ditagih ke SATU pihak (lembaga atau perorangan), tarif hasil negosiasi.
  Kesepakatan melekat pada MITRA (nilai, jumlah pertemuan per siklus, siklus bulanan|per_sesi),
  bukan pada kelas. Satu mitra boleh punya beberapa kelas dengan kesepakatan yang sama.

Tagihan mitra: report_card_app_partnerbill
- siklus bulanan : satu tagihan per bulan (per mitra, per kelas bila mitra punya >1 kelas)
- siklus per_sesi: satu tagihan per tanggal sesi
"""
from .student_visibility import active_students
from datetime import date

from django.contrib import messages
from django.contrib.auth.decorators import login_required
from django.shortcuts import get_object_or_404, redirect, render
from django.utils import timezone

from .models import BillingPackage, Partner, PartnerBill, ReportCardAppClassgroup as CG, ReportCardAppStudent as Student
from .views import _ctx

BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
         'Agustus', 'September', 'Oktober', 'November', 'Desember']
JENIS = [('lembaga', 'Lembaga berbadan hukum'), ('perorangan', 'Perorangan (penyandang dana pribadi)')]
SIKLUS = [('bulanan', 'Paket pertemuan'), ('kalender', 'Bulanan · terbit tanggal 1'), ('per_sesi', 'Per sesi')]
VIA = [('transfer_bank', 'Transfer bank'), ('cash', 'Tunai'), ('ewallet', 'E-wallet')]


def _ym(b):
    return b.tahun * 12 + (BULAN.index(b.bulan) if b.bulan in BULAN else 0)


def _rp(n):
    return 'Rp' + f"{int(n or 0):,}".replace(',', '.')


def kesepakatan_teks(p):
    """'4 pertemuan / bulan — Rp1.000.000 (Rp250.000 per pertemuan)'"""
    if not p:
        return ''
    if p.siklus == 'kalender':
        dasar = f'{p.pertemuan_per_siklus} pertemuan per bulan — {_rp(p.nilai_kesepakatan)}, tagihan otomatis tanggal 1'
    elif p.siklus == 'per_sesi':
        dasar = f"{p.pertemuan_per_siklus} pertemuan per sesi — {_rp(p.nilai_kesepakatan)}, ditagih tiap sesi"
    else:
        dasar = f"{p.pertemuan_per_siklus} pertemuan per paket — {_rp(p.nilai_kesepakatan)}, mengikuti awal sesi"
    if p.pertemuan_per_siklus > 1:
        dasar += f" ({_rp(p.per_pertemuan)} per pertemuan)"
    return dasar


def bills_for(partner_id, class_group_id=None):
    qs = PartnerBill.objects.filter(partner_id=partner_id)
    if class_group_id:
        qs = qs.filter(class_group_id=class_group_id)
    rows = list(qs)
    packages = BillingPackage.objects.in_bulk([b.billing_package_id for b in rows if b.billing_package_id])
    for bill in rows:
        bill._package_for_display = packages.get(bill.billing_package_id)
    rows.sort(key=lambda b: (-_ym(b), -(b.sesi_tanggal.toordinal() if b.sesi_tanggal else 0)))
    for b in rows:
        b.via_label = dict(VIA).get(b.via, b.via or '')
        b.sisa = 0 if b.status == 'lunas' else max(b.jumlah - b.jumlah_dibayar, 0)
    return rows


def buat_tagihan(p,class_group_id,*,ym=None,sesi=None):
    from .package_billing import refresh,live_accounts,current_package
    refresh(provision=True)
    account=live_accounts().filter(class_group_id=class_group_id,partner_id=p.pk,student_id=None).first()
    pkg=current_package(account) if account else None
    bill=PartnerBill.objects.filter(billing_package_id=pkg.pk).first() if pkg else None
    message = ('Tagihan bulan berjalan sudah diterbitkan.' if bill else 'Menunggu bulan mulai penagihan atau aktivasi kelas.') if p.siklus == 'kalender' else ('Tagihan paket sudah mengikuti sesi belajar.' if bill else 'Menunggu tanggal mulai sesi atau kuota paket sebelumnya selesai.')
    return bill, message


def tandai(b, post):
    aksi = post.get('aksi')
    if aksi == 'lunas':
        b.status, b.jumlah_dibayar = 'lunas', b.jumlah
        try:
            b.tanggal_bayar = date.fromisoformat(post.get('tanggal_bayar') or '')
        except ValueError:
            b.tanggal_bayar = date.today()
        via = post.get('via') or ''
        b.via = via if via in dict(VIA) else b.via
    elif aksi == 'belum':
        b.status, b.jumlah_dibayar, b.tanggal_bayar = 'belum', 0, None
    else:
        return False
    b.updated_at = timezone.now()
    b.save(update_fields=['status', 'jumlah_dibayar', 'tanggal_bayar', 'via', 'updated_at'])
    return True


# ---------- halaman ----------

@login_required
def board(request):
    partners = list(Partner.objects.order_by('-is_active', 'nama'))
    kelas = {}
    for g in CG.objects.filter(partner_id__isnull=False).order_by('name'):
        kelas.setdefault(g.partner_id, []).append(g)
    for p in partners:
        p.kelas = kelas.get(p.id, [])
        rows = bills_for(p.id)
        p.n_bill, p.n_lunas = len(rows), sum(1 for b in rows if b.status == 'lunas')
        p.diterima = sum(b.jumlah_dibayar for b in rows)
        p.sisa = sum(b.sisa for b in rows)
        p.teks = kesepakatan_teks(p)
        p.n_anak = active_students().filter(class_group_id__in=[g.id for g in p.kelas]).count() if p.kelas else 0
    return render(request, 'panel/mitra_board.html', _ctx(partners=partners, title='Mitra', active='mitra'))


@login_required
def form(request, pk=None):
    p = get_object_or_404(Partner, pk=pk) if pk else None
    err, val = {}, {}
    if request.method == 'POST':
        val = {k: (request.POST.get(k) or '').strip() for k in
               ('nama', 'jenis', 'kontak_nama', 'telp', 'email', 'alamat', 'nilai_kesepakatan',
                'pertemuan_per_siklus', 'siklus', 'mulai', 'catatan', 'calendar_billing_start')}
        if not val['nama']:
            err['nama'] = 'Nama mitra wajib diisi.'
        if val['jenis'] not in dict(JENIS):
            err['jenis'] = 'Pilih jenis mitra.'
        if val['siklus'] not in dict(SIKLUS):
            err['siklus'] = 'Pilih siklus penagihan.'
        try:
            nilai = int(val['nilai_kesepakatan'].replace('.', '').replace(',', ''))
            if not 0 < nilai <= 1_000_000_000:
                raise ValueError
        except ValueError:
            nilai = 0; err['nilai_kesepakatan'] = 'Isi nilai kesepakatan dalam rupiah (angka, lebih dari 0).'
        try:
            pertemuan = int(val['pertemuan_per_siklus'])
            if not 1 <= pertemuan <= 60:
                raise ValueError
        except ValueError:
            pertemuan = 1; err['pertemuan_per_siklus'] = 'Isi jumlah pertemuan (1–60).'
        mulai = None
        if val['mulai']:
            try:
                y, m = (int(x) for x in val['mulai'].split('-')[:2]); mulai = date(y, m, 1)
            except ValueError:
                err['mulai'] = 'Format bulan tidak valid.'
        calendar_start = None
        if val['siklus'] == 'kalender':
            try:
                calendar_start = date.fromisoformat(val['calendar_billing_start'] + '-01')
                if mulai and calendar_start < mulai:
                    err['calendar_billing_start'] = 'Mulai tagihan kalender tidak boleh sebelum awal kesepakatan.'
            except (ValueError, TypeError):
                err['calendar_billing_start'] = 'Pilih bulan mulai tagihan otomatis.'
        if p and p.siklus == 'kalender' and PartnerBill.objects.filter(partner=p, siklus='kalender').exists():
            if val['siklus'] != 'kalender' or calendar_start != p.calendar_billing_start:
                err['calendar_billing_start'] = 'Tagihan bulanan sudah terbit. Rekonsiliasi tagihan diperlukan sebelum mengganti siklus atau bulan mulainya.'
        if not err:
            now = timezone.now()
            obj = p or Partner(created_at=now)
            obj.nama, obj.jenis = val['nama'][:200], val['jenis']
            obj.kontak_nama, obj.telp, obj.email, obj.alamat = (val['kontak_nama'][:200], val['telp'][:30],
                                                                val['email'][:200], val['alamat'][:255])
            obj.nilai_kesepakatan, obj.pertemuan_per_siklus, obj.siklus, obj.mulai = nilai, pertemuan, val['siklus'], mulai
            obj.calendar_billing_start = calendar_start
            obj.catatan = val['catatan'] or None
            obj.is_active = bool(request.POST.get('is_active')) if p else True
            obj.updated_at = now
            obj.save()
            # Kelas Mitra mengikuti kesepakatan → perbarui konfigurasi kelas-kelas mitra ini
            from .class_billing import sinkron_dari_mitra
            for g in CG.objects.filter(partner_id=obj.id):
                sinkron_dari_mitra(g, obj); g.updated_at = now
                g.save(update_fields=['institution_fee', 'institution_name', 'meetings_per_month', 'billing_start', 'updated_at'])
            messages.success(request, f'Mitra "{obj.nama}" disimpan. Kesepakatan: {kesepakatan_teks(obj)}.')
            return redirect('panel:mitra_detail', pk=obj.pk)
    elif p:
        val = {'nama': p.nama, 'jenis': p.jenis, 'kontak_nama': p.kontak_nama, 'telp': p.telp, 'email': p.email,
               'alamat': p.alamat, 'nilai_kesepakatan': p.nilai_kesepakatan, 'pertemuan_per_siklus': p.pertemuan_per_siklus,
               'siklus': p.siklus, 'mulai': p.mulai.strftime('%Y-%m') if p.mulai else '', 'catatan': p.catatan or '',
               'is_active': p.is_active, 'calendar_billing_start': (p.calendar_billing_start.strftime('%Y-%m') if p.calendar_billing_start else date.today().strftime('%Y-%m'))}
    else:
        val = {'jenis': 'lembaga', 'siklus': 'bulanan', 'pertemuan_per_siklus': 4, 'calendar_billing_start': date.today().strftime('%Y-%m')}
    return render(request, 'panel/mitra_form.html', _ctx(
        p=p, val=val, err=err, jenis=JENIS, siklus=SIKLUS,
        title=f'Edit mitra · {p.nama}' if p else 'Tambah mitra', active='mitra'))


@login_required
def detail(request, pk):
    p = get_object_or_404(Partner, pk=pk)
    kelas = list(CG.objects.filter(partner_id=p.id).order_by('name'))
    for g in kelas:
        g.n_anak = active_students().filter(class_group_id=g.id).count()
    rows = bills_for(p.id)
    nama_kelas = {g.id: g.name for g in CG.objects.all()}
    for b in rows:
        b.kelas = nama_kelas.get(b.class_group_id, '')
    today = date.today()
    return render(request, 'panel/mitra_detail.html', _ctx(
        p=p, teks=kesepakatan_teks(p), kelas=kelas, rows=rows, via_choices=VIA,
        diterima=sum(b.jumlah_dibayar for b in rows), sisa=sum(b.sisa for b in rows),
        today_month=f'{today.year:04d}-{today.month:02d}', today=today.isoformat(),
        title=f'Mitra · {p.nama}', active='mitra'))


def _redirect_back(request, p):
    nxt = request.POST.get('next') or ''
    if nxt.startswith('/') and not nxt.startswith('//'):
        return redirect(nxt)
    return redirect('panel:mitra_detail', pk=p.pk)


@login_required
def bill_create(request, pk):
    p = get_object_or_404(Partner, pk=pk)
    if request.method == 'POST':
        gid = request.POST.get('class_group_id') or None
        gid = int(gid) if gid and gid.isdigit() and CG.objects.filter(pk=gid, partner_id=p.id).exists() else None
        if gid is None:
            satu = list(CG.objects.filter(partner_id=p.id).values_list('id', flat=True))
            gid = satu[0] if len(satu) == 1 else None
        ym = sesi = None
        if p.siklus == 'per_sesi':
            try:
                sesi = date.fromisoformat(request.POST.get('sesi_tanggal') or '')
            except ValueError:
                sesi = None
        else:
            try:
                y, m = (int(x) for x in (request.POST.get('month') or '').split('-')[:2]); ym = (y, m)
            except ValueError:
                ym = None
        b, pesan = buat_tagihan(p, gid, ym=ym, sesi=sesi)
        (messages.success if b else messages.info)(request, pesan)
    return _redirect_back(request, p)


@login_required
def bill_mark(request, pk, bill_id):
    p = get_object_or_404(Partner, pk=pk)
    b = get_object_or_404(PartnerBill, pk=bill_id, partner_id=p.id)
    if request.method == 'POST' and tandai(b, request.POST):
        messages.success(request, f'Tagihan {b.periode} {p.nama}: ' + ('lunas.' if b.status == 'lunas' else 'dikembalikan ke belum lunas.'))
    return _redirect_back(request, p)
