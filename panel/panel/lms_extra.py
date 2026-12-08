"""Data yang lahir di LMS Hostinger, kini terlihat di panel.

- Latihan mandiri (/portal/latihan): tabel learning_activities, isinya dibuat seeder Laravel.
  Panel menampilkan per level + mengatur tayang/sembunyi (isi soal tetap dikelola di LMS).
- Carousel beranda LMS: gabungan baris report_card_app_carouselslide yang punya link_url
  + manifest storage/carousel/slides.json di server (dibaca lewat URL publiknya).
"""
import json
import urllib.request

from django.contrib import messages
from django.contrib.auth.decorators import login_required
from django.shortcuts import get_object_or_404, redirect, render
from django.utils import timezone

from .models import CarouselSlide, LearningActivity
from .views import _ctx, LMS_BASE_URL

LEVELS = [('pre-a1', 'Pre-A1'), ('a1', 'A1'), ('a2', 'A2'), ('b1', 'B1'), ('b2', 'B2'), ('c1', 'C1')]


def _jumlah_soal(raw):
    try:
        data = json.loads(raw or '[]')
        return len(data) if isinstance(data, list) else 0
    except ValueError:
        return 0


@login_required
def latihan_board(request):
    level = request.GET.get('level') or 'a1'
    semua = list(LearningActivity.objects.order_by('level', 'sort_order', 'id').values(
        'id', 'level', 'title', 'summary', 'estimated_minutes', 'is_published', 'sort_order', 'questions'))
    ringkas = []
    for kode, nama in LEVELS:
        rows = [r for r in semua if r['level'] == kode]
        ringkas.append({'kode': kode, 'nama': nama, 'total': len(rows), 'tayang': sum(1 for r in rows if r['is_published'])})
    rows = [r for r in semua if r['level'] == level]
    for r in rows:
        r['soal'] = _jumlah_soal(r.pop('questions'))
    return render(request, 'panel/latihan_board.html', _ctx(
        rows=rows, level=level, ringkas=ringkas, situs=LMS_BASE_URL,
        total=len(semua), tayang=sum(1 for r in semua if r['is_published']),
        title='Latihan mandiri LMS', active='latihan'))


@login_required
def latihan_toggle(request, pk):
    a = get_object_or_404(LearningActivity, pk=pk)
    if request.method == 'POST':
        a.is_published = not a.is_published
        a.updated_at = timezone.now()
        a.save(update_fields=['is_published', 'updated_at'])
        messages.success(request, f'"{a.title}" ' + ('tampil lagi di LMS.' if a.is_published else 'disembunyikan dari LMS.'))
    return redirect(f"{redirect('panel:latihan_board').url}?level={a.level}")


def _manifest():
    """slides.json di server (publik lewat /storage), dibaca live; gagal → daftar kosong."""
    try:
        with urllib.request.urlopen(f'{LMS_BASE_URL}/storage/carousel/slides.json?t={int(timezone.now().timestamp())}', timeout=8) as r:
            return json.loads(r.read().decode()).get('slides', [])
    except Exception:
        return []


@login_required
def carousel_board(request):
    db_rows = list(CarouselSlide.objects.order_by('order', 'id'))
    manifest = sorted(_manifest(), key=lambda s: s.get('order', 0))
    tertaut = {s.image.split('/')[-1] for s in db_rows if s.is_active and s.link_url}
    tampil = [{'label': s.label, 'file': s.image.split('/')[-1], 'link': s.link_url, 'sumber': 'panel', 'obj': s}
              for s in db_rows if s.is_active and s.link_url]
    tampil += [{'label': m.get('label', ''), 'file': m.get('filename', ''), 'link': '', 'sumber': 'server'}
               for m in manifest if m.get('filename') not in tertaut]
    return render(request, 'panel/carousel_board.html', _ctx(
        tampil=tampil, db_rows=db_rows, situs=LMS_BASE_URL,
        title='Carousel beranda LMS', active='carousel'))


@login_required
def carousel_save(request, pk):
    s = get_object_or_404(CarouselSlide, pk=pk)
    if request.method == 'POST':
        if request.POST.get('aksi') == 'toggle':
            s.is_active = not s.is_active
            s.save(update_fields=['is_active'])
            messages.success(request, f'Slide "{s.label}" ' + ('ditampilkan.' if s.is_active else 'disembunyikan.'))
        else:
            s.label = (request.POST.get('label') or s.label).strip()[:120]
            link = (request.POST.get('link_url') or '').strip()[:500]
            if link and not (link.startswith('/') or link.startswith('https://')):
                messages.error(request, 'Link harus diawali "/" (halaman LMS) atau "https://".')
                return redirect('panel:carousel_board')
            s.link_url = link
            try:
                s.order = max(0, min(999, int(request.POST.get('order') or s.order)))
            except ValueError:
                pass
            s.save(update_fields=['label', 'link_url', 'order'])
            messages.success(request, f'Slide "{s.label}" disimpan.' + ('' if link else ' Tanpa link, slide ini tidak tampil di LMS.'))
    return redirect('panel:carousel_board')
