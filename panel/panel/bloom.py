"""CEFR × Bloom teaching rubric in the shared LMS database."""
from .student_visibility import active_users
import json
from datetime import date
from urllib.parse import urlencode
from uuid import uuid4

from django import forms
from django.contrib import messages
from django.contrib.auth.decorators import login_required
from django.db import transaction
from django.db.models import Count
from django.db.models import Q
from django.core.paginator import Paginator
from django.http import JsonResponse
from django.shortcuts import get_object_or_404, redirect, render
from django.utils import timezone
from django.views.decorators.http import require_POST

from .models import BloomIndicator, BloomSkillAssessment, Users
from .views import _ctx, _paginated_ctx

CEFR = ['Pre-A1', 'A1', 'A2', 'B1', 'B2', 'C1', 'C2']
BLOOM = {
    'remember': 'Mengingat', 'understand': 'Memahami', 'apply': 'Menerapkan',
    'analyze': 'Menganalisis', 'evaluate': 'Mengevaluasi', 'create': 'Mencipta',
}
AREAS = {
    'vocabulary': 'Kosakata', 'grammar': 'Tata bahasa', 'reading': 'Membaca',
    'listening': 'Menyimak', 'speaking': 'Berbicara', 'writing': 'Menulis',
    'pragmatics': 'Komunikasi sesuai situasi', 'mediation': 'Menjelaskan ulang informasi',
}
# Penilaian memakai 1–5 bintang. Kolom `score` tetap menyimpan persen (bintang × 20)
# supaya patokan lama "tercapai = skor ≥ 75" di LMS dan panel tetap berlaku tanpa
# mengubah struktur tabel: 4 bintang (80) dan 5 bintang (100) terhitung tercapai.
BINTANG = {1: 'Perlu latihan', 2: 'Perlu latihan', 3: 'Berkembang', 4: 'Tercapai', 5: 'Mahir'}
# Penilaian ditampilkan sepenuhnya dalam bahasa Inggris (konten indikator + label).
BINTANG_EN = {1: 'Needs practice', 2: 'Needs practice', 3: 'Developing', 4: 'Achieved', 5: 'Mastered'}
BLOOM_EN = {'remember': 'Remember', 'understand': 'Understand', 'apply': 'Apply',
            'analyze': 'Analyse', 'evaluate': 'Evaluate', 'create': 'Create'}
AREAS_EN = {'vocabulary': 'Vocabulary', 'grammar': 'Grammar', 'reading': 'Reading', 'listening': 'Listening',
            'speaking': 'Speaking', 'writing': 'Writing', 'pragmatics': 'Pragmatics', 'mediation': 'Mediation'}
_MONTHS_EN = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']


def _date_en(d):
    return f'{d.day} {_MONTHS_EN[d.month - 1]} {d.year}'


def _en(indicator):
    """Konten Inggris indikator; jatuh ke versi Indonesia hanya kalau EN belum diisi."""
    return {
        'title': indicator.title_en or indicator.title,
        'description': indicator.description_en or indicator.description,
        'criteria': list(indicator.criteria_en or indicator.criteria or [])[:3],
        'example': indicator.example_en or '',
        'topics': list(indicator.topics_en or indicator.topics or []),
    }


def _bintang(score):
    """Skor persen tersimpan -> jumlah bintang 0–5 (None kalau belum dinilai)."""
    if score is None:
        return None
    return max(0, min(5, round(score / 20)))





class IndicatorForm(forms.Form):
    cefr_level = forms.ChoiceField(label='Tingkat CEFR', choices=[(x, x) for x in CEFR])
    bloom_level = forms.ChoiceField(label='Proses Bloom', choices=list(BLOOM.items()))
    area = forms.ChoiceField(label='Area bahasa', choices=list(AREAS.items()))
    title_en = forms.CharField(label='Skill (English, "Can …")', max_length=255,
                               help_text='Contoh: Can describe a past holiday and explain why they chose it')
    description_en = forms.CharField(label='Description (English)', widget=forms.Textarea)
    criterion_en_1 = forms.CharField(label='Criterion 1 (English)', max_length=500)
    criterion_en_2 = forms.CharField(label='Criterion 2 (English)', max_length=500)
    criterion_en_3 = forms.CharField(label='Criterion 3 (English)', max_length=500)
    example_en = forms.CharField(label='Concrete example (English)', widget=forms.Textarea,
                                 help_text='Tugas nyata + ucapan/tulisan murid yang menunjukkan skill ini di level CEFR-nya.')
    title = forms.CharField(label='Kemampuan (Indonesia, opsional)', max_length=255, required=False)
    description = forms.CharField(label='Penjelasan (Indonesia, opsional)', widget=forms.Textarea, required=False)
    topics = forms.CharField(label='Topic tags (English, comma-separated)', max_length=400,
                             help_text='Contoh: Present simple, Daily routines, Questions')
    criterion_1 = forms.CharField(label='Kriteria 1 (Indonesia, opsional)', max_length=500, required=False)
    criterion_2 = forms.CharField(label='Kriteria 2 (Indonesia, opsional)', max_length=500, required=False)
    criterion_3 = forms.CharField(label='Kriteria 3 (Indonesia, opsional)', max_length=500, required=False)
    sort_order = forms.IntegerField(label='Urutan', min_value=0, initial=0)
    is_active = forms.BooleanField(label='Tampilkan ke siswa', required=False, initial=True)

    @classmethod
    def from_indicator(cls, indicator):
        data = {field: getattr(indicator, field) for field in
                ('cefr_level', 'bloom_level', 'area', 'title', 'description', 'sort_order', 'is_active')}
        for index, criterion in enumerate(indicator.criteria[:3], 1):
            data[f'criterion_{index}'] = criterion
        data['title_en'] = indicator.title_en or ''
        data['description_en'] = indicator.description_en or ''
        data['example_en'] = indicator.example_en or ''
        for index, criterion in enumerate((indicator.criteria_en or [])[:3], 1):
            data[f'criterion_en_{index}'] = criterion
        data['topics'] = ', '.join(indicator.topics_en or indicator.topics or [])
        return cls(initial=data)

    def clean_topics(self):
        tags = list(dict.fromkeys(part.strip() for part in self.cleaned_data['topics'].split(',') if part.strip()))
        if not 1 <= len(tags) <= 8 or any(len(tag) > 40 for tag in tags):
            raise forms.ValidationError('Isi 1–8 tag; tiap tag maksimal 40 karakter.')
        return tags

    def save(self, indicator=None):
        indicator = indicator or BloomIndicator(skill_key='custom_' + uuid4().hex)
        for field in ('cefr_level', 'bloom_level', 'area', 'sort_order', 'is_active'):
            setattr(indicator, field, self.cleaned_data[field])
        indicator.title_en = self.cleaned_data['title_en'].strip()
        indicator.description_en = self.cleaned_data['description_en'].strip()
        indicator.criteria_en = [self.cleaned_data[f'criterion_en_{i}'].strip() for i in range(1, 4)]
        indicator.example_en = self.cleaned_data['example_en'].strip()
        # Kolom Indonesia NOT NULL di DB; kalau dikosongkan, isi dengan versi Inggris.
        indicator.title = (self.cleaned_data['title'] or '').strip() or indicator.title_en
        indicator.description = (self.cleaned_data['description'] or '').strip() or indicator.description_en
        criteria_id = [(self.cleaned_data[f'criterion_{i}'] or '').strip() for i in range(1, 4)]
        indicator.criteria = criteria_id if all(criteria_id) else indicator.criteria_en
        # Tag di form kini berbahasa Inggris; tag Indonesia lama dibiarkan, indikator baru memakai tag yang sama.
        indicator.topics_en = self.cleaned_data['topics']
        if not indicator.topics:
            indicator.topics = self.cleaned_data['topics']
        now = timezone.now()
        if not indicator.pk:
            indicator.created_at = now
        indicator.updated_at = now
        indicator.save()
        return indicator


class AssessmentForm(forms.Form):
    student = forms.ModelChoiceField(label='Siswa', queryset=active_users().filter(role='student').order_by('name'))
    indicator = forms.ModelChoiceField(label='Indikator', queryset=BloomIndicator.objects.filter(is_active=True).order_by('sort_order', 'id'))
    stars = forms.TypedChoiceField(label='Bintang', coerce=int, choices=[(n, n) for n in range(1, 6)],
                                   widget=forms.RadioSelect)
    assessed_on = forms.DateField(label='Date assessed', initial=date.today, widget=forms.DateInput(attrs={'type': 'date'}))
    evidence = forms.CharField(label='Evidence (optional)', required=False, max_length=2000, widget=forms.Textarea)
    note = forms.CharField(label='Follow-up note (optional)', required=False, max_length=2000, widget=forms.Textarea)

    def clean_assessed_on(self):
        value = self.cleaned_data['assessed_on']
        if value > date.today():
            raise forms.ValidationError('The date cannot be in the future.')
        return value


@login_required
def board(request):
    cefr = request.GET.get('cefr', 'A1')
    if cefr not in CEFR:
        cefr = 'A1'
    students = list(active_users().filter(role='student').order_by('name').only('id', 'name', 'nickname', 'email', 'english_level'))
    chosen = request.GET.get('student')
    student = next((x for x in students if str(x.id) == chosen), None) if chosen else (students[0] if students else None)
    indicators = list(BloomIndicator.objects.filter(cefr_level=cefr).order_by('sort_order', 'id'))
    latest = {}
    if student:
        records = BloomSkillAssessment.objects.filter(student=student).order_by('-assessed_on', '-id')
        for record in records:
            latest.setdefault(record.skill_key, record)
    q = request.GET.get('q', '').strip()[:80]
    bloom = request.GET.get('bloom', '')
    area = request.GET.get('area', '')
    available_topics = sorted({tag for item in indicators for tag in (item.topics_en or item.topics or [])})
    topic = request.GET.get('topic', '')
    if topic not in available_topics:
        topic = ''
    filtered = BloomIndicator.objects.filter(cefr_level=cefr).order_by('sort_order', 'id')
    if q:
        filtered = filtered.filter(Q(title__icontains=q) | Q(description__icontains=q)
                                   | Q(title_en__icontains=q) | Q(description_en__icontains=q))
    if bloom in BLOOM:
        filtered = filtered.filter(bloom_level=bloom)
    if area in AREAS:
        filtered = filtered.filter(area=area)
    if topic:
        filtered = [item for item in filtered if topic in (item.topics_en or item.topics or [])]
    page_obj = Paginator(filtered, 12).get_page(request.GET.get('page'))
    query = request.GET.copy()
    query.pop('page', None)
    query['cefr'] = cefr
    if student:
        query['student'] = student.id
    counts = dict(BloomIndicator.objects.filter(is_active=True).values_list('cefr_level').annotate(total=Count('id')))
    levels = [(x, counts.get(x, 0)) for x in CEFR]
    return render(request, 'panel/bloom_board.html', _ctx(
        title='Bloom × CEFR skills map', levels=levels, cefr=cefr, page_obj=page_obj,
        students=students, student=student, q=q, selected_bloom=bloom, selected_area=area,
        selected_topic=topic, available_topics=available_topics,
        page_query=query.urlencode(),
        total=len(indicators), assessed=sum(i.skill_key in latest for i in indicators),
        achieved=sum(i.skill_key in latest and latest[i.skill_key].score >= 75 for i in indicators),
        areas=AREAS_EN, bloom=BLOOM_EN,
    ))


@login_required
def indicator_detail(request, pk):
    indicator = get_object_or_404(BloomIndicator, pk=pk)
    students = list(active_users().filter(role='student').order_by('name').only('id', 'name', 'nickname', 'email'))
    chosen = request.GET.get('student')
    student = next((x for x in students if str(x.id) == chosen), None) if chosen else (students[0] if students else None)
    history = list(BloomSkillAssessment.objects.filter(student=student, skill_key=indicator.skill_key)
                   .order_by('-assessed_on', '-id')) if student else []
    for entry in history:
        entry.bintang = _bintang(entry.score)
        entry.label = BINTANG_EN.get(entry.bintang, 'Needs practice')
        entry.tanggal_en = _date_en(entry.assessed_on)
    assessment = AssessmentForm(initial={'student': student, 'indicator': indicator, 'assessed_on': date.today()})
    assessment.fields['student'].widget = forms.HiddenInput()
    assessment.fields['indicator'].widget = forms.HiddenInput()
    query = {'cefr': indicator.cefr_level}
    for key in ('student', 'page', 'q', 'bloom', 'area', 'topic'):
        value = request.GET.get(key)
        if value:
            query[key] = value
    if student:
        query['student'] = student.id
    return render(request, 'panel/bloom_indicator_detail.html', _paginated_ctx(request, {'history':'history_page'}, 
        title=indicator.title, indicator=indicator, student=student, students=students,
        history=history, assessment=assessment, bloom_label=BLOOM_EN.get(indicator.bloom_level, indicator.bloom_level),
        area_label=AREAS_EN.get(indicator.area, indicator.area), back_query=urlencode(query), en=_en(indicator),
    ))


@login_required
@require_POST
def assess(request):
    form = AssessmentForm(request.POST)
    if not form.is_valid():
        for field, errors in form.errors.items():
            for error in errors:
                messages.error(request, f'{field}: {error}')
        indicator_id = request.POST.get('indicator', '')
        if indicator_id.isdecimal() and BloomIndicator.objects.filter(pk=int(indicator_id)).exists():
            return redirect('panel:bloom_indicator_detail', pk=int(indicator_id))
        return redirect('panel:bloom_board')
    student = form.cleaned_data['student']
    indicator = form.cleaned_data['indicator']
    assessor = Users.objects.filter(email__iexact=request.user.email, role__in=['admin', 'instructor']).first()
    BloomSkillAssessment.objects.create(
        student=student, assessor=assessor, skill_key=indicator.skill_key,
        score=form.cleaned_data['stars'] * 20, assessed_on=form.cleaned_data['assessed_on'],
        evidence=form.cleaned_data['evidence'].strip(),
        note=form.cleaned_data['note'].strip() or None,
        created_at=timezone.now(), updated_at=timezone.now(),
    )
    messages.success(request, 'Rating saved. Earlier ratings stay in the history.')
    return redirect(f'/bloom/indicators/{indicator.id}/?student={student.id}')


@login_required
def indicator_form(request, pk=None):
    indicator = get_object_or_404(BloomIndicator, pk=pk) if pk else None
    form = IndicatorForm(request.POST if request.method == 'POST' else None) if request.method == 'POST' else (IndicatorForm.from_indicator(indicator) if indicator else IndicatorForm(initial={'cefr_level': request.GET.get('cefr', 'A1'), 'is_active': True}))
    if request.method == 'POST' and form.is_valid():
        with transaction.atomic():
            saved = form.save(indicator)
        messages.success(request, 'Indikator tersimpan dan katalog LMS diperbarui.')
        return redirect('panel:bloom_indicator_detail', pk=saved.id)
    return render(request, 'panel/bloom_indicator_form.html', _ctx(
        title='Ubah indikator' if indicator else 'Tambah indikator', form=form, indicator=indicator,
    ))


def _murid_dipilih(request, students):
    chosen = request.GET.get('student')
    return next((x for x in students if str(x.id) == chosen), None) if chosen else (students[0] if students else None)


@login_required
def deck(request):
    """Penilaian ala kuis: satu kartu indikator per layar, tap bintang -> kartu berikutnya."""
    students = list(active_users().filter(role='student').order_by('name').only('id', 'name', 'nickname', 'email', 'english_level'))
    student = _murid_dipilih(request, students)
    cefr = request.GET.get('cefr')
    if cefr not in CEFR:
        level = (getattr(student, 'english_level', '') or '').strip().upper()
        cefr = next((x for x in CEFR if x.upper() == level), 'A1')
    indicators = list(BloomIndicator.objects.filter(cefr_level=cefr, is_active=True).order_by('sort_order', 'id'))
    latest = {}
    if student:
        for record in BloomSkillAssessment.objects.filter(student=student).order_by('-assessed_on', '-id'):
            latest.setdefault(record.skill_key, record)
    cards = []
    for item in indicators:
        record = latest.get(item.skill_key)
        cards.append({
            'key': item.skill_key, **_en(item),
            'bloom': BLOOM_EN.get(item.bloom_level, item.bloom_level), 'area': AREAS_EN.get(item.area, item.area),
            'bintang': _bintang(record.score) if record else None,
            'tanggal': _date_en(record.assessed_on) if record else None,
        })
    # Progres tiap tingkat untuk tab CEFR: berapa indikator aktif yang sudah punya nilai.
    keys_by_level = {}
    for key, level in BloomIndicator.objects.filter(is_active=True).values_list('skill_key', 'cefr_level'):
        keys_by_level.setdefault(level, []).append(key)
    levels = [(x, sum(k in latest for k in keys_by_level.get(x, [])), len(keys_by_level.get(x, []))) for x in CEFR]
    nxt = next((x for x in CEFR[CEFR.index(cefr) + 1:] if keys_by_level.get(x)), None)
    return render(request, 'panel/bloom_deck.html', _ctx(
        title=f'Bloom assessment {cefr}', students=students, student=student, cefr=cefr, levels=levels,
        cards=cards, next_cefr=nxt, labels=BINTANG_EN,
    ))


@login_required
@require_POST
def deck_save(request):
    """Simpan satu tap bintang. Selalu baris baru: nilai lama tetap jadi riwayat."""
    try:
        data = json.loads(request.body or b'{}')
        stars = int(data.get('stars'))
        student_id = int(data.get('student'))
    except (ValueError, TypeError):
        return JsonResponse({'ok': False, 'error': 'Incomplete data.'}, status=400)
    if not 1 <= stars <= 5:
        return JsonResponse({'ok': False, 'error': 'Stars must be 1–5.'}, status=400)
    student = active_users().filter(pk=student_id, role='student').first()
    indicator = BloomIndicator.objects.filter(skill_key=str(data.get('key', '')), is_active=True).first()
    if not student or not indicator:
        return JsonResponse({'ok': False, 'error': 'Student or indicator not found.'}, status=404)
    assessor = Users.objects.filter(email__iexact=request.user.email, role__in=['admin', 'instructor']).first()
    now = timezone.now()
    BloomSkillAssessment.objects.create(
        student=student, assessor=assessor, skill_key=indicator.skill_key, score=stars * 20,
        assessed_on=date.today(), evidence='', note=None, created_at=now, updated_at=now,
    )
    return JsonResponse({'ok': True, 'bintang': stars, 'label': BINTANG_EN[stars],
                         'tanggal': _date_en(date.today())})
