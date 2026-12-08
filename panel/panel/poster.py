"""Poster Beranda: bagian "Publikasi" di beranda grovehill.co.id.

Beranda (home.blade.php) membaca langsung tabel report_card_app_homeposter:
poster aktif, urut sort_order. Jadi menambah / menyembunyikan / mengurutkan di
sini langsung terlihat di website tanpa deploy.

Gambar: browser guru mengecilkan file jadi 2 webp (penuh + kecil) sebelum dikirim,
lalu panel meneruskan keduanya ke endpoint upload LMS (folder 'poster', token)
→ tersimpan di storage Hostinger. Nol path lokal.
"""
import json
import os

from django.contrib import messages
from django.contrib.auth.decorators import login_required
from django.db import transaction
from django.http import JsonResponse
from django.shortcuts import get_object_or_404, redirect, render
from django.urls import reverse
from django.utils import timezone

from .models import HomePoster
from .views import _ctx, _post_multipart, PAKET_UPLOAD_ENDPOINT, LMS_BASE_URL

MAKS_BYTE = 4 * 1024 * 1024


def _tabel_ada():
    try:
        HomePoster.objects.exists()
        return True
    except Exception:
        return False


def _upload(f, nama):
    """Teruskan satu file ke storage Hostinger lewat endpoint LMS → URL (atau raise)."""
    token = os.environ.get('GH_PAKET_UPLOAD_TOKEN', '')
    if not token:
        raise ValueError('GH_PAKET_UPLOAD_TOKEN belum diset di panel')
    code, resp = _post_multipart(
        PAKET_UPLOAD_ENDPOINT,
        [('gambar', nama, f.content_type or 'image/webp', f.read())],
        fields={'folder': 'poster'},
        headers={'X-Upload-Token': token})
    if code != 200:
        raise ValueError(f'LMS menolak (HTTP {code})')
    url = (json.loads(resp) or {}).get('url')
    if not url:
        raise ValueError('respons LMS tidak berisi url')
    return url


def _rapikan_urutan():
    """Nomori ulang 10, 20, 30, … sesuai urutan sekarang (supaya geser selalu bisa)."""
    for i, p in enumerate(HomePoster.objects.order_by('sort_order', 'id'), start=1):
        if p.sort_order != i * 10:
            HomePoster.objects.filter(pk=p.pk).update(sort_order=i * 10)


@login_required
def board(request):
    if not _tabel_ada():
        messages.error(request, 'Tabel poster belum ada. Jalankan: bash /root/apply_homeposter.sh')
        return redirect('panel:dashboard')
    posters = list(HomePoster.objects.order_by('sort_order', 'id'))
    return render(request, 'panel/poster_board.html', _ctx(
        posters=posters, aktif=sum(1 for p in posters if p.is_active),
        has_token=bool(os.environ.get('GH_PAKET_UPLOAD_TOKEN', '')),
        situs=LMS_BASE_URL, title='Poster beranda', active='poster'))


@login_required
def add(request):
    if request.method != 'POST':
        return JsonResponse({'error': 'POST only'}, status=405)
    title = (request.POST.get('title') or '').strip()
    title_en = (request.POST.get('title_en') or '').strip()
    full, thumb = request.FILES.get('full'), request.FILES.get('thumb')
    if not title:
        return JsonResponse({'error': 'Judul wajib diisi.'}, status=400)
    if not full or not thumb:
        return JsonResponse({'error': 'Pilih gambar poster dulu.'}, status=400)
    for f in (full, thumb):
        if f.size > MAKS_BYTE:
            return JsonResponse({'error': 'Gambar terlalu besar (maks 4 MB setelah dikecilkan).'}, status=400)
        if not (f.content_type or '').startswith('image/'):
            return JsonResponse({'error': 'File harus gambar.'}, status=400)
    try:
        tw, th = int(request.POST.get('thumb_w') or 0), int(request.POST.get('thumb_h') or 0)
    except ValueError:
        tw = th = 0
    try:
        image_url = _upload(full, 'poster.webp')
        thumb_url = _upload(thumb, 'poster-kecil.webp')
    except Exception as e:
        return JsonResponse({'error': f'Gagal mengunggah ke Hostinger: {e}'}, status=502)
    now = timezone.now()
    with transaction.atomic():
        _rapikan_urutan()
        # poster baru tampil PALING DEPAN di beranda
        HomePoster.objects.create(
            title=title[:200], title_en=title_en[:200] or None,
            image_url=image_url, thumb_url=thumb_url, thumb_width=tw, thumb_height=th,
            sort_order=0, is_active=True, created_at=now, updated_at=now)
        _rapikan_urutan()
    messages.success(request, f'Poster "{title}" ditambahkan dan langsung tampil paling depan di beranda.')
    return JsonResponse({'ok': True, 'redirect': reverse('panel:poster_board')})


@login_required
def save(request, pk):
    p = get_object_or_404(HomePoster, pk=pk)
    if request.method == 'POST':
        title = (request.POST.get('title') or '').strip()
        if not title:
            messages.error(request, 'Judul wajib diisi.')
        else:
            p.title = title[:200]
            p.title_en = (request.POST.get('title_en') or '').strip()[:200] or None
            p.updated_at = timezone.now()
            p.save(update_fields=['title', 'title_en', 'updated_at'])
            messages.success(request, f'Judul poster disimpan: "{p.title}".')
    return redirect('panel:poster_board')


@login_required
def toggle(request, pk):
    p = get_object_or_404(HomePoster, pk=pk)
    if request.method == 'POST':
        p.is_active = not p.is_active
        p.updated_at = timezone.now()
        p.save(update_fields=['is_active', 'updated_at'])
        if p.is_active:
            messages.success(request, f'"{p.title}" tampil lagi di beranda.')
        else:
            messages.success(request, f'"{p.title}" disembunyikan dari beranda (tidak dihapus).')
    return redirect('panel:poster_board')


@login_required
def move(request, pk):
    if request.method == 'POST':
        arah = -1 if request.POST.get('arah') == 'naik' else 1
        with transaction.atomic():
            _rapikan_urutan()
            urut = list(HomePoster.objects.order_by('sort_order', 'id'))
            idx = next((i for i, p in enumerate(urut) if p.pk == pk), None)
            j = None if idx is None else idx + arah
            if idx is not None and 0 <= j < len(urut):
                a, b = urut[idx], urut[j]
                HomePoster.objects.filter(pk=a.pk).update(sort_order=b.sort_order)
                HomePoster.objects.filter(pk=b.pk).update(sort_order=a.sort_order)
    return redirect('panel:poster_board')


@login_required
def delete(request, pk):
    p = get_object_or_404(HomePoster, pk=pk)
    if request.method == 'POST':
        judul = p.title
        p.delete()  # aman: tabel poster berdiri sendiri
        messages.success(request, f'Poster "{judul}" dihapus dari daftar.')
    return redirect('panel:poster_board')
