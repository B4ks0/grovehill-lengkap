"""Menu Keuangan: laporan pemasukan + pengeluaran yang lengkap.

Sumber data (semuanya dibaca LANGSUNG dari MySQL Hostinger tiap halaman dibuka, tanpa cache):
- report_card_app_payment      → tagihan per murid (privat & classroom biasa)
- report_card_app_partnerbill  → tagihan Kelas Mitra ke mitranya (bulanan atau per sesi)
- report_card_app_expense      → pengeluaran

Tagihan dikelompokkan menurut BULAN TAGIHAN (bulan/tahun), karena tanggal bayar sering
tidak dicatat. Pengeluaran dikelompokkan menurut tanggal pengeluaran.
"""
import csv
from calendar import monthrange
from datetime import date

from django.contrib import messages
from django.contrib.auth.decorators import login_required
from django.http import HttpResponse
from django.shortcuts import get_object_or_404, redirect, render
from django.utils import timezone

from .models import (Expense, Partner, PartnerBill, ReportCardAppClassgroup as CG,
                     ReportCardAppPayment as Pay, ReportCardAppStudent as Student)
from .views import _ctx
from .free_months import chargeable_payments

BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
         'Agustus', 'September', 'Oktober', 'November', 'Desember']
VIA = {'transfer_bank': 'Transfer bank', 'cash': 'Tunai', 'ewallet': 'E-wallet', '': 'Belum dicatat'}
KATEGORI = [
    ('gaji_tutor', 'Gaji / honor tutor'), ('sewa', 'Sewa tempat'), ('internet', 'Internet & pulsa'),
    ('listrik', 'Listrik & air'), ('cetak', 'Cetak & ATK'), ('perlengkapan', 'Perlengkapan kelas'),
    ('transport', 'Transport'), ('promosi', 'Promosi & iklan'), ('hosting', 'Hosting, domain & aplikasi'),
    ('lainnya', 'Lainnya'),
]
KATEGORI_LABEL = dict(KATEGORI)


# ---------- periode ----------

def _ym(tahun, bulan_idx):
    return tahun * 12 + (bulan_idx - 1)


def _ym_text(ym):
    return f"{BULAN[ym % 12]} {ym // 12}"


def _parse_month(val):
    try:
        y, m = (int(x) for x in (val or '').split('-')[:2])
        if 2000 <= y <= 2100 and 1 <= m <= 12:
            return _ym(y, m)
    except ValueError:
        pass
    return None


def _periode(request):
    """Rentang bulan dari ?dari=YYYY-MM&sampai=YYYY-MM atau ?p=preset. Default: tahun ini."""
    today = date.today()
    kini = _ym(today.year, today.month)
    preset = request.GET.get('p') or ''
    dari, sampai = _parse_month(request.GET.get('dari')), _parse_month(request.GET.get('sampai'))
    if dari is None or sampai is None:
        if preset == 'bulan':
            dari = sampai = kini
        elif preset == 'bulan_lalu':
            dari = sampai = kini - 1
        elif preset == '12':
            dari, sampai = kini - 11, kini
        elif preset == 'tahun_lalu':
            dari, sampai = _ym(today.year - 1, 1), _ym(today.year - 1, 12)
        elif preset == 'semua':
            dari, sampai = _ym(2000, 1), kini + 12
        else:
            preset = 'tahun'
            dari, sampai = _ym(today.year, 1), kini
    else:
        preset = 'custom'
    if dari > sampai:
        dari, sampai = sampai, dari
    if preset == 'semua':
        label = 'Semua waktu'
    elif dari == sampai:
        label = _ym_text(dari)
    else:
        label = f"{_ym_text(dari)} – {_ym_text(sampai)}"
    tgl_awal = date(dari // 12, dari % 12 + 1, 1)
    y2, m2 = sampai // 12, sampai % 12 + 1
    tgl_akhir = date(y2, m2, monthrange(y2, m2)[1])
    return {'dari': dari, 'sampai': sampai, 'preset': preset, 'label': label,
            'dari_val': f"{dari // 12:04d}-{dari % 12 + 1:02d}" if preset != 'semua' else '',
            'sampai_val': f"{sampai // 12:04d}-{sampai % 12 + 1:02d}" if preset != 'semua' else '',
            'tgl_awal': tgl_awal, 'tgl_akhir': tgl_akhir, 'kini': kini}


def _qs(per):
    return f"dari={per['dari_val']}&sampai={per['sampai_val']}" if per['preset'] == 'custom' else f"p={per['preset']}"


# ---------- data ----------

def _semua_tagihan():
    """Current invoices + historical receipts, joined in one read (no cache).

    Keep the same visibility and free-package rules as the billing engine.
    Joining the small invoice set avoids fetching every historical package and
    issuing an extra query for each partner invoice's package label.
    """
    from django.db import connection
    from .package_billing import payment_exclusion_sql, partner_exclusion_sql
    inactive = ("EXISTS (SELECT 1 FROM users u WHERE u.role='student' "
                "AND u.is_active=0 AND u.backend_student_id=p.student_id)")
    sql = f"""
        SELECT 'murid' jenis, p.id, p.student_id sid, s.class_group_id gid,
               NULL pid, NULL calendar_cycle, CASE WHEN bp.state='planned' THEN p.prepared_on ELSE NULL END prepared_on, COALESCE(s.nama_lengkap, CONCAT('Murid #',p.student_id)) nama,
               s.program student_program, s.kelas student_package, g.name group_name,
               p.bulan, p.tahun, p.jumlah, p.jumlah_dibayar dibayar, p.status,
               p.via, p.tanggal_bayar, p.bukti_struk bukti, p.catatan,
               bp.package_no, bp.session_quota, NULL sesi_tanggal,
               {inactive} nonaktif
        FROM report_card_app_payment p
        LEFT JOIN report_card_app_student s ON s.id=p.student_id
        LEFT JOIN report_card_app_classgroup g ON g.id=s.class_group_id
        LEFT JOIN report_card_app_billingpackage bp ON bp.id=p.billing_package_id
        WHERE {payment_exclusion_sql('p')}
          AND (COALESCE(p.jumlah_dibayar,0)>0
               OR (NOT {inactive} AND (g.id IS NULL OR g.is_active<>0)))
        UNION ALL
        SELECT 'lembaga', b.id, NULL, b.class_group_id, b.partner_id, b.siklus, NULL,
               COALESCE(m.nama,CONCAT('Mitra #',b.partner_id)), NULL, NULL,
               COALESCE(g.name,m.nama,''), b.bulan, b.tahun,
               b.jumlah, b.jumlah_dibayar, b.status, b.via, b.tanggal_bayar,
               '', b.catatan, bp.package_no, bp.session_quota, b.sesi_tanggal, 0
        FROM report_card_app_partnerbill b
        LEFT JOIN report_card_app_partner m ON m.id=b.partner_id
        LEFT JOIN report_card_app_classgroup g ON g.id=b.class_group_id
        LEFT JOIN report_card_app_billingpackage bp ON bp.id=b.billing_package_id
        WHERE {partner_exclusion_sql('b')}
          AND (g.id IS NULL OR g.is_active<>0 OR COALESCE(b.jumlah_dibayar,0)>0)
        ORDER BY jenis DESC,tahun,id
    """
    with connection.cursor() as cursor:
        cursor.execute(sql)
        columns = [column[0] for column in cursor.description]
        source = [dict(zip(columns, row)) for row in cursor.fetchall()]
    rows = []
    for row in source:
        if row['bulan'] not in BULAN:
            continue
        program = row.pop('student_program') or 'privat'
        private_package = row.pop('student_package')
        group_name = row.pop('group_name')
        row['nonaktif'] = bool(row['nonaktif'])
        if row['jenis'] == 'murid':
            row.pop('pid')  # Preserve the established dictionary contract.
            row['program'] = 'Kelas Reguler' if program == 'classroom' else 'Privat'
            row['grup'] = (group_name if program == 'classroom' and row['gid'] else
                           (f'Privat · paket {private_package}' if private_package else 'Privat'))
        else:
            row['program'], row['grup'] = 'Kelas Mitra', group_name
        row['ym'] = _ym(row['tahun'], BULAN.index(row['bulan']) + 1)
        row['jumlah'], row['dibayar'] = row['jumlah'] or 0, row['dibayar'] or 0
        row['via'], row['bukti'], row['catatan'] = row['via'] or '', row['bukti'] or '', row['catatan'] or ''
        package_no, quota, session_date = row.pop('package_no'), row.pop('session_quota'), row.pop('sesi_tanggal')
        row['periode_khusus'] = (f'Paket {package_no} · {quota} pertemuan' if package_no is not None
                                else (f"{session_date.day} {row['bulan']} {row['tahun']}" if session_date else None))
        row['calendar_recurring'] = row.pop('calendar_cycle') == 'kalender'
        if row['calendar_recurring']:
            row['periode_khusus'] = f"{row['bulan']} {row['tahun']}"
        row['periode'] = row['periode_khusus'] or f"{row['bulan']} {row['tahun']}"
        if row.pop('prepared_on') is not None:
            row['periode'] += ' · Tanggal penagihan belum ditentukan'
        row['sisa'] = 0 if row['status'] == 'lunas' else max(row['jumlah'] - row['dibayar'], 0)
        row['gratis'] = row['status'] == 'lunas' and row['jumlah'] == 0
        row['via_label'] = VIA.get(row['via'], row['via'])
        rows.append(row)
    return rows


def _jumlahkan(rows):
    t = {'ditagih': 0, 'diterima': 0, 'sisa': 0, 'n': 0, 'lunas': 0, 'gratis': 0}
    for r in rows:
        t['ditagih'] += r['jumlah']; t['diterima'] += r['dibayar']; t['sisa'] += r['sisa']
        t['n'] += 1; t['lunas'] += r['status'] == 'lunas'; t['gratis'] += bool(r.get('gratis'))
    t['pct'] = round(t['diterima'] * 100 / t['ditagih']) if t['ditagih'] else 0
    return t


def _kelompok(rows, key, urut=None):
    d = {}
    for r in rows:
        d.setdefault(key(r), []).append(r)
    out = [dict(nama=k, **_jumlahkan(v)) for k, v in d.items()]
    out.sort(key=urut or (lambda x: -x['ditagih']))
    return out


def _laporan(per):
    semua = _semua_tagihan()
    rows = [r for r in semua if per['dari'] <= r['ym'] <= per['sampai']]
    keluar = list(Expense.objects.filter(tanggal__range=(per['tgl_awal'], per['tgl_akhir'])).order_by('-tanggal', '-id'))
    for e in keluar:
        e.kategori_label = KATEGORI_LABEL.get(e.kategori, e.kategori)
        e.via_label = VIA.get(e.via, e.via)
    total = _jumlahkan(rows)
    total['keluar'] = sum(e.jumlah for e in keluar)
    total['laba'] = total['diterima'] - total['keluar']

    # per bulan (hanya bulan yang punya data, plus semua bulan di rentang bila ≤ 24 bulan)
    bulan_keys = {r['ym'] for r in rows} | {_ym(e.tanggal.year, e.tanggal.month) for e in keluar}
    if per['preset'] != 'semua' and per['sampai'] - per['dari'] < 24:
        bulan_keys |= set(range(per['dari'], min(per['sampai'], per['kini']) + 1))
    per_bulan = []
    for ym in sorted(bulan_keys):
        b = _jumlahkan([r for r in rows if r['ym'] == ym])
        b['keluar'] = sum(e.jumlah for e in keluar if _ym(e.tanggal.year, e.tanggal.month) == ym)
        b['laba'] = b['diterima'] - b['keluar']
        b['nama'] = _ym_text(ym)
        b['pendek'] = f"{BULAN[ym % 12][:3]} {str(ym // 12)[2:]}"
        per_bulan.append(b)
    puncak = max([max(b['diterima'] + b['sisa'], b['keluar']) for b in per_bulan] + [1])
    for b in per_bulan:
        b['h_terima'] = round(b['diterima'] * 100 / puncak, 1)
        b['h_sisa'] = round(b['sisa'] * 100 / puncak, 1)
        b['h_keluar'] = round(b['keluar'] * 100 / puncak, 1)

    via_rows = _kelompok([r for r in rows if r['dibayar']], lambda r: r['via_label'])
    kategori = {}
    for e in keluar:
        kategori[e.kategori_label] = kategori.get(e.kategori_label, 0) + e.jumlah
    kategori = sorted(kategori.items(), key=lambda kv: -kv[1])
    top_keluar = max([v for _, v in kategori] + [1])
    return {
        'rows': rows, 'semua': semua, 'keluar': keluar, 'total': total, 'per_bulan': per_bulan,
        'per_program': _kelompok(rows, lambda r: r['program']),
        'per_kelas': _kelompok(rows, lambda r: r['grup'] or '—', urut=lambda x: x['nama']),
        'per_via': via_rows,
        'kategori': [{'nama': k, 'jumlah': v, 'pct': round(v * 100 / top_keluar)} for k, v in kategori],
        'tunggakan': sorted([r for r in semua if r['sisa'] > 0], key=lambda r: (r['ym'], r['nama'])),
    }


# ---------- halaman ----------

@login_required
def overview(request):
    per = _periode(request)
    data = _laporan(per)
    kini = per['kini']
    for t in data['tunggakan']:
        t['lama'] = kini - t['ym']
    return render(request, 'panel/keuangan.html', _ctx(
        per=per, qs=_qs(per), title='Keuangan', active='keuangan',
        **data))


@login_required
def cetak(request):
    per = _periode(request)
    data = _laporan(per)
    return render(request, 'panel/keuangan_cetak.html', {
        'per': per, 'dibuat': timezone.now(), **data})


@login_required
def unduh(request):
    per = _periode(request)
    data = _laporan(per)
    nama = f"keuangan-grovehill-{per['dari_val'] or 'semua'}-{per['sampai_val'] or ''}".rstrip('-') + '.csv'
    resp = HttpResponse(content_type='text/csv; charset=utf-8')
    resp['Content-Disposition'] = f'attachment; filename="{nama}"'
    resp.write('﻿')  # BOM: Excel membaca UTF-8 dengan benar
    w = csv.writer(resp, delimiter=';')
    t = data['total']
    w.writerow(['Laporan keuangan Grovehill', per['label']])
    w.writerow(['Ditagih', t['ditagih']]); w.writerow(['Diterima', t['diterima']])
    w.writerow(['Belum dibayar', t['sisa']]); w.writerow(['Pengeluaran', t['keluar']]); w.writerow(['Laba bersih', t['laba']])
    w.writerow([])
    w.writerow(['PEMASUKAN'])
    w.writerow(['Bulan tagihan', 'Jenis', 'Nama', 'Kelas/Program', 'Ditagih', 'Dibayar', 'Sisa', 'Status', 'Cara bayar', 'Tanggal bayar', 'Catatan'])
    for r in sorted(data['rows'], key=lambda r: (r['ym'], r['jenis'], r['nama'])):
        w.writerow([r['periode'], 'Mitra' if r['jenis'] == 'lembaga' else 'Murid', r['nama'], r['grup'],
                    r['jumlah'], r['dibayar'], r['sisa'], r['status'], r['via_label'],
                    r['tanggal_bayar'].isoformat() if r['tanggal_bayar'] else '', r['catatan']])
    w.writerow([])
    w.writerow(['PENGELUARAN'])
    w.writerow(['Tanggal', 'Kategori', 'Keterangan', 'Penerima', 'Jumlah', 'Cara bayar', 'Catatan'])
    for e in sorted(data['keluar'], key=lambda e: (e.tanggal, e.id)):
        w.writerow([e.tanggal.isoformat(), e.kategori_label, e.keterangan, e.penerima, e.jumlah, e.via_label, e.catatan or ''])
    return resp


@login_required
def murid_list(request):
    semua = _semua_tagihan()
    q = (request.GET.get('q') or '').strip().casefold()
    murid = {}
    for r in semua:
        k = (r['jenis'], r['sid'] if r['jenis'] == 'murid' else r['pid'])
        m = murid.setdefault(k, {'jenis': r['jenis'], 'key': k[1], 'nama': r['nama'],
                                 'grup': 'Kelas Mitra' if r['jenis'] == 'lembaga' else r['grup'], 'rows': []})
        m['rows'].append(r)
    # murid tanpa tagihan sama sekali tetap ditampilkan (kecuali anggota kelas lembaga)
    lembaga_ids = set(CG.objects.filter(billing_mode='lembaga').values_list('id', flat=True))
    grup = dict(CG.objects.values_list('id', 'name'))
    for s in Student.objects.only('id', 'nama_lengkap', 'program', 'class_group_id', 'kelas'):
        if ('murid', s.id) not in murid and s.class_group_id not in lembaga_ids:
            murid[('murid', s.id)] = {'jenis': 'murid', 'key': s.id, 'nama': s.nama_lengkap, 'rows': [],
                                      'grup': grup.get(s.class_group_id) if s.program == 'classroom' else 'Privat'}
    daftar = []
    for m in murid.values():
        t = _jumlahkan(m['rows'])
        lunas = [r for r in m['rows'] if r['status'] == 'lunas']
        terakhir = max(lunas, key=lambda r: r['ym']) if lunas else None
        daftar.append({**m, **t, 'terakhir': terakhir['periode'] if terakhir else '—'})
    if q:
        daftar = [d for d in daftar if q in (d['nama'] + ' ' + (d['grup'] or '')).casefold()]
    daftar.sort(key=lambda d: (-d['sisa'], d['nama']))
    return render(request, 'panel/keuangan_murid.html', _ctx(
        daftar=daftar, q=request.GET.get('q', ''), title='Keuangan per murid', active='keuangan'))


@login_required
def murid_detail(request, sid):
    s = get_object_or_404(Student, pk=sid)
    rows = sorted([r for r in _semua_tagihan() if r['jenis'] == 'murid' and r['sid'] == s.id], key=lambda r: -r['ym'])
    g = CG.objects.filter(pk=s.class_group_id).first() if s.class_group_id else None
    return render(request, 'panel/keuangan_murid_detail.html', _ctx(
        s=s, g=g, rows=rows, total=_jumlahkan(rows), title=f'Keuangan · {s.nama_lengkap}', active='keuangan'))


# ---------- pengeluaran ----------

@login_required
def pengeluaran_list(request):
    per = _periode(request)
    rows = list(Expense.objects.filter(tanggal__range=(per['tgl_awal'], per['tgl_akhir'])).order_by('-tanggal', '-id'))
    for e in rows:
        e.kategori_label = KATEGORI_LABEL.get(e.kategori, e.kategori)
        e.via_label = VIA.get(e.via, e.via)
    return render(request, 'panel/pengeluaran.html', _ctx(
        per=per, qs=_qs(per), rows=rows, total=sum(e.jumlah for e in rows),
        title='Pengeluaran', active='pengeluaran'))


@login_required
def pengeluaran_form(request, pk=None):
    e = get_object_or_404(Expense, pk=pk) if pk else None
    err, val = {}, {}
    if request.method == 'POST':
        val = {k: (request.POST.get(k) or '').strip() for k in
               ('tanggal', 'kategori', 'keterangan', 'jumlah', 'via', 'penerima', 'bukti_url', 'catatan')}
        try:
            tgl = date.fromisoformat(val['tanggal'])
        except ValueError:
            tgl = None; err['tanggal'] = 'Isi tanggal pengeluaran.'
        if val['kategori'] not in KATEGORI_LABEL:
            err['kategori'] = 'Pilih kategori.'
        if not val['keterangan']:
            err['keterangan'] = 'Tulis untuk apa pengeluaran ini.'
        try:
            jumlah = int(val['jumlah'].replace('.', '').replace(',', ''))
            if not 0 < jumlah <= 1_000_000_000:
                raise ValueError
        except ValueError:
            jumlah = 0; err['jumlah'] = 'Isi jumlah dalam rupiah (angka saja, lebih dari 0).'
        if val['via'] not in VIA:
            val['via'] = ''
        if val['bukti_url'] and not val['bukti_url'].startswith('https://'):
            err['bukti_url'] = 'Link bukti harus diawali https://'
        if not err:
            now = timezone.now()
            obj = e or Expense(created_at=now)
            obj.tanggal, obj.kategori, obj.keterangan, obj.jumlah = tgl, val['kategori'], val['keterangan'][:255], jumlah
            obj.via, obj.penerima, obj.bukti_url = val['via'], val['penerima'][:200], val['bukti_url'][:500]
            obj.catatan = val['catatan'] or None
            obj.updated_at = now
            obj.save()
            messages.success(request, f'✅ Pengeluaran "{obj.keterangan}" Rp{obj.jumlah:,}'.replace(',', '.') + ' disimpan.')
            return redirect('panel:pengeluaran')
    elif e:
        val = {'tanggal': e.tanggal.isoformat(), 'kategori': e.kategori, 'keterangan': e.keterangan,
               'jumlah': e.jumlah, 'via': e.via, 'penerima': e.penerima, 'bukti_url': e.bukti_url, 'catatan': e.catatan or ''}
    else:
        val = {'tanggal': date.today().isoformat()}
    return render(request, 'panel/pengeluaran_form.html', _ctx(
        e=e, val=val, err=err, kategori=KATEGORI, via=[(k, v) for k, v in VIA.items() if k],
        title='Edit pengeluaran' if e else 'Catat pengeluaran', active='pengeluaran'))


@login_required
def pengeluaran_hapus(request, pk):
    e = get_object_or_404(Expense, pk=pk)
    if request.method == 'POST':
        ket = e.keterangan
        e.delete()  # tabel pengeluaran berdiri sendiri, tidak dirujuk tabel lain
        messages.success(request, f'Pengeluaran "{ket}" dihapus.')
    return redirect('panel:pengeluaran')
