"""Public gallery records in the shared Hostinger database; media in Hostinger storage."""
import hashlib
import io
import json
import os
import warnings
from urllib.parse import urlsplit
from PIL import Image, ImageOps, UnidentifiedImageError
from django import forms
from django.contrib import messages
from django.contrib.admin.views.decorators import staff_member_required
from django.core.exceptions import PermissionDenied
from django.core.paginator import Paginator
from django.db import transaction
from django.db.models import Q
from django.shortcuts import get_object_or_404, redirect, render
from django.utils import timezone
from django.views.decorators.http import require_http_methods
from .models import GalleryPhoto
from .views import _ctx, _post_multipart, PAKET_UPLOAD_ENDPOINT


def _permission(user, action):
    if not user.has_perm('panel.' + action + '_galleryphoto'):
        raise PermissionDenied


class GalleryForm(forms.ModelForm):
    photo = forms.FileField(label='File foto', required=False, widget=forms.ClearableFileInput(attrs={'accept':'image/jpeg,image/png,image/webp'}), help_text='JPG, PNG, atau WebP; maksimal 15 MB. Foto otomatis diperkecil dan diunggah ke Hostinger. Mengunggah foto baru saat mengedit mengganti foto lama pada halaman galeri.')
    class Meta:
        model = GalleryPhoto
        fields = ['title','caption','alt_text','category','photo_date','sort_order','is_visible']
        widgets = {'caption':forms.Textarea(attrs={'rows':3}), 'alt_text':forms.Textarea(attrs={'rows':2}), 'photo_date':forms.DateInput(format='%Y-%m-%d',attrs={'type':'date'})}
        help_texts = {'alt_text':'Jelaskan isi gambar secara singkat; tidak perlu memasukkan nama anak.', 'sort_order':'Angka lebih kecil tampil lebih dulu.', 'is_visible':'Jika dicentang, foto langsung tampil di website tanpa login.'}

    def __init__(self, *args, **kwargs):
        super().__init__(*args, **kwargs)
        self.fields['photo'].required = not bool(self.instance.pk)
        for field in self.fields.values():
            field.widget.attrs['class'] = 'form-check-input' if isinstance(field.widget,forms.CheckboxInput) else 'form-select' if isinstance(field.widget,forms.Select) else 'form-control'
        self.processed = None

    def clean_photo(self):
        f=self.cleaned_data.get('photo')
        if not f:return f
        if f.size>15*1024*1024:raise forms.ValidationError('Foto maksimal 15 MB.')
        raw=f.read(); digest=hashlib.sha256(raw).hexdigest()
        if GalleryPhoto.objects.filter(source_hash=digest).exclude(pk=self.instance.pk).exists():
            raise forms.ValidationError('Foto ini sudah terdaftar. Edit foto yang sudah ada agar tidak duplikat.')
        try:
            with warnings.catch_warnings():
                warnings.simplefilter('error',Image.DecompressionBombWarning)
                im=Image.open(io.BytesIO(raw))
                if im.format not in ('JPEG','PNG','WEBP'):raise ValueError()
                if im.width*im.height>40_000_000:raise ValueError()
                im.verify()
                im=ImageOps.exif_transpose(Image.open(io.BytesIO(raw))).convert('RGB')
                im.thumbnail((2560,2560));width,height=im.size
                full=io.BytesIO();im.save(full,'WEBP',quality=88,method=4)
                im.thumbnail((720,720));thumb=io.BytesIO();im.save(thumb,'WEBP',quality=82,method=4)
                if len(full.getvalue())>4*1024*1024:raise ValueError()
        except (UnidentifiedImageError,OSError,ValueError,Image.DecompressionBombWarning,Image.DecompressionBombError):
            raise forms.ValidationError('File gambar tidak valid atau terlalu besar. Gunakan JPG/PNG/WebP dengan resolusi lebih kecil.')
        self.processed={'full':full.getvalue(),'thumb':thumb.getvalue(),'width':width,'height':height,'hash':digest,'name':os.path.basename(f.name)[:255]}
        return f


def _upload(content, name):
    token=os.environ.get('GH_PAKET_UPLOAD_TOKEN','')
    if not token:raise ValueError('Koneksi unggah media ke Hostinger belum tersedia.')
    code,body=_post_multipart(PAKET_UPLOAD_ENDPOINT,[('gambar',name,'image/webp',content)],fields={'folder':'galeri'},headers={'X-Upload-Token':token})
    if code!=200:raise ValueError('Hostinger menolak unggahan (HTTP %s).'%code)
    try:path=json.loads(body)['path']
    except (ValueError,KeyError,TypeError):raise ValueError('Respons unggahan Hostinger tidak valid.')
    if not isinstance(path,str) or not path.startswith('galeri/') or '..' in path or '\\' in path:raise ValueError('Lokasi media unggahan tidak valid.')
    return path


@staff_member_required(login_url='/accounts/login/')
@require_http_methods(['GET'])
def board(request):
    _permission(request.user,'view')
    q=request.GET.get('q','').strip()[:120];category=request.GET.get('category','');visibility=request.GET.get('visibility','')
    records=GalleryPhoto.objects.all()
    if q:records=records.filter(Q(title__icontains=q)|Q(caption__icontains=q))
    if category in dict(GalleryPhoto._meta.get_field('category').choices):records=records.filter(category=category)
    if visibility in ('1','0'):records=records.filter(is_visible=visibility=='1')
    page=Paginator(records,8).get_page(request.GET.get('page'))
    return render(request,'panel/gallery_board.html',_ctx(title='Galeri website',active='gallery',page=page,q=q,category=category,visibility=visibility,categories=GalleryPhoto._meta.get_field('category').choices,total=GalleryPhoto.objects.count(),visible=GalleryPhoto.objects.filter(is_visible=True).count()))


@staff_member_required(login_url='/accounts/login/')
@require_http_methods(['GET','POST'])
def edit(request,pk=None):
    _permission(request.user,'change' if pk else 'add')
    photo=get_object_or_404(GalleryPhoto,pk=pk) if pk else GalleryPhoto()
    form=GalleryForm(request.POST if request.method=='POST' else None,request.FILES if request.method=='POST' else None,instance=photo)
    if request.method=='POST' and form.is_valid():
        obj=form.save(commit=False)
        try:
            if form.processed:
                processed=form.processed
                image_path=_upload(processed['full'],'galeri.webp')
                thumb_path=_upload(processed['thumb'],'galeri-thumbnail.webp')
                obj.image_path=image_path;obj.thumb_path=thumb_path;obj.width=processed['width'];obj.height=processed['height'];obj.source_hash=processed['hash'];obj.source_name=processed['name']
            now=timezone.now()
            if not obj.pk:obj.created_at=now
            obj.updated_at=now
            with transaction.atomic():obj.save()
        except (ValueError,OSError) as exc:
            form.add_error('photo',str(exc))
        else:
            messages.success(request,'Foto galeri tersimpan. Status tampil berlaku langsung di website.')
            return redirect('panel:gallery_board')
    return render(request,'panel/gallery_form.html',_ctx(title='Edit foto galeri' if pk else 'Tambah foto galeri',active='gallery',form=form,photo=photo))


@staff_member_required(login_url='/accounts/login/')
@require_http_methods(['POST'])
def toggle(request,pk):
    _permission(request.user,'change')
    with transaction.atomic():
        photo=get_object_or_404(GalleryPhoto.objects.select_for_update(),pk=pk)
        photo.is_visible=not photo.is_visible;photo.updated_at=timezone.now();photo.save(update_fields=['is_visible','updated_at'])
    messages.success(request,'Foto ditampilkan.' if photo.is_visible else 'Foto disembunyikan dari galeri.')
    return redirect('panel:gallery_board')


@staff_member_required(login_url='/accounts/login/')
@require_http_methods(['GET','POST'])
def delete(request,pk):
    _permission(request.user,'delete')
    photo=get_object_or_404(GalleryPhoto,pk=pk)
    if request.method=='POST':
        if request.POST.get('confirm')!='delete':
            messages.error(request,'Konfirmasi penghapusan diperlukan.')
        else:
            photo.delete();messages.success(request,'Foto dihapus dari daftar dan galeri publik.');return redirect('panel:gallery_board')
    return render(request,'panel/gallery_delete.html',_ctx(title='Hapus foto galeri',active='gallery',photo=photo))
