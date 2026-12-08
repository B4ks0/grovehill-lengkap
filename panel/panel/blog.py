"""Public website articles: editorial drafts, scheduled publication, and sources."""
from django import forms
from django.contrib import messages
from django.contrib.admin.views.decorators import staff_member_required
from django.core.exceptions import PermissionDenied
from django.core.paginator import Paginator
from django.db import transaction
from django.db.models import Q
from django.forms import inlineformset_factory, BaseInlineFormSet
from django.shortcuts import get_object_or_404, redirect, render
from django.utils import timezone
from django.views.decorators.http import require_http_methods
from .models import BlogArticle, BlogArticleSource
from .views import _ctx


class ArticleForm(forms.ModelForm):
    class Meta:
        model = BlogArticle
        fields = ['title', 'slug', 'category', 'summary', 'body', 'author_name', 'title_en', 'summary_en', 'body_en', 'status', 'published_at', 'is_featured']
        widgets = {
            'body': forms.Textarea(attrs={'rows': 18}), 'body_en': forms.Textarea(attrs={'rows': 18}),
            'summary': forms.Textarea(attrs={'rows': 3}), 'summary_en': forms.Textarea(attrs={'rows': 3}),
            'published_at': forms.DateTimeInput(format='%Y-%m-%dT%H:%M', attrs={'type': 'datetime-local'}),
        }
        help_texts = {
            'slug': 'Alamat artikel, contoh: bahasa-inggris-untuk-karier. Pertahankan setelah terbit agar tautan tidak putus.',
            'body': 'Format Markdown: ## Subjudul, paragraf dipisah baris kosong, - daftar, **tebal**, [teks](https://sumber). Jangan ulang judul utama di isi.',
            'published_at': 'Kosong saat publikasi = terbit sekarang. Tanggal mendatang = terjadwal, belum tampil publik.',
            'body_en': 'Opsional. Versi Inggris tampil hanya jika judul, ringkasan, dan isi Inggris lengkap.',
        }

    def __init__(self, *args, **kwargs):
        super().__init__(*args, **kwargs)
        for field in self.fields.values():
            field.widget.attrs['class'] = 'form-check-input' if isinstance(field.widget, forms.CheckboxInput) else 'form-select' if isinstance(field.widget, forms.Select) else 'form-control'

    def clean(self):
        data = super().clean()
        english = [bool((data.get(key) or '').strip()) for key in ['title_en', 'summary_en', 'body_en']]
        if any(english) and not all(english):
            raise forms.ValidationError('Lengkapi ketiga kolom Inggris atau kosongkan semuanya.')
        if data.get('status') == 'published' and not data.get('published_at'):
            data['published_at'] = timezone.now()
        return data


class SourceForm(forms.ModelForm):
    class Meta:
        model = BlogArticleSource
        fields = ['title', 'publisher', 'url', 'published_on', 'accessed_on', 'sort_order']
        widgets = {'published_on': forms.DateInput(format='%Y-%m-%d', attrs={'type': 'date'}), 'accessed_on': forms.DateInput(format='%Y-%m-%d', attrs={'type': 'date'})}

    def __init__(self, *args, **kwargs):
        super().__init__(*args, **kwargs)
        for field in self.fields.values():
            field.widget.attrs['class'] = 'form-control'
        self.fields['sort_order'].required = False
        if not self.instance.pk:
            self.initial['sort_order'] = None

    def clean_sort_order(self):
        return self.cleaned_data.get('sort_order') or 0

    def clean_url(self):
        url = self.cleaned_data['url']
        if not url.lower().startswith(('https://', 'http://')):
            raise forms.ValidationError('Gunakan tautan HTTP atau HTTPS.')
        return url


class RequiredSources(BaseInlineFormSet):
    def clean(self):
        super().clean()
        if any(self.errors):
            return
        if self.instance.status == 'published' and not any(f.cleaned_data and not f.cleaned_data.get('DELETE') for f in self.forms):
            raise forms.ValidationError('Artikel publikasi membutuhkan minimal satu sumber yang jelas.')


SourceFormSet = inlineformset_factory(BlogArticle, BlogArticleSource, form=SourceForm, formset=RequiredSources, extra=1, can_delete=True, max_num=12, validate_max=True)


def _permission(user, action):
    if not user.has_perm('panel.' + action + '_blogarticle'):
        raise PermissionDenied


@staff_member_required(login_url='/accounts/login/')
@require_http_methods(['GET'])
def board(request):
    _permission(request.user, 'view')
    articles = BlogArticle.objects.all().order_by('-updated_at')
    q = request.GET.get('q', '').strip()[:120]
    status = request.GET.get('status', '')
    if q:
        articles = articles.filter(Q(title__icontains=q) | Q(title_en__icontains=q))
    if status in ('draft', 'published'):
        articles = articles.filter(status=status)
    page = Paginator(articles, 12).get_page(request.GET.get('page'))
    return render(request, 'panel/blog_board.html', _ctx(title='Blog Website Publik', page=page, q=q, status=status, now=timezone.now()))


@staff_member_required(login_url='/accounts/login/')
@require_http_methods(['GET', 'POST'])
def edit(request, pk=None):
    _permission(request.user, 'change' if pk else 'add')
    article = get_object_or_404(BlogArticle, pk=pk) if pk else BlogArticle()
    form = ArticleForm(request.POST or None, instance=article)
    sources = SourceFormSet(request.POST or None, instance=article, prefix='sources')
    if request.method == 'POST':
        valid = form.is_valid()
        valid_sources = sources.is_valid()
        if valid and valid_sources:
            with transaction.atomic():
                article = form.save()
                sources.instance = article
                sources.save()
            messages.success(request, 'Artikel disimpan. Draf dan publikasi terjadwal belum tampil di website sampai waktunya.')
            return redirect('panel:blog_edit', pk=article.pk)
    return render(request, 'panel/blog_form.html', _ctx(title='Edit Artikel Blog' if pk else 'Artikel Blog Baru', form=form, sources=sources, article=article))
