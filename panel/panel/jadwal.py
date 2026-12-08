"""Jadwal kelas terstruktur: slot hari + jam, kapasitas, lokasi, pertemuan pertama, tanggal jadwal final.

Slot disimpan di report_card_app_classschedule (hari 0=Senin … 6=Minggu). Kolom teks lama
classgroup.meeting_schedule tetap diisi otomatis (mis. "Kamis 16.30 & Sabtu 14.00 WITA") supaya
tampilan lama & LMS yang membacanya tetap benar.
"""
from datetime import date, time
import re

from django.db import transaction
from django.utils import timezone

from .config import KAPASITAS_REGULER_MAKS, KELAS_REGULER_DEFAULT, LOKASI_DEFAULT, ZONA_WAKTU
from .models import ReportCardAppClassschedule as Slot, ReportCardAppStudent as Student

HARI = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu']
BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
         'Agustus', 'September', 'Oktober', 'November', 'Desember']


def jam_teks(t):
    return f"{t.hour:02d}.{t.minute:02d}"


def rentang_teks(t, durasi=None):
    """'12.00–13.00' bila durasi diketahui, selain itu jam mulai saja ('16.30')."""
    if not durasi:
        return jam_teks(t)
    menit = t.hour * 60 + t.minute + int(durasi)
    return f"{jam_teks(t)}–{(menit // 60) % 24:02d}.{menit % 60:02d}"


def tanggal_teks(d, hari=True):
    if not d:
        return ''
    return (f"{HARI[d.weekday()]}, " if hari else '') + f"{d.day} {BULAN[d.month - 1]} {d.year}"


def slots_for(g):
    rows = list(Slot.objects.filter(class_group_id=g.id).order_by('hari', 'jam_mulai'))
    for r in rows:
        r.hari_nama, r.jam = HARI[r.hari], rentang_teks(r.jam_mulai, r.durasi_menit)
    return rows


def jadwal_teks(slots):
    """'Kamis 16.30 & Sabtu 13.00–14.00 WITA' (beberapa slot di hari sama digabung: 'Sabtu 09.00, 14.00')."""
    if not slots:
        return ''
    per_hari = {}
    for s in slots:
        per_hari.setdefault(s.hari, []).append(rentang_teks(s.jam_mulai, getattr(s, 'durasi_menit', None)))
    bagian = [f"{HARI[h]} {', '.join(j)}" for h, j in sorted(per_hari.items())]
    return ' & '.join(bagian) + f' {ZONA_WAKTU}'


def form_awal(g=None):
    """Nilai awal bagian Jadwal di form Buat/Edit Kelompok."""
    if g is None or not g.pk:
        return {'slots': [], 'kapasitas': KELAS_REGULER_DEFAULT['kapasitas'], 'lokasi': LOKASI_DEFAULT,
                'pertemuan_pertama': '', 'jadwal_berlaku': '', 'jadwal_catatan': ''}
    return {'slots': [{'hari': s.hari, 'jam': s.jam_mulai.strftime('%H:%M'),
                       'durasi': s.durasi_menit or ''} for s in slots_for(g)],
            'kapasitas': g.kapasitas or KELAS_REGULER_DEFAULT['kapasitas'], 'lokasi': g.lokasi or '',
            'pertemuan_pertama': g.pertemuan_pertama.isoformat() if g.pertemuan_pertama else '',
            'jadwal_berlaku': g.jadwal_berlaku.isoformat() if g.jadwal_berlaku else '',
            'jadwal_catatan': g.jadwal_catatan or ''}


def baca_post(post, existing=None):
    """Ambil & validasi isian jadwal dari form. Kembalikan (data, error|None)."""
    slots, seen = [], set()
    days, times = post.getlist('slot_hari'), post.getlist('slot_jam')
    durations = post.getlist('slot_durasi') if 'slot_durasi' in post else [''] * len(days)
    if len(days) != len(times) or len(days) != len(durations):
        return None, 'Data baris jadwal tidak lengkap. Periksa hari, jam, dan durasi.'
    if len(days) > 14:
        return None, 'Maksimal 14 slot jadwal per kelas.'
    for h, j, d in zip(days, times, durations):
        if h == '' and not j and not d:
            continue
        try:
            hari = int(h)
            if not re.fullmatch(r'\d{2}:\d{2}', j):
                raise ValueError
            hh, mm = (int(x) for x in j.split(':'))
            if not (0 <= hari <= 6 and 0 <= hh <= 23 and 0 <= mm <= 59):
                raise ValueError
        except (ValueError, TypeError):
            return None, 'Setiap baris jadwal wajib berisi hari dan jam yang valid.'
        if (hari, hh, mm) in seen:
            return None, 'Hari dan jam yang sama tidak boleh dicantumkan dua kali.'
        try:
            duration = int(d) if d.strip() else None
            if duration is not None and not 1 <= duration <= 720:
                raise ValueError
        except (ValueError, TypeError):
            return None, 'Durasi harus 1–720 menit, atau dikosongkan jika belum ditentukan.'
        seen.add((hari, hh, mm))
        slots.append((hari, time(hh, mm), duration))
    if len(slots) > 14:
        return None, 'Maksimal 14 slot jadwal per kelas.'

    def tgl(key):
        v = (post.get(key) or '').strip()
        return date.fromisoformat(v) if v else None
    try:
        pertama, berlaku = tgl('pertemuan_pertama'), tgl('jadwal_berlaku')
    except ValueError:
        return None, 'Format tanggal jadwal tidak valid.'
    if (post.get('jenis') or 'reguler') == 'mitra':
        kapasitas = None                                   # Kelas Mitra: tanpa batas kapasitas
    else:
        kap = (post.get('kapasitas') or '').strip()
        try:
            kapasitas = int(kap) if kap else KELAS_REGULER_DEFAULT['kapasitas']
            if not 1 <= kapasitas <= KAPASITAS_REGULER_MAKS:
                raise ValueError
        except ValueError:
            return None, f'Kapasitas Kelas Reguler harus 1–{KAPASITAS_REGULER_MAKS} anak.'
    # Tanggal pertama adalah riwayat kelas, bukan tanggal yang harus bergeser
    # setiap kali jadwal rutin diubah.
    first_changed = existing is None or pertama != existing.pertemuan_pertama
    if first_changed and pertama and slots and pertama.weekday() not in {s[0] for s in slots}:
        return None, (f'Pertemuan pertama ({tanggal_teks(pertama)}) tidak jatuh di hari jadwal kelas. '
                      'Periksa lagi tanggal atau harinya.')
    if len(jadwal_teks([Slot(hari=h, jam_mulai=t, durasi_menit=d) for h, t, d in slots])) > 150:
        return None, 'Ringkasan jadwal melebihi 150 karakter. Kurangi jumlah slot jadwal.'
    return {'slots': sorted(slots), 'kapasitas': kapasitas, 'pertama': pertama, 'berlaku': berlaku,
            'lokasi': (post.get('lokasi') or '').strip()[:255],
            'catatan': (post.get('jadwal_catatan') or '').strip() or None}, None


def terapkan(g, data):
    """Isi kolom jadwal di kelas (tanpa .save()); slot disimpan terpisah lewat simpan_slots()."""
    g.kapasitas, g.lokasi = data['kapasitas'], data['lokasi']
    g.pertemuan_pertama, g.jadwal_berlaku, g.jadwal_catatan = data['pertama'], data['berlaku'], data['catatan']

    class _S:  # objek ringan untuk jadwal_teks sebelum slot tersimpan
        def __init__(self, h, t, d):
            self.hari, self.jam_mulai, self.durasi_menit = h, t, d
    teks = jadwal_teks([_S(h, t, d) for h, t, d in data['slots']])
    g.meeting_schedule = teks


@transaction.atomic
def simpan_slots(g, data):
    """Ganti seluruh slot kelas dengan isian form (kelas sudah tersimpan)."""
    type(g).objects.select_for_update().get(pk=g.pk)
    old = {(s.hari, s.jam_mulai): s for s in Slot.objects.filter(class_group_id=g.id).order_by('pk')}
    retained = []
    now = timezone.now()
    for h, t, duration in data['slots']:
        slot = old.get((h, t))
        if slot:
            if slot.durasi_menit != duration:
                slot.durasi_menit = duration
                slot.save(update_fields=['durasi_menit'])
        else:
            slot = Slot.objects.create(class_group_id=g.id, hari=h, jam_mulai=t,
                                       durasi_menit=duration, created_at=now)
        retained.append(slot.pk)
    Slot.objects.filter(class_group_id=g.id).exclude(pk__in=retained).delete()


def ringkasan(g):
    """Data kartu Jadwal di halaman kelas + teks pengumuman siap kirim ke grup WA orang tua."""
    slots = slots_for(g)
    from .student_visibility import active_students
    anggota = list(active_students().filter(class_group_id=g.id).order_by('nama_lengkap').values_list('nama_lengkap', flat=True))
    mitra = g.billing_mode == 'lembaga'
    kap = None if mitra else (g.kapasitas or KELAS_REGULER_DEFAULT['kapasitas'])
    hari_ini = date.today()
    final = bool(g.jadwal_berlaku and g.jadwal_berlaku <= hari_ini)
    baris = [f"*KELAS {g.name.upper()}*" + (f" ({len(anggota)}/{kap} kapasitas)" if kap else '')]
    if slots:
        baris.append(jadwal_teks(slots))
    if g.pertemuan_pertama:
        first_slot = next((s for s in slots if s.hari == g.pertemuan_pertama.weekday()), None)
        baris.append(f"Pertemuan pertama: *{tanggal_teks(g.pertemuan_pertama)}*"
                     + (f", jam {rentang_teks(first_slot.jam_mulai, first_slot.durasi_menit)}" if first_slot else ''))
    if g.lokasi:
        baris.append(g.lokasi)
    baris.append('')
    baris += [f"{i}. {n}" for i, n in enumerate(anggota, 1)]
    if g.jadwal_berlaku:
        baris += ['', f"Jadwal ini menjadi *jadwal final mulai {tanggal_teks(g.jadwal_berlaku)}*."]
    else:
        baris += ['', "Jadwal ini masih *usulan* dan belum final."]
    return {
        'slots': slots, 'teks': jadwal_teks(slots), 'anggota': len(anggota), 'kapasitas': kap,
        'penuh': bool(kap and len(anggota) >= kap), 'sisa_kursi': (kap - len(anggota)) if kap else None,
        'pertama': tanggal_teks(g.pertemuan_pertama), 'berlaku': tanggal_teks(g.jadwal_berlaku),
        'final': final, 'usulan': not g.jadwal_berlaku, 'tanpa_batas': mitra, 'pengumuman': '\n'.join(baris),
    }


from django.contrib.admin.views.decorators import staff_member_required


@staff_member_required
def edit(request, pk):
    """Kelola jadwal tanpa perlu mengirim ulang konfigurasi tarif/mitra kelas."""
    from django.contrib import messages
    from django.shortcuts import get_object_or_404, redirect, render
    from .models import ReportCardAppClassgroup as CG
    from .views import _ctx, _jenis_ctx, _jadwal_dari_post
    g = get_object_or_404(CG, pk=pk)
    error = None
    if request.method == 'POST':
        # Jenis kelas berasal dari database, bukan pilihan tersembunyi dari browser.
        with transaction.atomic():
            g = CG.objects.select_for_update().get(pk=pk)
            post = request.POST.copy()
            post['jenis'] = 'mitra' if g.is_lembaga else 'reguler'
            data, error = baca_post(post, existing=g)
            if not error:
                terapkan(g, data)
                g.updated_at = timezone.now()
                g.save(update_fields=['kapasitas', 'lokasi', 'pertemuan_pertama',
                    'jadwal_berlaku', 'jadwal_catatan', 'meeting_schedule', 'updated_at'])
                simpan_slots(g, data)
        if not error:
            messages.success(request, 'Jadwal kelas disimpan.' if data['slots'] else 'Jadwal rutin dikosongkan.')
            return redirect('panel:classgroup_detail', pk=pk)
        initial = _jadwal_dari_post(request.POST)
    else:
        initial = form_awal(g)
    return render(request, 'panel/classgroup_schedule.html', _ctx(
        g=g, form={'jadwal': initial}, error=error, active='classgroup', **_jenis_ctx()))
