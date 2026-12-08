import json
import os
import secrets
import urllib.request
from calendar import monthrange
from datetime import date

from django import forms
from django.apps import apps
from django.core.cache import cache
from django.contrib import messages
from django.contrib.auth.decorators import login_required
from django.core.paginator import Paginator
from django.db import models as djm
from django.db import transaction
from django.db.models import Q
from django.forms import modelform_factory
from django.http import Http404, JsonResponse
from django.shortcuts import get_object_or_404, redirect, render

from django.utils import timezone

from .gender import GENDER_LABELS, GenderChoiceField, normalize_gender
from .student_visibility import active_students, active_users, visible_queryset, filter_form_choices, classroom_label, FINANCIAL_MODELS

from .config import (AUTO_NOW_FIELDS, AUTO_POINTS, BADGES, CHOICE_LABELS, CONFIG,
                     FIELD_CHOICES, FIELD_ORDER, FORM_DEFAULTS, GLOBAL_CHOICES,
                     GROUP_ORDER, HIDDEN_MODELS, JSON_TEMPLATES, PAKET_PAGE_SPECS,
                     SHORT_SLUGS, TYPED_JSON)


def _labels(slug, field):
    """Peta {nilai: label ramah} untuk sebuah kolom, atau {} kalau tidak ada."""
    return CHOICE_LABELS.get(slug, {}).get(field, {})


def _validate_paket(raw):
    """Validasi struktur Paket Tugas: array halaman, tiap halaman type valid + field wajib terisi.
    Kembalikan pesan error (str) atau None kalau valid."""
    try:
        pages = json.loads(raw)
    except Exception as e:
        return f'Paket harus JSON valid: {e}'
    if not isinstance(pages, list) or not pages:
        return 'Paket harus berisi minimal 1 halaman.'
    for i, p in enumerate(pages, 1):
        if not isinstance(p, dict) or 'type' not in p:
            return f'Halaman {i}: tiap halaman butuh "type".'
        t = p.get('type')
        if t not in PAKET_PAGE_SPECS:
            return f'Halaman {i}: jenis "{t}" tidak dikenal (pilih: {", ".join(PAKET_PAGE_SPECS)}).'
        for field in PAKET_PAGE_SPECS[t]:
            val = p.get(field)
            if val is None or (isinstance(val, str) and not val.strip()) or (isinstance(val, list) and not val):
                return f'Halaman {i} ({t}): "{field}" belum diisi.'
        if t == 'quiz':
            opts = p.get('pilihan')
            if not isinstance(opts, list) or len([o for o in opts if str(o).strip()]) < 2:
                return f'Halaman {i} (quiz): butuh minimal 2 pilihan jawaban.'
            if str(p.get('jawaban', '')).strip().upper() not in [chr(65 + n) for n in range(len(opts))]:
                return f'Halaman {i} (quiz): kunci jawaban harus salah satu huruf pilihan (A/B/C/...).'
    return None

_ALIAS = {v: k for k, v in SHORT_SLUGS.items()}


def _short(name):
    return SHORT_SLUGS.get(name, name)


def _models():
    return {m._meta.model_name: m for m in apps.get_app_config('panel').get_models()}


def _cfg(slug):
    return CONFIG.get(slug, {})


def _groups():
    ms = _models()
    groups = []
    for gtitle, slugs in GROUP_ORDER.items():
        entries = []
        for slug in slugs:
            m = ms.get(slug)
            if not m:
                continue
            entries.append({
                'slug': _short(slug),
                'name': slug,
                'icon': _cfg(slug).get('icon', '•'),
                'verbose': str(m._meta.verbose_name_plural),
                'table': m._meta.db_table,
            })
        groups.append((gtitle, entries))
    return groups


def _get_model(slug):
    name = _ALIAS.get(slug, slug)
    m = _models().get(name)
    if m is None or name in HIDDEN_MODELS:
        raise Http404
    return m


def _is_jsonish(text):
    if not isinstance(text, str):
        return False
    t = text.strip()
    return (t.startswith('{') and t.endswith('}')) or (t.startswith('[') and t.endswith(']'))


def _pretty_json(text):
    try:
        return json.dumps(json.loads(text), indent=2, ensure_ascii=False)
    except Exception:
        return text


def _display(value, field_name=''):
    """Bungkus nilai jadi dict siap render: teks + badge opsional."""
    if value is None or value == '':
        return {'text': '—', 'badge': None}
    text = str(value)
    if value is True:
        return {'text': 'Yes', 'badge': 'success'}
    if value is False:
        return {'text': 'No', 'badge': 'secondary'}
    return {'text': text, 'badge': BADGES.get(text.lower())}


def _choices_for(model, slug, fname):
    """Pilihan dropdown untuk sebuah kolom: kurasi + nilai yang sudah ada di data."""
    if fname in ('jenis_kelamin', 'gender'):
        return list(GENDER_LABELS)
    curated = FIELD_CHOICES.get(slug, {}).get(fname) or GLOBAL_CHOICES.get(fname)
    if curated is None and fname.endswith('_grade'):
        curated = GLOBAL_CHOICES.get('final_grade', ['A', 'B', 'C', 'D', 'E'])
    if curated is None:
        return None
    try:
        existing = list(visible_queryset(model.objects.all()).exclude(**{fname: ''}).exclude(**{f'{fname}__isnull': True})
                        .values_list(fname, flat=True).distinct()[:30])
    except Exception:
        existing = []
    vals = list(curated) + [v for v in existing if v not in curated]
    return vals


def _student_form_classroom(form):
    """Form murid: Classroom → pilih KELOMPOK KELAS (1A, 1B, PPA, …); Privat → pilih paket."""
    CG = _models().get('reportcardappclassgroup')
    groups = list(CG.objects.filter(is_active=1).order_by('name').values_list('id', 'name')) if CG is not None else []
    if 'class_group_id' in form.fields:
        cur = form.instance.class_group_id if form.instance and form.instance.pk else None
        if cur and cur not in dict(groups) and CG is not None:
            nonaktif = CG.objects.filter(pk=cur).values_list('name', flat=True).first()
            groups.append((cur, f'{nonaktif or cur} (nonaktif)'))
        form.fields['class_group_id'] = forms.TypedChoiceField(
            label='Kelas (kelompok kelas)', required=False, coerce=int, empty_value=None,
            choices=[('', '— belum masuk kelompok —')] + groups,
            help_text='Khusus murid Classroom. Nama kelas ini yang tampil di LMS murid. Tutor kelompok ikut diterapkan.')
        form.initial['class_group_id'] = cur
    if 'kelas' in form.fields:
        form.fields['kelas'].label = 'Paket (khusus privat)'
        form.fields['kelas'].help_text = 'Hanya untuk murid Privat (starter/reguler). Murid Classroom tidak memakai paket.'
    if 'program' in form.fields:
        form.fields['program'].help_text = 'Classroom → pilih kelas di bawah. Privat → pilih paket.'
    if form.fields:
        order = list(form.fields)
        for name in ('class_group_id', 'kelas'):
            if name in order and 'program' in order:
                order.remove(name)
                order.insert(order.index('program') + 1, name)
        form.order_fields(order)


def murid_nonaktif_ids():
    """student.id yang akun LMS-nya dinonaktifkan (berhenti les) — tidak boleh ditagih lagi."""
    U = _models().get('users')
    if U is None:
        return set()
    return set(U.objects.filter(role='student', is_active=0, backend_student_id__isnull=False)
               .values_list('backend_student_id', flat=True))


def _payment_clean_nonaktif(form, data):
    """Tagihan BARU yang belum lunas untuk murid nonaktif ditolak. Mencatat pembayaran lama yang
    sudah lunas tetap boleh, begitu juga mengedit tagihan yang sudah ada."""
    st = data.get('student')
    if not st or (form.instance and form.instance.pk) or data.get('status') == 'lunas':
        return
    if st.pk in murid_nonaktif_ids():
        form.add_error('student', f'{st} sudah nonaktif (berhenti les), jadi tidak ditagih lagi. '
                                  'Aktifkan dulu akunnya di Akses LMS kalau ia kembali les.')


def _student_clean_classroom(form, data):
    from .profile_sync import email_conflict
    candidate = form._meta.model(pk=form.instance.pk, email=data.get('email') or '')
    if email_conflict(candidate):
        form.add_error('email', 'Email ini sudah dipakai akun atau pelajar lain.')
    program = (data.get('program') or '').strip()
    if program == 'classroom':
        data['kelas'] = ''                      # classroom TANPA paket
        gid = data.get('class_group_id')
        if gid:
            CG = _models().get('reportcardappclassgroup')
            g = CG.objects.filter(pk=gid).first() if CG is not None else None
            if g is None:
                form.add_error('class_group_id', 'Kelompok kelas tidak ditemukan.')
            elif g.instructor_id:
                data['instructor_id'] = g.instructor_id   # tutor mengikuti kelompok
    elif program == 'privat':
        data['class_group_id'] = None           # murid privat tidak masuk kelompok kelas
        if not data.get('kelas'):
            form.add_error('kelas', 'Murid Privat wajib punya paket (starter/reguler).')


def _form_for(model, slug):
    cfg = _cfg(slug)
    hide = set(cfg.get('hide_fields', []))
    json_fields = set(cfg.get('json_fields', []))
    templates = JSON_TEMPLATES.get(slug, {})
    typed = TYPED_JSON.get(slug)
    choice_map = {}

    fields, widgets = [], {}
    for f in model._meta.fields:
        if not f.editable or f.primary_key:
            continue
        if slug == 'reportcardapplessonsession' and f.name == 'materi':
            continue
        fields.append(f.name)
        if f.name == 'cover_emoji':
            widgets[f.name] = forms.HiddenInput()
        elif f.name == 'points' and slug in AUTO_POINTS:
            widgets[f.name] = forms.HiddenInput()
        elif f.name in cfg.get('article_fields', []):
            widgets[f.name] = forms.Textarea(attrs={'rows': 6, 'class': 'article-editor d-none'})
        elif typed and f.name == typed['field']:
            widgets[f.name] = forms.Textarea(attrs={
                'rows': 10, 'class': 'font-monospace json-editor', 'spellcheck': 'false',
                'data-switch': typed['switch'],
                'data-templates': json.dumps(typed['templates']),
                'data-plain-hints': json.dumps(typed.get('plain_hint', {})),
            })
        elif isinstance(f, djm.DateField) and not isinstance(f, djm.DateTimeField):
            widgets[f.name] = forms.DateInput(attrs={'type': 'date'}, format='%Y-%m-%d')
        elif isinstance(f, djm.DateTimeField):
            widgets[f.name] = forms.DateTimeInput(attrs={'type': 'datetime-local'}, format='%Y-%m-%dT%H:%M')
        elif f.name in json_fields:
            attrs = {'rows': 10, 'class': 'font-monospace json-editor', 'spellcheck': 'false'}
            if f.name in templates:
                attrs['data-template'] = templates[f.name]
            widgets[f.name] = forms.Textarea(attrs=attrs)
        elif isinstance(f, djm.CharField):
            vals = _choices_for(model, slug, f.name)
            if vals:
                choice_map[f.name] = vals
                lbl = _labels(slug, f.name)
                widgets[f.name] = forms.Select(choices=[('', '— select —')] + [(v, lbl.get(v, v)) for v in vals])
            elif 'email' in f.name:
                widgets[f.name] = forms.EmailInput()
            elif f.name in ('phone', 'telp'):
                widgets[f.name] = forms.TextInput(attrs={'type': 'tel'})
        elif isinstance(f, djm.IntegerField) and f.name in ('tahun', 'year'):
            widgets[f.name] = forms.NumberInput(attrs={'min': 2020, 'max': 2100, 'placeholder': '2026'})

    from .session_ownership import SessionOwnershipForm
    Base = modelform_factory(model, fields=fields, widgets=widgets,
                            form=SessionOwnershipForm if model._meta.model_name == 'reportcardapplessonsession' else forms.ModelForm)

    class PanelForm(Base):
        def __init__(self, *args, **kwargs):
            super().__init__(*args, **kwargs)
            for name in ('jenis_kelamin', 'gender'):
                if name in self.fields:
                    original = self.fields[name]
                    self.fields[name] = GenderChoiceField(label='Jenis kelamin', required=original.required)
                    self.initial[name] = normalize_gender(self.initial.get(name))
            # Nilai lama yang tak ada di daftar pilihan tetap dimunculkan agar tidak hilang saat edit
            for name, vals in choice_map.items():
                if name not in self.fields or name in ('jenis_kelamin', 'gender'):
                    continue
                cur = getattr(self.instance, name, None) if self.instance and self.instance.pk else None
                lbl = _labels(slug, name)
                if cur and cur not in vals:
                    self.fields[name].widget.choices = ([('', '— select —'), (cur, f'{lbl.get(cur, cur)} (existing value)')]
                                                        + [(v, lbl.get(v, v)) for v in vals])
                else:
                    self.fields[name].widget.choices = [('', '— select —')] + [(v, lbl.get(v, v)) for v in vals]
            for name in hide & set(self.fields):
                self.fields[name].help_text = 'Sensitive column — leave as is if unsure.'
            for name in json_fields & set(self.fields):
                self.fields[name].help_text = 'Must be valid JSON. Use the "Insert example" button for a ready-made format.'
            if typed and typed['field'] in self.fields:
                self.fields[typed['field']].help_text = (
                    'Format follows the selected type: quiz & flashcard use JSON '
                    '(the "Insert example" button adapts), other types are plain text.')
            # Default saat tambah data baru
            if not (self.instance and self.instance.pk):
                defaults = dict(FORM_DEFAULTS.get(slug, {}))
                for fn in AUTO_NOW_FIELDS:
                    defaults.setdefault(fn, 'NOW')
                for fn, val in defaults.items():
                    if fn in self.fields and self.initial.get(fn) in (None, ''):
                        if val == 'NOW':
                            val = timezone.now()
                        elif val == 'TODAY':
                            val = timezone.now().date()
                        elif isinstance(val, str) and val.startswith('TODAY+'):
                            from datetime import timedelta
                            val = timezone.now().date() + timedelta(days=int(val[6:]))
                        self.fields[fn].initial = val
            order = FIELD_ORDER.get(slug)
            if order:
                self.order_fields([f for f in order if f in self.fields])
            for fn, lbl in cfg.get('labels', {}).items():
                if fn in self.fields:
                    self.fields[fn].label = lbl
            if slug in AUTO_POINTS and 'points' in self.fields and not self.initial.get('points'):
                self.fields['points'].initial = 100
            if model._meta.model_name == 'reportcardapplessonsession':
                self.order_fields(['session_program', 'class_group_id', 'student'] + list(self.fields))
            if slug == 'reportcardappstudent':
                _student_form_classroom(self)
            filter_form_choices(self)

        def clean(self):
            data = super().clean()
            if slug == 'reportcardappstudent':
                _student_clean_classroom(self, data)
            if slug == 'reportcardapppayment':
                _payment_clean_nonaktif(self, data)
                from .free_months import validate_payment_form
                validate_payment_form(self, data)
            for name in json_fields:
                raw = data.get(name)
                if raw:
                    try:
                        json.loads(raw)
                    except Exception as e:
                        self.add_error(name, f'Invalid JSON: {e}')
            if typed:
                kind = data.get(typed['switch'])
                raw = data.get(typed['field'])
                if raw and kind in typed['templates']:
                    try:
                        json.loads(raw)
                    except Exception as e:
                        self.add_error(typed['field'],
                                       f'Type "{kind}" requires valid JSON: {e}')
                # Paket Tugas: validasi struktur tiap halaman (isi, bukan cuma format)
                if raw and kind in typed.get('json_types', []):
                    err = _validate_paket(raw)
                    if err:
                        self.add_error(typed['field'], err)
            if slug in AUTO_POINTS:
                total = 0
                try:
                    items = json.loads(data.get(AUTO_POINTS[slug]) or '')
                    if isinstance(items, list):
                        total = sum(int(i.get('poin', i.get('points', 0)) or 0)
                                    for i in items if isinstance(i, dict))
                except Exception:
                    pass
                data['points'] = total or data.get('points') or 100
            return data

    return PanelForm


def _suggestions(model, form):
    """Nilai distinct untuk CharField pendek → datalist saran di form."""
    out = {}
    for f in model._meta.fields:
        if isinstance(f, djm.CharField) and not f.choices and f.name in form.fields and (f.max_length or 999) <= 100:
            try:
                vals = list(visible_queryset(model.objects.all()).exclude(**{f.name: ''}).exclude(**{f'{f.name}__isnull': True})
                            .values_list(f.name, flat=True).distinct()[:12])
            except Exception:
                vals = []
            if 1 <= len(vals) <= 12:
                out[f.name] = vals
    return out


def _ctx(**kw):
    kw.setdefault('groups', _groups())
    return kw


def _paginated_ctx(request, names, **kwargs):
    from .pagination import paginate_context
    return paginate_context(request, names, _ctx(**kwargs))


@login_required
def dashboard(request):
    """Dashboard lengkap: keuangan, murid, pembelajaran, penilaian, website (lihat dashboard_stats)."""
    from . import dashboard_stats
    from .dashboard_live import prepare_context
    from .dashboard_finance_filter import selection as finance_selection
    data = prepare_context(request, dashboard_stats.build(force=request.GET.get('segar') == '1', finance_selection=finance_selection(request.GET)))
    response = render(request, 'panel/dashboard.html', _ctx(title='Dashboard', **data))
    response['Cache-Control'] = 'private, no-store, max-age=0'
    return response


@login_required
def model_list(request, slug):
    model = _get_model(slug)
    slug = _short(model._meta.model_name)
    cfg = _cfg(model._meta.model_name)
    field_map = {f.name: f for f in model._meta.fields}

    qs = visible_queryset(model.objects.all())
    fk_names = [f.name for f in model._meta.fields if f.is_relation]
    if fk_names:
        qs = qs.select_related(*fk_names)
    qs = qs.order_by(cfg.get('order', '-pk'))

    # Pencarian teks
    q = request.GET.get('q', '').strip()
    if q:
        names = cfg.get('search') or [f.name for f in model._meta.fields
                                      if isinstance(f, (djm.CharField, djm.TextField))]
        cond = Q()
        for n in names:
            cond |= Q(**{f'{n}__icontains': q})
        if cond:
            qs = qs.filter(cond)

    # Filter dropdown + filter relasi (mis. ?f_student=3 dari halaman detail)
    active_filters = {}
    for key, val in request.GET.items():
        if key.startswith('f_') and val != '':
            name = key[2:]
            f = field_map.get(name)
            if f is None:
                continue
            lookup = f'{name}_id' if f.is_relation else name
            qs = qs.filter(**{lookup: val})
            active_filters[name] = val

    filter_defs = []
    for name in cfg.get('filters', []):
        # Pilihan filter dibaca live dari database (tanpa cache) supaya nilai baru langsung muncul
        try:
            vals = list(visible_queryset(model.objects.all()).exclude(**{name: ''}).exclude(**{f'{name}__isnull': True})
                        .values_list(name, flat=True).distinct().order_by(name)[:30])
        except Exception:
            vals = []
        if vals:
            flbl = _labels(model._meta.model_name, name)
            if name == 'class_group_id':
                CG = _models().get('reportcardappclassgroup')
                flbl = dict(CG.objects.values_list('id', 'name')) if CG is not None else {}
            filter_defs.append({'name': name, 'values': [(v, flbl.get(v, v)) for v in vals],
                                'label': cfg.get('labels', {}).get(name) or str(field_map[name].verbose_name).title(),
                                'active': active_filters.get(name, '')})

    col_names = cfg.get('columns') or [f.name for f in model._meta.fields[:8]]
    labels = cfg.get('labels', {})
    columns = [{'field': field_map[n], 'header': labels.get(n, str(field_map[n].verbose_name))}
               for n in col_names if n in field_map]

    page = Paginator(qs, 12).get_page(request.GET.get('page'))
    # Data pelajar: kolom "kelas" = nama kelompok kelas untuk murid classroom
    # (kolom DB `kelas` hanya menyimpan paket privat: starter/reguler).
    nama_kelompok = {}
    if model._meta.model_name == 'reportcardappstudent':
        CG = _models().get('reportcardappclassgroup')
        if CG is not None:
            nama_kelompok = dict(CG.objects.values_list('id', 'name'))
    rows = []
    for obj in page:
        cells = []
        for c in columns:
            f = c['field']
            val = (classroom_label(obj) if f.name == 'student' else None) or (getattr(obj, f.name) if f.is_relation else getattr(obj, f.attname))
            if nama_kelompok is not None and model._meta.model_name == 'reportcardappstudent' and f.name == 'kelas':
                if obj.program == 'classroom':
                    val = nama_kelompok.get(obj.class_group_id) or 'Belum masuk kelompok'
                elif val:
                    val = f'Privat · paket {val}'
            lbl = _labels(model._meta.model_name, f.name)
            if lbl and val in lbl:
                cells.append({'text': lbl[val], 'badge': BADGES.get(lbl[val].lower())})
            else:
                cells.append(_display(val, f.name))
        rows.append((obj, cells))

    keep = '&'.join(f'{k}={v}' for k, v in request.GET.items() if k != 'page')
    return render(request, 'panel/model_list.html', _ctx(
        model=model, slug=slug, columns=columns, page=page, rows=rows, q=q,
        filters=filter_defs, keep=keep, icon=cfg.get('icon', ''),
        title=str(model._meta.verbose_name_plural), total=page.paginator.count))


@login_required
def model_detail(request, slug, pk):
    model = _get_model(slug)
    slug = _short(model._meta.model_name)
    cfg = _cfg(model._meta.model_name)
    obj = get_object_or_404(visible_queryset(model.objects.all()), pk=pk)
    json_fields = set(cfg.get('json_fields', []))
    hide = set(cfg.get('hide_fields', [])) | {'cover_emoji'}

    details = []
    for f in model._meta.fields:
        if f.name in hide:
            continue
        shared_label = classroom_label(obj) if f.name == 'student' else None
        val = shared_label or (getattr(obj, f.name) if f.is_relation else getattr(obj, f.attname))
        item = {'label': cfg.get('labels', {}).get(f.name, str(f.verbose_name).title()),
                'json': None, 'link': None, 'finance_student_id': None, **_display(val)}
        vlbl = _labels(model._meta.model_name, f.name)
        if vlbl and val in vlbl:
            item['text'] = vlbl[val]
            item['badge'] = BADGES.get(vlbl[val].lower())
        if f.is_relation and val is not None and not shared_label:
            if model._meta.model_name in FINANCIAL_MODELS and val._meta.model_name == 'reportcardappstudent':
                item['finance_student_id'] = val.pk
            else:
                item['link'] = (_short(val._meta.model_name), val.pk)
        raw = getattr(obj, f.attname, None)
        if f.name in cfg.get('article_fields', []) and raw:
            try:
                blocks = json.loads(raw)
                if isinstance(blocks, list) and all(isinstance(b, dict) and 'type' in b for b in blocks):
                    item['article'] = blocks
            except Exception:
                pass
        if 'article' not in item and (f.name in json_fields or _is_jsonish(raw)) and raw:
            item['json'] = _pretty_json(raw)
        item.setdefault('article', None)
        details.append(item)

    # Data terkait: reverse FK otomatis + relasi manual (tanpa constraint).
    # Ambil 9 baris sekali jalan → tahu "ada isi" + "lebih dari 8" tanpa query count() terpisah
    # (mengurangi round-trip ke DB remote yang lambat).
    def _child(rm, filt, title, filter_qs):
        try:
            items = list(visible_queryset(rm.objects.all()).filter(**filt).order_by('-pk')[:9])
        except Exception:
            return None
        if not items:
            return None
        more = len(items) > 8
        return {'title': title, 'slug': _short(rm._meta.model_name),
                'count': '8+' if more else len(items), 'sort': len(items),
                'items': items[:8], 'filter': filter_qs}

    children = []
    for rel in model._meta.related_objects:
        rm = rel.related_model
        if rm._meta.app_label != 'panel' or rm._meta.model_name in HIDDEN_MODELS:
            continue
        entry = _child(rm, {rel.field.name: obj}, str(rm._meta.verbose_name_plural),
                       f'f_{rel.field.name}={obj.pk}')
        if entry:
            children.append(entry)
    for child_slug, col, label in cfg.get('manual_children', []):
        rm = _models().get(child_slug)
        if rm:
            entry = _child(rm, {col: obj.pk}, label, f'f_{col}={obj.pk}')
            if entry:
                children.append(entry)
    children.sort(key=lambda c: -c['sort'])

    return render(request, 'panel/model_detail.html', _ctx(
        model=model, slug=slug, obj=obj, details=details, children=children,
        icon=cfg.get('icon', ''),
        title=f'{model._meta.verbose_name} · {obj}', **_student_free_context(obj)))


def _student_free_context(obj):
    if obj is None or obj._meta.model_name != 'reportcardappstudent':return {}
    from .package_billing import live_accounts
    account=live_accounts().filter(student_id=obj.pk).first()
    return {'can_configure_free':account is not None,'student_billing_account':account}


def _save_panel_form(form, request):
    """Keep a session and its ordered library links together in one transaction."""
    from django.db import transaction
    if form.instance._meta.model_name == 'reportcardapppayment':
        from .models import ReportCardAppStudent
        from .free_months import validate_payment_form
        with transaction.atomic():
            ReportCardAppStudent.objects.select_for_update().get(pk=form.cleaned_data['student'].pk)
            validate_payment_form(form, form.cleaned_data)
            if form.errors:
                return None
            return form.save()
    if form.instance._meta.model_name != 'reportcardapplessonsession':
        return form.save()
    with transaction.atomic():
        obj = form.save()
        _sync_session_library(obj.id, request.POST.getlist('library_items'))
    return obj


def _session_board_redirect(session):
    from urllib.parse import urlencode
    from django.urls import reverse
    query = {'program': 'classroom' if session.class_group_id else 'privat',
             'month': session.tanggal.strftime('%Y-%m')}
    query['cg' if session.class_group_id else 'student'] = session.class_group_id or session.student_id
    return redirect(reverse('panel:board') + '?' + urlencode(query))


@login_required
def model_add(request, slug):
    if slug in ('billingpackage','billingusage','billingoverride','billingaccount','billinggrant'):return redirect('panel:package_board')
    if slug in ('payments','reportcardapppayment','partnerbill','partner-bills'):return redirect('panel:package_board')
    model = _get_model(slug)
    slug = _short(model._meta.model_name)
    Form = _form_for(model, model._meta.model_name)
    initial = {k[2:]: v for k, v in request.GET.items() if k.startswith('i_')}
    form = Form(request.POST or None, request.FILES or None, initial=initial or None)
    if request.method == 'POST' and form.is_valid():
        obj = _save_panel_form(form, request)
        if obj is not None:
            messages.success(request, f'{model._meta.verbose_name} "{obj}" created.')
            if model._meta.model_name == 'reportcardapplessonsession':
                return _session_board_redirect(obj)
            if (model._meta.model_name != 'reportcardapplessonsession'
                    and _cfg(model._meta.model_name).get('article_fields')):
                messages.info(request, 'Now write the article content here.')
                return redirect('panel:write', slug=slug, pk=obj.pk)
            return redirect('panel:detail', slug=slug, pk=obj.pk)
    is_session = model._meta.model_name == 'reportcardapplessonsession'
    return render(request, 'panel/model_form.html', _ctx(
        form=form, model=model, slug=slug, obj=None,
        is_session=is_session, library_items=_published_library_items() if is_session else [],
        selected_library_ids=[], legacy_material='',
        suggestions=_suggestions(model, form),
        title=f'Add {model._meta.verbose_name}'))


@login_required
def model_edit(request, slug, pk):
    if slug in ('billingpackage','billingusage','billingoverride','billingaccount','billinggrant'):return redirect('panel:package_board')
    model = _get_model(slug)
    slug = _short(model._meta.model_name)
    obj = get_object_or_404(visible_queryset(model.objects.all()), pk=pk)
    Form = _form_for(model, model._meta.model_name)
    form = Form(request.POST or None, request.FILES or None, instance=obj)
    if request.method == 'POST' and form.is_valid():
        saved = _save_panel_form(form, request)
        if saved is not None:
            messages.success(request, f'{model._meta.verbose_name} "{obj}" saved.')
            if model._meta.model_name == 'reportcardapplessonsession':
                return _session_board_redirect(obj)
            return redirect('panel:detail', slug=slug, pk=obj.pk)
    cfg = _cfg(model._meta.model_name)
    write_url = None
    if model._meta.model_name != 'reportcardapplessonsession' and cfg.get('article_fields'):
        from django.urls import reverse
        write_url = reverse('panel:write', kwargs={'slug': slug, 'pk': obj.pk})
    is_session = model._meta.model_name == 'reportcardapplessonsession'
    return render(request, 'panel/model_form.html', _ctx(
        form=form, model=model, slug=slug, obj=obj, write_url=write_url,
        is_session=is_session, library_items=_published_library_items() if is_session else [],
        selected_library_ids=_session_library_ids(obj.id) if is_session else [],
        legacy_material=(obj.materi or '').strip() if is_session else '',
        suggestions=_suggestions(model, form),
        title=f'Edit {model._meta.verbose_name} #{pk}', **_student_free_context(obj)))


@login_required
def model_delete(request, slug, pk):
    if slug in ('billingpackage','billingusage','billingoverride','billingaccount','billinggrant'):return redirect('panel:package_board')
    model = _get_model(slug)
    slug = _short(model._meta.model_name)
    obj = get_object_or_404(visible_queryset(model.objects.all()), pk=pk)
    if request.method == 'POST':
        label = str(obj)
        obj.delete()
        messages.success(request, f'{model._meta.verbose_name} "{label}" deleted.')
        return redirect('panel:list', slug=slug)
    return render(request, 'panel/model_confirm_delete.html', _ctx(
        model=model, slug=slug, obj=obj,
        title=f'Delete {model._meta.verbose_name} #{pk}'))


@login_required
def toggle_done(request, slug, pk):
    """Centang 'Selesai' sekali klik dengan pilih Kunjungan/Online, atau uncheck (kosongkan).
    Dipakai kartu board & form. POST mode=kunjungan|online → completed; mode kosong → uncheck."""
    if request.method != 'POST':
        return JsonResponse({'error': 'POST only'}, status=405)
    model = _get_model(slug)
    obj = get_object_or_404(visible_queryset(model.objects.all()), pk=pk)
    if not (hasattr(obj, 'status') and hasattr(obj, 'mode')):
        return JsonResponse({'error': 'unsupported'}, status=400)
    mode = (request.POST.get('mode') or '').strip()
    if mode in ('kunjungan', 'online'):
        obj.status, obj.mode = 'completed', mode
    else:  # uncheck → kembali "belum mulai"
        obj.status, obj.mode = '', ''
    if hasattr(obj, 'updated_at'):
        obj.updated_at = timezone.now()
    obj.save(update_fields=['status', 'mode', 'updated_at'] if hasattr(obj, 'updated_at')
             else ['status', 'mode'])
    done = obj.status == 'completed'
    return JsonResponse({
        'done': done, 'status': obj.status, 'mode': obj.mode,
        'mode_label': {'kunjungan': 'Kunjungan', 'online': 'Online'}.get(obj.mode, ''),
    })


MEETING_DAYS = [1, 4, 8, 11, 15, 18, 22, 25]  # saran tanggal 8 pertemuan/bulan


def _board_suggestion_dates(year, month, expected, schedule=''):
    """Suggested dates only; never create or change session records."""
    import calendar
    import re
    from datetime import date
    days = calendar.monthrange(year, month)[1]
    weekday_names = {'senin': 0, 'selasa': 1, 'rabu': 2, 'kamis': 3,
                     'jumat': 4, 'sabtu': 5, 'minggu': 6}
    names = re.findall(r'\b(senin|selasa|rabu|kamis|jumat|sabtu|minggu)\b',
                       schedule.lower())
    weekdays = {weekday_names[name] for name in names}
    if weekdays:
        candidates = [date(year, month, day) for day in range(1, days + 1)
                      if date(year, month, day).weekday() in weekdays]
    else:
        suggested = [day for day in MEETING_DAYS if day <= days]
        suggested += [day for day in range(1, days + 1) if day not in suggested]
        candidates = [date(year, month, day) for day in suggested]
    return [value.isoformat() for value in candidates[:expected]]


@login_required
def publication_board(request):
    from datetime import date
    from django.urls import reverse
    from urllib.parse import urlencode

    ms = _models()
    Student, Session = ms['reportcardappstudent'], ms['reportcardapplessonsession']
    CG = ms.get('reportcardappclassgroup')
    program = request.GET.get('program', '')
    if program not in ('privat', 'classroom'):
        program = ''
    students = list(active_students().filter(program='privat').order_by('nama_lengkap')) if program == 'privat' else []
    classgroups = list(CG.objects.filter(is_active=1).order_by('name')) if program == 'classroom' and CG else []
    sid, gid = request.GET.get('student', ''), request.GET.get('cg', '')
    student = next((st for st in students if str(st.pk) == sid), None)
    group = next((g for g in classgroups if str(g.pk) == gid), None)
    classroom = program == 'classroom'
    ready = bool(group if classroom else student) if program else False
    month = request.GET.get('month') or timezone.now().date().strftime('%Y-%m')
    try:
        year, mon = (int(x) for x in month.split('-'))
        date(year, mon, 1)
        month = f'{year:04d}-{mon:02d}'
    except (TypeError, ValueError):
        today = timezone.now().date()
        year, mon = today.year, today.month
        month = f'{year:04d}-{mon:02d}'

    expected = max(1, int(group.meetings_per_month or 8)) if group else 8
    items, member_count = [], 0
    if ready:
        # Classroom never queries individual member sessions. One shared record serves the whole class.
        ownership = {'class_group_id': group.pk} if classroom else {'student_id': student.pk, 'class_group_id__isnull': True}
        items = list(Session.objects.filter(**ownership, tanggal__year=year, tanggal__month=mon).order_by('tanggal', 'id'))
        if classroom:
            member_count = active_students().filter(program='classroom', class_group_id=group.pk).count()

    sources = {}
    SL, Library = ms.get('reportcardappsessionlibrary'), ms.get('reportcardapplibraryitem')
    if items and SL and Library:
        links = list(SL.objects.filter(session_id__in=[obj.pk for obj in items]).order_by('session_id', 'sort_order', 'id'))
        library = {obj.pk: obj for obj in Library.objects.filter(pk__in={link.library_item_id for link in links}).defer('body', 'body_en')}
        for link in links:
            material = library.get(link.library_item_id)
            if material:
                sources.setdefault(link.session_id, []).append(material)

    schedule = (group.meeting_schedule or '') if group else ''
    suggestions = _board_suggestion_dates(year, mon, expected, schedule) if ready else []
    slots = []
    for i in range(max(expected, len(items)) if ready else 0):
        obj = items[i] if i < len(items) else None
        suggest = suggestions[i] if i < len(suggestions) else ''
        initial = {'i_session_program': program}
        initial['i_class_group_id' if classroom else 'i_student'] = group.pk if classroom else student.pk
        if suggest:
            initial['i_tanggal'] = suggest
        slots.append({'n': i + 1, 'obj': obj, 'suggest': suggest,
                      'materials': sources.get(obj.pk, []) if obj else [],
                      'shared': classroom,
                      'add_url': reverse('panel:add', args=['publications']) + '?' + urlencode(initial)})

    return render(request, 'panel/board.html', _paginated_ctx(request, {'slots': 'page'},
        program=program, students=students, classgroups=classgroups, student=student,
        month=month, slots=slots, group=group, ready=ready, member_count=member_count,
        classroom=classroom, expected=expected, filled=len(items),
        completed=sum(obj.status == 'completed' for obj in items), title='Sesi Belajar'))


@login_required
def paket_board(request):
    """Board Paket Tugas per bulan: pilih anak + bulan → daftar paket + buat paket baru."""
    ms = _models()
    Student = ms['reportcardappstudent']
    Asg = ms['reportcardappindividualassignment']
    students = list(active_students().order_by('nama_lengkap'))
    sid = request.GET.get('student') or (students[0].pk if students else None)
    month = request.GET.get('month') or timezone.now().strftime('%Y-%m')
    try:
        year, mon = (int(x) for x in month.split('-'))
    except ValueError:
        year, mon = timezone.now().year, timezone.now().month
        month = f'{year}-{mon:02d}'

    selected = next((st for st in students if str(st.pk) == str(sid)), None)
    sid = selected.pk if selected else None
    items = list(visible_queryset(Asg.objects.all()).filter(student_id=sid, assignment_type='paket',
                                    published_at__year=year, published_at__month=mon)
                 .order_by('published_at', 'id'))
    pakets = []
    for a in items:
        try:
            pages = json.loads(a.brief or '[]')
            n = len([p for p in pages if isinstance(p, dict)]) if isinstance(pages, list) else 0
            kinds = {}
            for p in (pages if isinstance(pages, list) else []):
                t = p.get('type') if isinstance(p, dict) else None
                if t:
                    kinds[t] = kinds.get(t, 0) + 1
        except Exception:
            n, kinds = 0, {}
        pakets.append({'obj': a, 'count': n, 'kinds': kinds})

    student = next((st for st in students if str(st.pk) == str(sid)), None)
    return render(request, 'panel/paket_board.html', _paginated_ctx(request, {'pakets': 'page'}, 
        students=students, student=student, month=month, pakets=pakets,
        suggest_date=f'{year}-{mon:02d}-01T09:00', title='Paket Board'))


@login_required
def access_board(request):
    """Akses LMS: on/off status akun tiap siswa (users.is_active).
    is_active=0 → siswa kena popup 'Akun Tidak Aktif' & fitur LMS 100% terhalang.

    Pemilihan bertingkat (dropdown):
      • Privat    → Program ▸ Murid
      • Classroom → Program ▸ Kelompok/Kelas ▸ Murid
    """
    M = _models()
    Users = M['users']
    Student = M['reportcardappstudent']
    Cg = M['reportcardappclassgroup']

    students = list(active_users().filter(role='student').order_by('name'))

    # Peta murid classroom → kelompok: users.backend_student_id → student.class_group_id
    st_cg = dict(
        active_students().exclude(class_group_id=None)
        .values_list('id', 'class_group_id')
    )
    cg_name = dict(Cg.objects.values_list('id', 'name'))

    cards = []
    for u in students:
        program = (u.program or 'privat').lower()
        cg_id = st_cg.get(u.backend_student_id) if program == 'classroom' else None
        cards.append({
            'obj': u,
            'active': int(u.is_active or 0) == 1,
            'program': program,
            'cg_id': cg_id or 0,
            'cg_name': cg_name.get(cg_id, ''),
            'student_pk': u.backend_student_id,  # → panel:detail 'students' (profil data)
        })

    # Daftar kelompok yang benar-benar punya anggota classroom (untuk dropdown)
    used_cg_ids = {c['cg_id'] for c in cards if c['program'] == 'classroom' and c['cg_id']}
    classgroups = [{'id': cid, 'name': cg_name.get(cid, f'Kelompok #{cid}')}
                   for cid in sorted(used_cg_ids, key=lambda i: cg_name.get(i, ''))]

    active_n = sum(1 for c in cards if c['active'])
    total = len(cards)
    program = request.GET.get('program','')
    cg = request.GET.get('cg','')
    cards = [c for c in cards if c['program']==program and (program=='privat' or (cg and str(c['cg_id'])==cg))]

    return render(request, 'panel/access_board.html', _paginated_ctx(request, {'cards': 'page'}, 
        cards=cards, classgroups=classgroups,
        active_n=active_n, total=total, selected_program=program, selected_cg=cg, title='Akses LMS'))


@login_required
def access_toggle(request, pk):
    """Nyalakan/matikan akses LMS satu siswa (flip users.is_active). AJAX POST."""
    if request.method != 'POST':
        return JsonResponse({'error': 'POST only'}, status=405)
    Users = _models()['users']
    obj = get_object_or_404(Users, pk=pk)
    if obj.role != 'student':
        return JsonResponse({'error': 'hanya akun siswa yang bisa diatur'}, status=400)
    obj.is_active = 0 if int(obj.is_active or 0) == 1 else 1
    fields = ['is_active']
    if hasattr(obj, 'updated_at'):
        obj.updated_at = timezone.now()
        fields.append('updated_at')
    obj.save(update_fields=fields)
    active = int(obj.is_active or 0) == 1
    return JsonResponse({'active': active, 'id': obj.pk,
                         'name': obj.nickname or obj.name})


import re as _re


# Kata untuk sandi sementara: dipilih yang pendek, mudah didikte lewat WhatsApp,
# dan tidak ambigu saat diucapkan.
_PASS_WORDS = (
    'quartz', 'maple', 'ember', 'delta', 'harbor', 'lumen', 'onyx', 'pine',
    'ridge', 'solar', 'tidal', 'vega', 'willow', 'zephyr', 'cobalt', 'fern',
    'amber', 'basil', 'coral', 'dune', 'elm', 'flint', 'grove', 'haven',
)
_PASS_ALNUM = 'abcdefghijkmnpqrstuvwxyz23456789'   # tanpa l/o/0/1 biar tak salah baca


def _generate_login_password():
    """Sandi sementara acak, bentuk xxxx-kata-nnn (mis. k7mq-quartz-938).

    Sekitar 35 bit entropi: cukup kuat digabung throttle login Laravel, tapi
    masih bisa didikte lewat telepon/WhatsApp. Dibuat dengan secrets (CSPRNG),
    BUKAN random biasa.
    """
    depan = ''.join(secrets.choice(_PASS_ALNUM) for _ in range(4))
    return '%s-%s-%d' % (depan, secrets.choice(_PASS_WORDS), secrets.randbelow(900) + 100)


def _lms_email_for(student):
    """Tebak email login sama persis seperti BackendProgressSync di sisi Laravel,
    supaya baris users yang dibuat panel tidak bentrok dengan hasil sync."""
    surel = (getattr(student, 'email', '') or '').strip()
    if surel:
        return surel
    dasar = (student.panggilan or '').strip() or str(student.nama_lengkap or '').split(' ')[0]
    return '%s@example.com' % _re.sub(r'[^a-z0-9]+', '', dasar.lower())


def _set_login_password(student, new_pass, now):
    """Simpan sandi sebagai hash bcrypt di users.password. Baris users dibuat
    kalau belum ada, supaya murid bisa langsung login tanpa menunggu sync.

    Mengembalikan (user, dibuat_baru). TIDAK pernah menyimpan sandi polos.
    """
    Users = _models()['users']
    u = Users.objects.filter(backend_student_id=student.id).first()
    hashed = _laravel_bcrypt(new_pass).decode('ascii')

    if u:
        u.password = hashed
        fields = ['password']
        if hasattr(u, 'updated_at'):
            u.updated_at = now
            fields.append('updated_at')
        u.save(update_fields=fields)
        return u, False

    # Kolom role/timezone/meet_unlocked/is_active punya DEFAULT di MySQL, tapi
    # Django tetap mengirim nilainya saat INSERT — jadi diisi eksplisit di sini
    # supaya tidak tertimpa string kosong.
    u = Users.objects.create(
        backend_student_id=student.id,
        name=student.nama_lengkap,
        nickname=(student.panggilan or None),
        email=_lms_email_for(student),
        role='student',
        timezone='Asia/Singapore',
        meet_unlocked=0,
        is_active=1,
        password=hashed,
        phone=(student.telp or None),
        guardian_name=(student.orang_tua or None),
        english_level=(student.cefr_level or None),
        package=(student.kelas or None),
        program=(student.program or 'privat'),
        age=student.usia,
        gender=(normalize_gender(student.jenis_kelamin) or None),
        domicile=(student.domisili or None),
        created_at=now,
        updated_at=now,
    )
    from .profile_sync import sync_students
    sync_students([student])
    u.refresh_from_db()
    return u, True


def _laravel_bcrypt(plain):
    """Hash bcrypt kompatibel Laravel (prefix $2y$, cost 12).
    Python bcrypt menulis $2b$; PHP password_verify menerima keduanya, tapi kita
    kanonkan ke $2y$ agar sama persis dengan Hash::make Laravel."""
    import bcrypt
    h = bcrypt.hashpw(plain.encode('utf-8'), bcrypt.gensalt(rounds=12))
    return b'$2y$' + h[4:] if h.startswith(b'$2b$') else h


@login_required
def student_reset_password(request, pk):
    """Reset password login LMS seorang murid (tombol di halaman profil data murid).

    Sandi HANYA disimpan sebagai hash bcrypt di users.password. Tidak ada lagi
    salinan polos di mana pun — karena itu sandi ditampilkan SEKALI di sini dan
    tidak bisa dilihat lagi setelah halaman ditinggalkan.
    Kosongkan input untuk membuat sandi acak; isi kalau mau menentukan sendiri.
    Aman: hanya UPDATE/INSERT satu baris users, tak ada operasi destruktif.
    """
    M = _models()
    Student = M['reportcardappstudent']
    student = get_object_or_404(active_students(), pk=pk)

    if request.method != 'POST':
        return redirect('panel:detail', slug='students', pk=pk)

    raw = (request.POST.get('new_password') or '').strip()
    new_pass = raw or _generate_login_password()
    if len(new_pass) < 8:
        messages.error(request, 'Password minimal 8 karakter. Kosongkan saja kalau mau dibuatkan otomatis.')
        return redirect('panel:detail', slug='students', pk=pk)

    now = timezone.now()
    u, dibuat = _set_login_password(student, new_pass, now)

    messages.success(
        request,
        f'Password {student.panggilan or student.nama_lengkap} direset'
        + (' (baris login baru dibuat).' if dibuat else '.')
        + f' Email: {u.email} — Password: {new_pass}')
    messages.warning(
        request,
        'Password di atas hanya ditampilkan SEKALI. Salin sekarang dan kirim '
        'lewat WhatsApp. Panel tidak menyimpan salinannya — kalau hilang, reset lagi.')

    return redirect('panel:detail', slug='students', pk=pk)


# ===== Kotak Koreksi (grading tugas manual) =====
# Antrian penilaian: submission SUDAH dikumpulkan (submitted_at terisi) tapi
# BELUM dinilai (score NULL), khusus jenis manual (essay/editorial/audio).
# Quiz/flashcard/paket auto-nilai → tak masuk antrian.
GRADE_MANUAL_TYPES = ['essay', 'editorial', 'audio']
# Basis URL LMS. Dulu tersebar sebagai literal di beberapa konstanta; saat domain
# pindah ke grovehill.co.id (Agustus 2026) tiap literal harus dicari satu per satu.
# Sekarang cukup satu baris ini — bisa dioverride lewat env tanpa sunting kode.
LMS_BASE_URL = os.environ.get('GH_LMS_BASE_URL', 'https://grovehill.co.id').rstrip('/')
LMS_STORAGE_URL = LMS_BASE_URL + '/storage/'
# Endpoint upload gambar paket di LMS (proteksi token; dipanggil server-ke-server).
PAKET_UPLOAD_ENDPOINT = LMS_BASE_URL + '/portal/paket/upload-image'
PAKET_IMAGE_TYPES = ('quiz', 'essay')  # hanya tipe ini yang boleh punya 1 gambar


def _post_multipart(url, files, fields=None, headers=None, timeout=30):
    """POST multipart/form-data pakai stdlib. files=[(name,filename,ctype,bytes)],
    fields=dict field teks biasa (mis. {'folder':'materi'})."""
    boundary = '----ghpaket' + secrets.token_hex(8)
    body = bytearray()
    for name, val in (fields or {}).items():
        body += (f'--{boundary}\r\nContent-Disposition: form-data; name="{name}"'
                 f'\r\n\r\n{val}\r\n').encode()
    for name, filename, ctype, data in files:
        body += (f'--{boundary}\r\nContent-Disposition: form-data; name="{name}"; '
                 f'filename="{filename}"\r\nContent-Type: {ctype}\r\n\r\n').encode()
        body += data + b'\r\n'
    body += f'--{boundary}--\r\n'.encode()
    req = urllib.request.Request(url, data=bytes(body), method='POST')
    req.add_header('Content-Type', f'multipart/form-data; boundary={boundary}')
    for k, v in (headers or {}).items():
        req.add_header(k, v)
    with urllib.request.urlopen(req, timeout=timeout) as resp:
        return resp.getcode(), resp.read().decode('utf-8', 'replace')


@login_required
def grading_inbox(request):
    M = _models()
    Sub = M['submissions']
    IA = M['reportcardappindividualassignment']
    Cg = M['reportcardappclassgroup']

    manual_ids = list(visible_queryset(IA.objects.all()).filter(assignment_type__in=GRADE_MANUAL_TYPES)
                      .values_list('id', flat=True))
    subs = list(visible_queryset(Sub.objects.all()).filter(
        submitted_at__isnull=False, score__isnull=True,
        assignment_id__in=manual_ids).select_related('user').order_by('submitted_at'))

    ia_map = {ia.id: ia for ia in visible_queryset(IA.objects.all()).filter(
        id__in={s.assignment_id for s in subs})}

    f_student = request.GET.get('student') or ''
    f_cg = request.GET.get('cg') or ''

    # opsi filter (dari SELURUH antrian, sebelum difilter)
    student_opts, cg_ids = {}, set()
    for s in subs:
        ia = ia_map.get(s.assignment_id)
        if not ia:
            continue
        student_opts[s.user_id] = s.user.nickname or s.user.name
        if ia.class_group_id:
            cg_ids.add(ia.class_group_id)
    cg_names = dict(Cg.objects.filter(id__in=cg_ids).values_list('id', 'name'))

    items = []
    for s in subs:
        ia = ia_map.get(s.assignment_id)
        if not ia:
            continue
        if f_student and str(s.user_id) != f_student:
            continue
        if f_cg and str(ia.class_group_id or '') != f_cg:
            continue
        audio_url = None
        if ia.assignment_type == 'audio' and s.file_path:
            audio_url = s.file_path if s.file_path.startswith('http') \
                else LMS_STORAGE_URL + s.file_path.lstrip('/')
        items.append({
            'id': s.id, 'student': s.user.nickname or s.user.name,
            'title': ia.title, 'type': ia.assignment_type, 'points': ia.points,
            'response': s.response, 'audio_url': audio_url, 'file_path': s.file_path,
            'submitted_at': s.submitted_at,
            'cg_name': cg_names.get(ia.class_group_id, ''),
        })

    students = [{'id': k, 'name': v} for k, v in sorted(student_opts.items(), key=lambda kv: kv[1])]
    classgroups = [{'id': i, 'name': cg_names.get(i, f'#{i}')}
                   for i in sorted(cg_ids, key=lambda i: cg_names.get(i, ''))]
    qs = request.GET.urlencode()
    return render(request, 'panel/grading_inbox.html', _paginated_ctx(request, {'items': 'page'}, 
        items=items, total=len(subs), shown=len(items),
        students=students, classgroups=classgroups,
        f_student=f_student, f_cg=f_cg, qs=qs, title='Kotak Koreksi'))


@login_required
def grading_save(request, pk):
    """Simpan nilai + feedback satu submission. Setelah score terisi, ia keluar antrian."""
    nexturl = request.POST.get('next') or ''
    if request.method != 'POST':
        return redirect('panel:grading_inbox')
    Sub = _models()['submissions']
    sub = get_object_or_404(visible_queryset(Sub.objects.all()), pk=pk)
    if sub.submitted_at is None:
        messages.error(request, 'Tugas ini belum dikumpulkan, tak bisa dinilai.')
        return redirect(nexturl or 'panel:grading_inbox')
    raw = (request.POST.get('score') or '').strip()
    try:
        score = max(0, int(raw))
    except (TypeError, ValueError):
        messages.error(request, 'Nilai harus berupa angka.')
        return redirect(nexturl or 'panel:grading_inbox')
    sub.score = score
    sub.feedback = (request.POST.get('feedback') or '').strip()
    fields = ['score', 'feedback']
    if hasattr(sub, 'updated_at'):
        sub.updated_at = timezone.now()
        fields.append('updated_at')
    sub.save(update_fields=fields)
    messages.success(request, f'Dinilai: {score} poin. Murid akan dapat notifikasi.')
    return redirect(nexturl or 'panel:grading_inbox')


# ===== Pendaftaran (persetujuan / ACC calon murid) =====
# Form konsultasi publik LMS (/konsultasi-gratis) menulis ke tabel `inquiries`.
# Board ini menampilkannya, memberi alur status, dan tombol ACC yang membuat
# data inti `report_card_app_student`. Sync Laravel (BackendProgressSync) lalu
# otomatis membuat baris login `users` dari student itu (sandi acak dibuat panel).

REG_STATUS_FLOW = ['new', 'contacted', 'enrolled', 'closed']
REG_STATUS_LABEL = {
    'new': 'Baru masuk', 'contacted': 'Sudah dihubungi',
    'enrolled': 'Jadi murid', 'closed': 'Ditutup',
}
# Program les (slug stabil dari form konsultasi). Defensif: kolom `inquiries.program`
# mungkin belum ada → _program_of() balik None dan badge tak muncul.
REG_PROGRAM_LABEL = {'privat': 'Privat', 'classroom': 'Classroom'}


def _program_of(obj):
    """Label program les dari sebuah inquiry, atau None kalau kolom belum ada/kosong."""
    slug = (getattr(obj, 'program', None) or '').strip().lower()
    return REG_PROGRAM_LABEL.get(slug)


def _wa_link(number):
    """URL wa.me dari nomor WA (0812…→62812…). None kalau kosong."""
    raw = ''.join(ch for ch in (number or '') if ch.isdigit())
    if not raw:
        return None
    if raw.startswith('0'):
        raw = '62' + raw[1:]
    return 'https://wa.me/' + raw


def _alamat_of(obj):
    """Alamat lengkap tersusun dari inquiry (alamat, Kel., Kec., Kota), buang yg kosong."""
    a = (getattr(obj, 'alamat', None) or '').strip()
    kel = (getattr(obj, 'kelurahan', None) or '').strip()
    kec = (getattr(obj, 'kecamatan', None) or '').strip()
    kota = (getattr(obj, 'kota', None) or '').strip()
    prov = (getattr(obj, 'provinsi', None) or '').strip()
    parts = []
    if a:
        parts.append(a)
    if kel:
        parts.append('Kel. ' + kel)
    if kec:
        parts.append('Kec. ' + kec)
    if kota:
        parts.append(kota)
    if prov:
        parts.append(prov)
    return ', '.join(parts) or None


def _gen_student_id(Student):
    """student_id unik berformat GH + 7 heksadesimal kapital (mengikuti data lama)."""
    for _ in range(50):
        sid = 'GH' + secrets.token_hex(4).upper()[:7]
        if not Student.objects.filter(student_id=sid).exists():
            return sid
    return 'GH' + secrets.token_hex(6).upper()[:9]


@login_required
def registration_board(request):
    """Daftar pendaftar (inquiries) + alur persetujuan. Urut: status belum-selesai dulu."""
    if not request.user.is_staff:
        from django.http import HttpResponseForbidden
        return HttpResponseForbidden('Hanya admin yang dapat mengelola pendaftar.')

    Inquiry = _models()['inquiries']
    order = {s: i for i, s in enumerate(REG_STATUS_FLOW)}
    rows = list(visible_queryset(Inquiry.objects.all()))
    rows.sort(key=lambda o: (order.get(o.status, 9), -(o.id or 0)))
    cards = [{
        'obj': o,
        'status': o.status,
        'status_label': REG_STATUS_LABEL.get(o.status, o.status),
        'enrolled': o.status == 'enrolled',
        'program': _program_of(o),
        'program_slug': (getattr(o, 'program', None) or '').strip().lower() or None,
        'wa': getattr(o, 'wa_number', None) or None,
        'wa_link': _wa_link(getattr(o, 'wa_number', None)),
        'alamat': _alamat_of(o),
    } for o in rows]
    summary = [{'key': s, 'label': REG_STATUS_LABEL[s],
                'count': sum(1 for o in rows if o.status == s)}
               for s in REG_STATUS_FLOW]
    flow_items = [{'key': s, 'label': REG_STATUS_LABEL[s]} for s in REG_STATUS_FLOW]
    return render(request, 'panel/registration_board.html', _paginated_ctx(request, {'cards': 'page'}, 
        cards=cards, summary=summary, flow_items=flow_items,
        total=len(rows), title='Pendaftaran'))


@login_required
def registration_status(request, pk):
    """Ubah status pendaftaran (new/contacted/enrolled/closed). AJAX POST.
    Catatan: 'enrolled' sebaiknya lewat tombol ACC agar data murid ikut dibuat;
    di sini tetap diizinkan sebagai penanda manual."""
    if request.method != 'POST':
        return JsonResponse({'error': 'POST only'}, status=405)
    if not request.user.is_staff:
        from django.http import HttpResponseForbidden
        return HttpResponseForbidden('Hanya admin yang dapat mengelola pendaftar.')

    Inquiry = _models()['inquiries']
    obj = get_object_or_404(visible_queryset(Inquiry.objects.all()), pk=pk)
    try:
        new_status = json.loads(request.body or '{}').get('status')
    except Exception:
        new_status = request.POST.get('status')
    if new_status not in REG_STATUS_FLOW:
        return JsonResponse({'error': 'status tidak valid'}, status=400)
    obj.status = new_status
    fields = ['status']
    if hasattr(obj, 'updated_at'):
        obj.updated_at = timezone.now()
        fields.append('updated_at')
    obj.save(update_fields=fields)
    return JsonResponse({'status': obj.status,
                         'label': REG_STATUS_LABEL.get(obj.status, obj.status),
                         'id': obj.pk})


@login_required
def registration_acc(request, pk):
    """ACC pendaftar → buat murid inti (report_card_app_student).
    GET: form 'Jadikan Murid' prefilled dari inquiry.
    POST: INSERT student + set inquiry.status='enrolled'."""
    if not request.user.is_staff:
        from django.http import HttpResponseForbidden
        return HttpResponseForbidden('Hanya admin yang dapat mengelola pendaftar.')

    Inquiry = _models()['inquiries']
    Student = _models()['reportcardappstudent']
    Instructor = _models().get('reportcardappinstructor')
    inq = get_object_or_404(visible_queryset(Inquiry.objects.all()), pk=pk)

    instructors = list(Instructor.objects.all().order_by('id')) if Instructor else []
    cefr = FIELD_CHOICES.get('reportcardappstudent', {}).get('cefr_level') or GLOBAL_CHOICES.get('cefr_level', [])
    cefr = cefr or ['A1', 'A2', 'B1', 'B2', 'C1', 'C2']

    def first_word(s):
        return (s or '').strip().split(' ')[0] if (s or '').strip() else ''

    def guess_cefr(raw):
        raw = (raw or '').strip().upper()
        for c in cefr:
            if raw == c or raw.startswith(c):
                return c
        return 'A1'

    def parse_age(raw):
        digits = ''.join(ch for ch in (raw or '') if ch.isdigit())
        return int(digits[:2]) if digits else None

    if request.method == 'POST':
        data = request.POST
        nama = (data.get('nama_lengkap') or '').strip()
        panggilan = (data.get('panggilan') or '').strip()
        jk = normalize_gender(data.get('jenis_kelamin'))
        student_id = (data.get('student_id') or '').strip()
        level = (data.get('cefr_level') or '').strip().upper()
        program = (data.get('program') or 'privat').strip().lower()
        kelas = (data.get('kelas') or 'starter').strip()
        # Pengecualian: classroom TIDAK punya paket → kelas dikosongkan.
        if program == 'classroom':
            kelas = ''

        errors = []
        if not nama:
            errors.append('Nama lengkap wajib diisi.')
        if not panggilan:
            errors.append('Nama panggilan wajib diisi.')
        if jk not in GENDER_LABELS:
            errors.append('Pilih Laki-laki atau Perempuan.')
        if level not in cefr:
            errors.append('Level CEFR tidak valid.')
        if program not in ('privat', 'classroom'):
            errors.append('Program les tidak valid.')
        if program == 'privat' and kelas not in ('starter', 'reguler'):
            errors.append('Paket wajib dipilih untuk program Privat.')
        if not student_id:
            student_id = _gen_student_id(Student)
        elif Student.objects.filter(student_id=student_id).exists():
            errors.append(f'Student ID "{student_id}" sudah dipakai.')

        instructor_id = data.get('instructor_id') or None
        try:
            instructor_id = int(instructor_id) if instructor_id else None
        except (TypeError, ValueError):
            instructor_id = None

        if errors:
            for e in errors:
                messages.error(request, e)
        else:
            now = timezone.now()
            murid = Student.objects.create(
                nama_lengkap=nama,
                panggilan=panggilan,
                usia=parse_age(data.get('usia')),
                jenis_kelamin=jk,
                orang_tua=(data.get('orang_tua') or '').strip(),
                telp=(data.get('telp') or '').strip(),
                cefr_level=level,
                domisili=(data.get('domisili') or '').strip(),
                kelas=kelas,
                program=program,
                student_id=student_id,
                instructor_id=instructor_id,
                email=(data.get('email') or '').strip(),
                created_at=now,
                updated_at=now,
            )
            inq.status = 'enrolled'
            if hasattr(inq, 'updated_at'):
                inq.updated_at = now
            inq.save()

            # Sandi dibuat di sini, langsung jadi hash bcrypt di baris users.
            # Tidak pernah disimpan polos, jadi hanya bisa dilihat SEKALI.
            new_pass = _generate_login_password()
            u, _dibuat = _set_login_password(murid, new_pass, now)

            messages.success(
                request,
                f'{panggilan or nama} sekarang jadi murid (ID {student_id}). '
                f'Email: {u.email} — Password: {new_pass}')
            messages.warning(
                request,
                'Password di atas hanya ditampilkan SEKALI. Salin sekarang dan kirim '
                'lewat WhatsApp. Panel tidak menyimpan salinannya — kalau hilang, pakai '
                'tombol Reset password di halaman murid.')
            return redirect('panel:registration')

    # ----- data prefilled untuk form (GET atau POST gagal) -----
    src = request.POST if request.method == 'POST' else {}
    form = {
        'nama_lengkap': src.get('nama_lengkap', inq.student_name or ''),
        'panggilan': src.get('panggilan', first_word(inq.student_name)),
        'orang_tua': src.get('orang_tua', inq.parent_name or ''),
        'email': src.get('email', inq.email or ''),
        'telp': src.get('telp', getattr(inq, 'wa_number', None) or ''),
        'domisili': src.get('domisili', _alamat_of(inq) or ''),
        'usia': src.get('usia', inq.age_group or ''),
        'jenis_kelamin': normalize_gender(src.get('jenis_kelamin', getattr(inq, 'jenis_kelamin', None))),
        'cefr_level': src.get('cefr_level', guess_cefr(inq.current_level)),
        'program': src.get('program', (getattr(inq, 'program', None) or 'privat').strip().lower()),
        'kelas': src.get('kelas', 'starter'),
        'student_id': src.get('student_id', _gen_student_id(Student)),
        'instructor_id': src.get('instructor_id', str(instructors[0].id) if instructors else ''),
    }
    return render(request, 'panel/registration_acc.html', _ctx(
        inq=inq, form=form, cefr=cefr, instructors=instructors,
        program=_program_of(inq), wa=getattr(inq, 'wa_number', None) or None,
        wa_link=_wa_link(getattr(inq, 'wa_number', None)), alamat=_alamat_of(inq),
        jk=GENDER_LABELS.get(normalize_gender(getattr(inq, 'jenis_kelamin', None))),
        already=inq.status == 'enrolled', title='ACC Pendaftaran'))


@login_required
def article_read(request, slug, pk):
    """Mode baca artikel: konten scroll + daftar isi di samping."""
    model = _get_model(slug)
    name = model._meta.model_name
    slug = _short(name)
    cfg = _cfg(name)
    afields = cfg.get('article_fields')
    if not afields:
        raise Http404
    obj = get_object_or_404(visible_queryset(model.objects.all()), pk=pk)

    raw = getattr(obj, afields[0], '') or ''
    try:
        blocks = json.loads(raw)
        assert isinstance(blocks, list)
    except Exception:
        blocks = [{'type': 'paragraph', 'text': raw}] if raw.strip() else []

    toc = []
    for i, b in enumerate(blocks):
        b['anchor'] = f'sec-{i}'
        if b.get('type') in ('heading', 'subheading'):
            toc.append({'anchor': b['anchor'], 'text': b.get('text', ''),
                        'sub': b['type'] == 'subheading'})

    # Navigasi antar pertemuan dalam edisi bulan yang sama
    prev_obj = next_obj = None
    meeting_no = total = None
    if hasattr(obj, 'student_id') and getattr(obj, 'tanggal', None):
        siblings = list(model.objects.filter(
            student_id=obj.student_id, tanggal__year=obj.tanggal.year,
            tanggal__month=obj.tanggal.month).order_by('tanggal', 'id'))
        total = len(siblings)
        for i, sb in enumerate(siblings):
            if sb.pk == obj.pk:
                meeting_no = i + 1
                prev_obj = siblings[i - 1] if i > 0 else None
                next_obj = siblings[i + 1] if i < total - 1 else None
                break

    extras = [(lbl, getattr(obj, fn, None)) for fn, lbl in [
        ('aktivitas', 'Activities & exercises'), ('pr_diberikan', 'Homework'),
        ('rencana_berikutnya', 'Next edition preview'), ('catatan', 'Personal note')]
        if getattr(obj, fn, None)]

    return render(request, 'panel/article_read.html', _ctx(
        model=model, slug=slug, obj=obj, blocks=blocks, toc=toc,
        meeting_no=meeting_no, total=total, prev_obj=prev_obj, next_obj=next_obj,
        extras=extras, owner_label=classroom_label(obj) or getattr(obj, 'student', ''), title=str(getattr(obj, 'topik', obj))))

@login_required
def article_write(request, slug, pk):
    """Halaman redaksi khusus: edit judul + isi artikel dengan live preview."""
    model = _get_model(slug)
    name = model._meta.model_name
    slug = _short(name)
    cfg = _cfg(name)
    afields = cfg.get('article_fields')
    if not afields:
        raise Http404
    obj = get_object_or_404(visible_queryset(model.objects.all()), pk=pk)
    field = afields[0]
    error = None

    # Target sitasi "(lihat …)": pertemuan lain milik siswa yang sama.
    # Nomor pertemuan = urutan berdasarkan tanggal (samakan dengan session_number di view LMS).
    cite_targets = []
    if name == 'reportcardapplessonsession' and getattr(obj, 'student_id', None):
        for i, s in enumerate(model.objects.filter(student_id=obj.student_id).order_by('tanggal', 'id')):
            cite_targets.append({
                'n': i + 1,
                'topik': (getattr(s, 'topik', '') or f'Pertemuan {i + 1}'),
                'current': s.pk == obj.pk,
            })

    if request.method == 'POST':
        raw = request.POST.get(field, '').strip()
        topik = request.POST.get('topik', '').strip()
        if raw:
            try:
                blocks = json.loads(raw)
                assert isinstance(blocks, list)
            except Exception:
                error = 'Article content is corrupted (invalid JSON). Nothing was saved.'
        if not error:
            setattr(obj, field, raw)
            if topik and hasattr(obj, 'topik'):
                obj.topik = topik
            if hasattr(obj, 'updated_at'):
                obj.updated_at = timezone.now()
            obj.save()
            messages.success(request, f'Article "{obj}" saved.')
            return redirect('panel:read', slug=slug, pk=obj.pk)

    raw = request.POST.get(field) if error else (getattr(obj, field, '') or '')
    return render(request, 'panel/article_write.html', _ctx(
        model=model, slug=slug, obj=obj, raw=raw, field=field, error=error,
        owner_label=classroom_label(obj) or getattr(obj, 'student', ''),
        cite_targets=json.dumps(cite_targets, ensure_ascii=False),
        title=f'Write · {getattr(obj, "topik", obj)}'))


# ============================================================================
# Kelompok Kelas (Classroom class groups)
# Murid classroom dikelompokkan; tugas & materi bisa diberikan SEKALIGUS ke
# seluruh anggota (fan-out ke baris per-murid, ditandai class_group_id).
# Semua tabel report_card_app_* → managed=False; kolom class_group_id ditambah
# via DDL manual (aturan keamanan: no drop, admin yang jalankan).
# ============================================================================

# Jenis tugas yang aman untuk fan-out kelompok (berbasis brief teks; bukan
# paket/quiz/flashcard yang butuh struktur JSON khusus).
GROUP_TASK_TYPES = ['essay', 'editorial', 'audio']


def _cg_models():
    ms = _models()
    return (ms.get('reportcardappclassgroup'), ms.get('reportcardappstudent'),
            ms.get('reportcardappindividualassignment'),
            ms.get('reportcardapplearningmaterial'),
            ms.get('reportcardappinstructor'))


def _attendance_model():
    return _models().get('reportcardappclassattendance')


ATTENDANCE_STATUSES = [
    ('hadir', 'Hadir'), ('izin', 'Izin'), ('sakit', 'Sakit'), ('alpa', 'Alpa'),
]


def _month_value(raw):
    """Terima YYYY-MM; fallback ke bulan berjalan."""
    try:
        year, month = map(int, (raw or '').split('-'))
        if 1 <= month <= 12 and 2000 <= year <= 2100:
            return year, month
    except (TypeError, ValueError):
        pass
    today = timezone.now().date()
    return today.year, today.month


def _cg_batches(qs, when_field, type_field):
    """Ringkas baris fan-out jadi batch per judul (title). 1 batch = 1 tugas/materi
    yang diberikan ke seluruh anggota kelompok."""
    out = {}
    for r in qs.order_by('-created_at'):
        key = r.title
        if key not in out:
            out[key] = {
                'title': r.title,
                'type': getattr(r, type_field, None),
                'when': getattr(r, when_field, None),
                'status': getattr(r, 'status', None),
                'count': 0,
            }
        out[key]['count'] += 1
    return list(out.values())


def _ls_model():
    """Model pertemuan (lessonsession) — FORMAT MATERI yang benar (sama dgn privat)."""
    return _models().get('reportcardapplessonsession')


def _session_library_model():
    return _models().get('reportcardappsessionlibrary')


def _published_library_items():
    L = _models().get('reportcardapplibraryitem')
    # Isi artikel (body/body_en ±2,8 MB total) tidak dipakai picker → jangan ditarik dari DB remote.
    return list(L.objects.filter(status='published').defer('body', 'body_en').order_by(
        'category', 'subcategory', 'sort_order', 'title')) if L else []


def _session_library_ids(session_id):
    SL = _session_library_model()
    if not (SL and session_id):
        return []
    return list(SL.objects.filter(session_id=session_id).order_by(
        'sort_order', 'id').values_list('library_item_id', flat=True))


def _sync_session_library(session_id, raw_ids):
    """Ganti susunan tautan Pustaka untuk satu pertemuan."""
    SL = _session_library_model()
    L = _models().get('reportcardapplibraryitem')
    if not (SL and L and session_id):
        return 0
    wanted = []
    for raw in raw_ids:
        try:
            item_id = int(raw)
        except (TypeError, ValueError):
            continue
        if item_id not in wanted:
            wanted.append(item_id)
    valid = set(L.objects.filter(id__in=wanted, status='published').values_list('id', flat=True))
    wanted = [item_id for item_id in wanted if item_id in valid]
    SL.objects.filter(session_id=session_id).delete()
    now = timezone.now()
    SL.objects.bulk_create([
        SL(session_id=session_id, library_item_id=item_id,
           sort_order=index, created_at=now)
        for index, item_id in enumerate(wanted, 1)
    ])
    return len(wanted)


def _cg_session_batches(LS, group_id, n_members=0):
    """Daftar pertemuan MILIK-KELOMPOK (1 baris per topik, class_group_id terisi).
    Sejak model kepemilikan-kelompok (2026-08-15) materi disimpan sekali per kelompok;
    `count` = jumlah anggota yang membacanya (bukan jumlah baris)."""
    out = {}
    if not (LS and group_id):
        return []
    for r in LS.objects.filter(class_group_id=group_id).order_by('tanggal', 'id'):
        key = r.topik
        if key not in out:
            out[key] = {'title': r.topik, 'when': r.tanggal, 'count': n_members}
    return list(out.values())


# CATATAN: konverter shortcut `_text_to_blocks`/`_blocks_to_text` (konvensi ##/-/**)
# DIHAPUS 2026-08-16 — dilarang keras (lihat memori grovehill-format-json-wajib).
# Semua body materi/artikel kini JSON blok resmi; gunakan `_body_to_blocks()` untuk
# input (JSON-first, fallback paragraf polos tanpa parsing simbol).


def _cg_backfill_member(g, s, IA, LS, other_member_ids):
    """ENROLLMENT SERENTAK: begitu murid masuk kelompok, otomatis dapat SEMUA
    tugas (editorial/essay/audio) & pertemuan kelompok yang sudah ada. Idempotent."""
    now = timezone.now()
    tasks = sessions = 0
    # --- Tugas: 1 baris representatif per judul batch (class_group_id = grup) ---
    seen = set()
    for a in visible_queryset(IA.objects.all()).filter(class_group_id=g.id).order_by('id'):
        if a.title in seen:
            continue
        seen.add(a.title)
        if visible_queryset(IA.objects.all()).filter(class_group_id=g.id, title=a.title, student_id=s.id).exists():
            continue
        IA.objects.create(
            title=a.title, assignment_type=a.assignment_type, skill_focus=a.skill_focus,
            brief=a.brief, due_on=a.due_on, unlock_on=a.unlock_on,
            estimated_minutes=a.estimated_minutes, points=a.points, status=a.status,
            created_at=now, updated_at=now, instructor_id=a.instructor_id, student_id=s.id,
            publication_days=a.publication_days, published_at=a.published_at,
            prompt_audio_path=a.prompt_audio_path or '', class_group_id=g.id)
        tasks += 1
    # --- Materi (pertemuan): 1 baris representatif per topik dari anggota lain ---
    if LS is not None and other_member_ids:
        seen_t = set()
        for ls in LS.objects.filter(student_id__in=other_member_ids).order_by('tanggal', 'id'):
            if ls.topik in seen_t:
                continue
            seen_t.add(ls.topik)
            if LS.objects.filter(student_id=s.id, topik=ls.topik).exists():
                continue
            LS.objects.create(
                tanggal=ls.tanggal, topik=ls.topik, materi=ls.materi, aktivitas=ls.aktivitas,
                progress=ls.progress, pr_diberikan=ls.pr_diberikan,
                rencana_berikutnya=ls.rencana_berikutnya, durasi=ls.durasi, catatan=ls.catatan,
                created_at=now, updated_at=now, student_id=s.id, mode=ls.mode, status=ls.status)
            sessions += 1
    return tasks, sessions


@login_required
def classgroup_board(request):
    CG, Student, IA, LM, Instructor = _cg_models()
    if CG is None:
        messages.error(request, 'Tabel kelompok kelas belum ada. Jalankan DDL dulu.')
        return redirect('panel:dashboard')
    semua = list(CG.objects.filter(is_active=1).order_by('name'))
    jenis = request.GET.get('jenis') or ''
    hitung = {'semua': len(semua), 'reguler': sum(1 for g in semua if g.billing_mode != 'lembaga'),
              'mitra': sum(1 for g in semua if g.billing_mode == 'lembaga')}
    groups = [g for g in semua if not jenis or (jenis == 'mitra') == (g.billing_mode == 'lembaga')]
    instr_map = {i.id: i for i in Instructor.objects.all()} if Instructor else {}
    from .models import Partner
    from .config import KELAS_REGULER_DEFAULT
    mitra = {p.id: p for p in Partner.objects.all()}
    member_counts = dict(active_students().filter(class_group_id__in=[g.id for g in groups])
                         .values('class_group_id').annotate(n=djm.Count('id')).values_list('class_group_id', 'n'))
    rows = []
    for g in groups:
        rows.append({
            'g': g,
            'members': member_counts.get(g.id, 0),
            'instr': instr_map.get(g.instructor_id),
            'mitra': mitra.get(g.partner_id),
            'kap': _kapasitas(g),
        })
    unassigned = active_students().filter(program='classroom', class_group_id__isnull=True).count()
    return render(request, 'panel/classgroup_board.html', _paginated_ctx(request, {'rows': 'page'}, 
        rows=rows, unassigned=unassigned, active='classgroup', jenis=jenis, hitung=hitung,
        reguler=KELAS_REGULER_DEFAULT))


@login_required
def classgroup_add(request):
    CG, Student, IA, LM, Instructor = _cg_models()
    if CG is None:
        raise Http404
    instructors = list(Instructor.objects.all().order_by('id')) if Instructor else []
    form = {}
    if request.method == 'POST':
        from .class_billing import terapkan_jenis
        form = {k: (request.POST.get(k) or '').strip() for k in
                ('name', 'description', 'jenis', 'partner_id')}
        try:
            form['instructor_id'] = int(request.POST.get('instructor_id')) if request.POST.get('instructor_id') else None
        except (TypeError, ValueError):
            form['instructor_id'] = None
        form['partner_id'] = int(form['partner_id']) if form['partner_id'].isdigit() else None
        now = timezone.now()
        g = CG(name=form['name'], description=form['description'], instructor_id=form['instructor_id'],
               meetings_per_month=8, meeting_schedule='', is_active=1,
               created_at=now, updated_at=now)
        from . import jadwal
        jd, err_j = jadwal.baca_post(request.POST)
        err = None if form['name'] else 'Nama kelompok wajib diisi.'
        err = err or err_j or terapkan_jenis(g, request.POST)
        if err:
            messages.error(request, err)
            form['jadwal'] = _jadwal_dari_post(request.POST)
        else:
            jadwal.terapkan(g, jd)
            with transaction.atomic():
                g.save()
                jadwal.simpan_slots(g, jd)
            messages.success(request, f'{_jenis_label(g)} "{g.name}" dibuat.')
            return redirect('panel:classgroup_detail', pk=g.id)
    if 'jadwal' not in form:
        from . import jadwal
        form['jadwal'] = jadwal.form_awal()
    return render(request, 'panel/classgroup_form.html', _ctx(
        instructors=instructors, form=form, mode='add', **_jenis_ctx()))


def _jadwal_dari_post(post):
    """Kembalikan isian jadwal apa adanya saat form ditolak, supaya tidak perlu mengetik ulang."""
    from itertools import zip_longest
    return {'slots': [{'hari': int(h) if h in {'0','1','2','3','4','5','6'} else '', 'jam': j, 'durasi': d}
                      for h, j, d in zip_longest(post.getlist('slot_hari'), post.getlist('slot_jam'),
                                                post.getlist('slot_durasi'), fillvalue='') if h or j or d],
            'kapasitas': post.get('kapasitas', ''), 'lokasi': post.get('lokasi', ''),
            'pertemuan_pertama': post.get('pertemuan_pertama', ''), 'jadwal_berlaku': post.get('jadwal_berlaku', ''),
            'jadwal_catatan': post.get('jadwal_catatan', '')}


def _jenis_label(g):
    from .config import JENIS_KELAS
    return JENIS_KELAS.get(g.billing_mode, 'Kelas Reguler')


def _jenis_ctx():
    """Data form jenis kelas: default Reguler + daftar mitra aktif beserta kesepakatannya."""
    from .config import KELAS_REGULER_DEFAULT
    from .models import Partner
    from .partners import kesepakatan_teks
    partners = list(Partner.objects.filter(is_active=True).order_by('nama'))
    for p in partners:
        p.teks = kesepakatan_teks(p)
    from .jadwal import HARI
    from .config import KAPASITAS_REGULER_MAKS
    return {'partners': partners, 'reguler': KELAS_REGULER_DEFAULT, 'hari_list': HARI, 'kap_maks': KAPASITAS_REGULER_MAKS}


@login_required
@transaction.atomic
def classgroup_edit(request, pk):
    CG, Student, IA, LM, Instructor = _cg_models()
    if CG is None:
        raise Http404
    g = get_object_or_404(CG.objects.select_for_update() if request.method == 'POST' else CG.objects.all(), pk=pk)
    instructors = list(Instructor.objects.all().order_by('id')) if Instructor else []
    if request.method == 'POST':
        name = (request.POST.get('name') or '').strip()
        g.name = name or g.name
        g.description = (request.POST.get('description') or '').strip()
        instructor_id = request.POST.get('instructor_id') or None
        try:
            g.instructor_id = int(instructor_id) if instructor_id else None
        except (TypeError, ValueError):
            g.instructor_id = None
        g.is_active = 1 if request.POST.get('is_active') else 0
        from .class_billing import terapkan_jenis
        from . import jadwal
        jd, err = jadwal.baca_post(request.POST, existing=g)
        err = err or (None if name else 'Nama kelompok wajib diisi.')
        err = err or terapkan_jenis(g, request.POST)
        if err:
            messages.error(request, err)
            form = {'name': name, 'description': g.description, 'instructor_id': g.instructor_id,
                    'is_active': g.is_active, 'jenis': request.POST.get('jenis'),
                    'partner_id': int(request.POST['partner_id']) if (request.POST.get('partner_id') or '').isdigit() else None,
                    'jadwal': _jadwal_dari_post(request.POST)}
            return render(request, 'panel/classgroup_form.html', _ctx(
                g=g, instructors=instructors, form=form, mode='edit', **_jenis_ctx()))
        jadwal.terapkan(g, jd)
        g.updated_at = timezone.now()
        g.save()
        jadwal.simpan_slots(g, jd)
        # Propagasi config level-kelompok → SEMUA anggota (kecuali biodata pribadi).
        # Tutor kelompok diterapkan ke semua murid; nama kelas auto lewat sync.
        note = ''
        if g.instructor_id is not None:
            n = Student.objects.filter(class_group_id=g.id).exclude(instructor_id=g.instructor_id).update(
                instructor_id=g.instructor_id, updated_at=timezone.now())
            if n:
                note = f' Tutor diterapkan ke {n} murid.'
        from .profile_sync import sync_students
        sync_students(Student.objects.filter(class_group_id=g.id))
        messages.success(request, f'Kelompok diperbarui.{note}')
        return redirect('panel:classgroup_detail', pk=g.id)
    form = {'name': g.name, 'description': g.description or '',
            'meetings_per_month': g.meetings_per_month,
            'meeting_schedule': g.meeting_schedule or '',
            'instructor_id': g.instructor_id, 'is_active': g.is_active,
            'jenis': 'mitra' if g.billing_mode == 'lembaga' else 'reguler', 'partner_id': g.partner_id}
    from . import jadwal
    form['jadwal'] = jadwal.form_awal(g)
    return render(request, 'panel/classgroup_form.html', _ctx(
        g=g, instructors=instructors, form=form, mode='edit', **_jenis_ctx()))


@login_required
@transaction.atomic
def classgroup_delete(request, pk):
    CG, Student, IA, LM, Instructor = _cg_models()
    if CG is None:
        raise Http404
    g = get_object_or_404(CG.objects.select_for_update() if request.method == 'POST' else CG.objects.all(), pk=pk)
    if request.method == 'POST':
        # Lepas anggota & untag tugas/materi — TIDAK menghapus data murid/tugas.
        member_ids = list(Student.objects.filter(class_group_id=g.id).values_list('pk', flat=True))
        Student.objects.filter(class_group_id=g.id).update(class_group_id=None)
        from .profile_sync import sync_students
        sync_students(Student.objects.filter(pk__in=member_ids))
        visible_queryset(IA.objects.all()).filter(class_group_id=g.id).update(class_group_id=None)
        LM.objects.filter(class_group_id=g.id).update(class_group_id=None)
        name = g.name
        from .models import ReportCardAppClassschedule
        ReportCardAppClassschedule.objects.filter(class_group_id=g.id).delete()
        g.delete()
        messages.success(request, f'Kelompok "{name}" dihapus. Anggota, tugas & materi TIDAK ikut terhapus (hanya dilepas dari kelompok).')
        return redirect('panel:classgroup')
    return render(request, 'panel/classgroup_confirm_delete.html', _ctx(
        g=g, members=active_students().filter(class_group_id=g.id).count()))


@login_required
def classgroup_detail(request, pk):
    CG, Student, IA, LM, Instructor = _cg_models()
    if CG is None:
        raise Http404
    g = get_object_or_404(CG, pk=pk)
    members = list(active_students().filter(class_group_id=g.id).order_by('nama_lengkap'))
    available = list(active_students().filter(program='classroom', class_group_id__isnull=True).order_by('nama_lengkap'))
    from .package_billing import live_accounts,current_package,decorate_many
    account_map={a.student_id:a for a in decorate_many(live_accounts().filter(class_group_id=g.id,student_id__isnull=False))}
    for member in members:
        current=account_map[member.id].current if member.id in account_map else None
        member.free_label=f'Gratis paket {current.package_no} · {current.session_quota} pertemuan' if current and current.is_free else ''
    instr = Instructor.objects.filter(pk=g.instructor_id).first() if (g.instructor_id and Instructor) else None
    # Kepemilikan-kelompok: 1 baris per judul/topik. `count` di batch = jumlah anggota
    # yang membaca (semua anggota), bukan jumlah baris fisik.
    assignments = _cg_batches(visible_queryset(IA.objects.all()).filter(class_group_id=g.id), 'due_on', 'assignment_type')
    for b in assignments:
        b['count'] = len(members)
    materials = _cg_session_batches(_ls_model(), g.id, len(members))  # materi = pertemuan (lessonsession)
    T = _tpl_model()
    tpl_tugas = list(T.objects.filter(kind='tugas').order_by('title')) if T else []
    tpl_materi = list(T.objects.filter(kind='materi').order_by('title')) if T else []
    # Rekap kehadiran bulan terpilih.
    attendance_month = request.GET.get('month')
    year, month = _month_value(attendance_month)
    month_key = f'{year:04d}-{month:02d}'
    month_start = date(year, month, 1)
    month_end = date(year, month, monthrange(year, month)[1])
    Attendance = _attendance_model()
    attendance_rows = []
    attendance_dates = []
    if Attendance:
        records = list(visible_queryset(Attendance.objects.all()).filter(
            class_group_id=g.id, attendance_date__range=(month_start, month_end),
        ).order_by('-attendance_date', 'student_id'))
        attendance_dates = sorted({r.attendance_date for r in records}, reverse=True)
        by_student = {}
        for r in records:
            by_student.setdefault(r.student_id, []).append(r)
        for s in members:
            student_records = by_student.get(s.id, [])
            counts = {key: 0 for key, _label in ATTENDANCE_STATUSES}
            for r in student_records:
                if r.status in counts:
                    counts[r.status] += 1
            attendance_rows.append({
                'student': s, 'counts': counts,
                'total': len(student_records),
                'remaining': max(0, g.meetings_per_month - len(student_records)),
                'records': student_records,
            })
    return render(request, 'panel/classgroup_detail.html', _paginated_ctx(request, {'members': 'members_page', 'attendance_rows': 'attendance_page', 'assignments': 'tasks_page', 'materials': 'sessions_page'}, 
        g=g, instr=instr, member_total=len(members), members=members, available=available,
        assignments=assignments, materials=materials,
        tpl_tugas=tpl_tugas, tpl_materi=tpl_materi,
        task_types=GROUP_TASK_TYPES, today=timezone.now().date().isoformat(),
        attendance_rows=attendance_rows, attendance_dates=attendance_dates,
        attendance_month=month_key, attendance_statuses=ATTENDANCE_STATUSES,
        library_items=_published_library_items(), selected_library_ids=[],
        bill=_billing_ctx(g), jdw=_jadwal_ctx(g),
        cefr=GLOBAL_CHOICES.get('cefr_level', ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'])))


def _kapasitas(g):
    """Kelas Mitra: tanpa batas (None). Kelas Reguler: kapasitas kelas, bawaan 10."""
    from .config import KELAS_REGULER_DEFAULT
    return None if g.billing_mode == 'lembaga' else (g.kapasitas or KELAS_REGULER_DEFAULT['kapasitas'])


def _kelas_penuh(g, Student):
    kap = _kapasitas(g)
    return bool(kap) and Student.objects.filter(class_group_id=g.id).count() >= kap


def _jadwal_ctx(g):
    try:
        from .jadwal import ringkasan
        return ringkasan(g)
    except Exception:
        return None


def _billing_ctx(g):
    try:
        from .class_billing import billing_context
        return billing_context(g)
    except Exception:
        return None


@login_required
def classgroup_attendance_save(request, pk):
    CG, Student, IA, LM, Instructor = _cg_models()
    Attendance = _attendance_model()
    if CG is None or Attendance is None:
        raise Http404
    g = get_object_or_404(CG, pk=pk)
    if request.method != 'POST':
        return redirect('panel:classgroup_detail', pk=g.id)
    raw_date = request.POST.get('attendance_date') or ''
    try:
        attendance_date = date.fromisoformat(raw_date)
    except ValueError:
        messages.error(request, 'Tanggal kehadiran tidak valid.')
        return redirect('panel:classgroup_detail', pk=g.id)
    valid_statuses = {key for key, _label in ATTENDANCE_STATUSES}
    members = list(active_students().filter(class_group_id=g.id).order_by('id'))
    now = timezone.now()
    saved = 0
    for student in members:
        status = (request.POST.get(f'status_{student.id}') or '').strip().lower()
        if status not in valid_statuses:
            continue
        note = (request.POST.get(f'note_{student.id}') or '').strip()[:255]
        Attendance.objects.update_or_create(
            class_group_id=g.id, student_id=student.id, attendance_date=attendance_date,
            defaults={'status': status, 'note': note, 'updated_at': now,
                      'created_at': now},
        )
        saved += 1
    messages.success(request, f'Kehadiran {attendance_date:%d-%m-%Y} disimpan untuk {saved} murid.')
    return redirect(f"{redirect('panel:classgroup_detail', pk=g.id).url}?month={attendance_date:%Y-%m}")


@login_required
def classgroup_member_add(request, pk):
    CG, Student, IA, LM, Instructor = _cg_models()
    if CG is None:
        raise Http404
    g = get_object_or_404(CG, pk=pk)
    if request.method == 'POST':
        s = active_students().filter(pk=request.POST.get('student_id'), program='classroom').first()
        if not s:
            messages.error(request, 'Murid classroom tidak ditemukan.')
        elif s.class_group_id:
            messages.error(request, f'{s.panggilan or s.nama_lengkap} sudah ada di kelompok lain.')
        elif _kelas_penuh(g, Student):
            messages.error(request, f'{g.name} sudah penuh ({_kapasitas(g)}/{_kapasitas(g)}). Kelas Reguler maksimal 10 anak — buat kelas baru atau atur kapasitas di Edit kelompok.')
        else:
            s.class_group_id = g.id
            fields = ['class_group_id', 'updated_at']
            if g.instructor_id is not None:      # tutor kelompok ikut diterapkan
                s.instructor_id = g.instructor_id
                fields.append('instructor_id')
            s.updated_at = timezone.now()
            s.save(update_fields=fields)
            # KEPEMILIKAN-KELOMPOK (2026-08-15): tugas & materi DIMILIKI kelompok, bukan
            # disalin per-anak. Cukup jadikan murid anggota (set class_group_id) — VIEW
            # v_assignments/v_lesson_sessions otomatis menyebarkan semua isi kelompok ke
            # dia saat dibaca. TIDAK ADA lagi backfill/penyalinan (lihat _cg_backfill_member,
            # kini tak dipakai). Anggota baru langsung membaca semua tugas/materi terkini.
            n_task = visible_queryset(IA.objects.all()).filter(class_group_id=g.id).values('title').distinct().count()
            n_mat = _ls_model().objects.filter(class_group_id=g.id).values('topik').distinct().count() if _ls_model() else 0
            extra = f' Otomatis membaca {n_task} tugas + {n_mat} materi kelompok.' if (n_task or n_mat) else ''
            messages.success(request, f'{s.panggilan or s.nama_lengkap} ditambahkan ke {g.name}.{extra}')
    return redirect('panel:classgroup_detail', pk=g.id)


@login_required
def classgroup_member_remove(request, pk, sid):
    CG, Student, IA, LM, Instructor = _cg_models()
    if CG is None:
        raise Http404
    g = get_object_or_404(CG, pk=pk)
    if request.method == 'POST':
        s = active_students().filter(pk=sid, class_group_id=g.id).first()
        if s:
            s.class_group_id = None
            s.updated_at = timezone.now()
            s.save(update_fields=['class_group_id', 'updated_at'])
            messages.success(request, f'{s.panggilan or s.nama_lengkap} dikeluarkan dari kelompok.')
    return redirect('panel:classgroup_detail', pk=g.id)


@login_required
def classgroup_assign_task(request, pk):
    CG, Student, IA, LM, Instructor = _cg_models()
    if CG is None:
        raise Http404
    g = get_object_or_404(CG, pk=pk)
    if request.method == 'POST':
        title = (request.POST.get('title') or '').strip()
        atype = (request.POST.get('assignment_type') or 'essay').strip().lower()
        skill = (request.POST.get('skill_focus') or '').strip()
        brief = (request.POST.get('brief') or '').strip()
        due_on = request.POST.get('due_on') or None
        members = list(active_students().filter(class_group_id=g.id))
        if not title:
            messages.error(request, 'Judul tugas wajib diisi.')
        elif atype not in GROUP_TASK_TYPES:
            messages.error(request, 'Jenis tugas tidak valid untuk kelompok.')
        elif not members:
            messages.error(request, 'Kelompok belum punya anggota.')
        else:
            try:
                points = int(request.POST.get('points') or 10)
            except (TypeError, ValueError):
                points = 10
            try:
                minutes = int(request.POST.get('estimated_minutes') or 15)
            except (TypeError, ValueError):
                minutes = 15
            now = timezone.now()
            # KEPEMILIKAN-KELOMPOK: SATU baris milik kelompok (class_group_id), bukan per-anak.
            # student_id wajib (FK NOT NULL) → pakai anggota pertama sbg pemilik nominal;
            # VIEW cabang-kelompok mengabaikannya & menyebarkan ke SEMUA anggota (termasuk
            # yang bergabung nanti). Idempotent: kalau judul sama sudah ada, jangan gandakan.
            nominal = min(s.id for s in members)
            if visible_queryset(IA.objects.all()).filter(class_group_id=g.id, title=title).exists():
                messages.error(request, f'Tugas "{title}" sudah ada di {g.name}.')
            else:
                IA.objects.create(
                    title=title, assignment_type=atype, skill_focus=skill, brief=brief,
                    due_on=due_on or None, unlock_on=None, estimated_minutes=minutes,
                    points=points, status='published', created_at=now, updated_at=now,
                    instructor_id=g.instructor_id, student_id=nominal, publication_days=0,
                    published_at=now, prompt_audio_path='', class_group_id=g.id)
                messages.success(request, f'Tugas "{title}" diberikan ke seluruh {len(members)} anggota {g.name}.')
    return redirect('panel:classgroup_detail', pk=g.id)


@login_required
def classgroup_assign_material(request, pk):
    CG, Student, IA, LM, Instructor = _cg_models()
    if CG is None:
        raise Http404
    g = get_object_or_404(CG, pk=pk)
    LS = _ls_model()
    if request.method == 'POST':
        if LS is None:
            messages.error(request, 'Model pertemuan (lessonsession) tidak tersedia.')
            return redirect('panel:classgroup_detail', pk=g.id)
        topik = (request.POST.get('title') or '').strip()          # judul pertemuan
        library_ids = request.POST.getlist('library_items')
        pr = (request.POST.get('pr') or '').strip()                 # PR / tugas rumah
        aktivitas = (request.POST.get('aktivitas') or '').strip()
        berikut = (request.POST.get('rencana_berikutnya') or '').strip()
        tgl_raw = (request.POST.get('tanggal') or '').strip()
        members = list(active_students().filter(class_group_id=g.id))
        if not topik:
            messages.error(request, 'Judul pertemuan wajib diisi.')
        elif not members:
            messages.error(request, 'Kelompok belum punya anggota.')
        else:
            now = timezone.now()
            try:
                from datetime import date as _date
                tanggal = _date.fromisoformat(tgl_raw) if tgl_raw else now.date()
            except ValueError:
                tanggal = now.date()
            # KEPEMILIKAN-KELOMPOK: SATU baris milik kelompok (class_group_id). student_id
            # nominal = anggota pertama (FK NOT NULL) tapi diabaikan VIEW; disebar ke semua.
            nominal = min(s.id for s in members)
            if LS.objects.filter(class_group_id=g.id, topik=topik).exists():
                messages.error(request, f'Pertemuan "{topik}" sudah ada di {g.name}.')
            else:
                session = LS.objects.create(
                    tanggal=tanggal, topik=topik, materi='',
                    aktivitas=aktivitas, progress='', pr_diberikan=pr,
                    rencana_berikutnya=berikut, durasi=45, catatan='',
                    created_at=now, updated_at=now, student_id=nominal,
                    mode='online', status='', class_group_id=g.id)
                linked = _sync_session_library(session.id, library_ids)
                messages.success(request, f'Pertemuan "{topik}" diberikan ke seluruh {len(members)} anggota {g.name} dengan {linked} materi Pustaka.')
    return redirect('panel:classgroup_detail', pk=g.id)


@login_required
def classgroup_task_delete(request, pk):
    CG, Student, IA, LM, Instructor = _cg_models()
    if CG is None:
        raise Http404
    g = get_object_or_404(CG, pk=pk)
    if request.method == 'POST':
        title = (request.POST.get('title') or '').strip()
        qs = visible_queryset(IA.objects.all()).filter(class_group_id=g.id, title=title)
        try:
            n = qs.count()
            qs.delete()
            messages.success(request, f'Tugas "{title}" dihapus dari {n} murid.')
        except Exception as e:
            messages.error(request, f'Gagal menghapus (mungkin ada jawaban terkait): {e}')
    return redirect('panel:classgroup_detail', pk=g.id)


@login_required
def classgroup_material_delete(request, pk):
    CG, Student, IA, LM, Instructor = _cg_models()
    if CG is None:
        raise Http404
    g = get_object_or_404(CG, pk=pk)
    LS = _ls_model()
    if request.method == 'POST':
        title = (request.POST.get('title') or '').strip()
        qs = LS.objects.filter(class_group_id=g.id, topik=title) if LS else None
        try:
            n = qs.count() if qs is not None else 0
            if qs is not None:
                qs.delete()
            messages.success(request, f'Pertemuan "{title}" dihapus dari {g.name}.')
        except Exception as e:
            messages.error(request, f'Gagal menghapus: {e}')
    return redirect('panel:classgroup_detail', pk=g.id)


@login_required
def classgroup_task_edit(request, pk):
    """Edit satu batch tugas → update salinan di SEMUA anggota kelompok."""
    CG, Student, IA, LM, Instructor = _cg_models()
    if CG is None:
        raise Http404
    g = get_object_or_404(CG, pk=pk)
    if request.method == 'POST':
        old_title = (request.POST.get('old_title') or '').strip()
        title = (request.POST.get('title') or '').strip()
        atype = (request.POST.get('assignment_type') or 'essay').strip().lower()
        skill = (request.POST.get('skill_focus') or '').strip()
        brief = (request.POST.get('brief') or '').strip()
        due_on = request.POST.get('due_on') or None
        try:
            points = int(request.POST.get('points') or 10)
        except (TypeError, ValueError):
            points = 10
        try:
            minutes = int(request.POST.get('estimated_minutes') or 15)
        except (TypeError, ValueError):
            minutes = 15
        if not (title and old_title):
            messages.error(request, 'Judul tugas wajib diisi.')
        elif atype not in GROUP_TASK_TYPES:
            messages.error(request, 'Jenis tugas tidak valid untuk kelompok.')
        else:
            n = visible_queryset(IA.objects.all()).filter(class_group_id=g.id, title=old_title).update(
                title=title, assignment_type=atype, skill_focus=skill, brief=brief,
                due_on=due_on or None, points=points, estimated_minutes=minutes,
                updated_at=timezone.now())
            messages.success(request, f'Tugas "{title}" diperbarui untuk {n} murid.')
        return redirect('panel:classgroup_detail', pk=g.id)
    title = (request.GET.get('title') or '').strip()
    rep = visible_queryset(IA.objects.all()).filter(class_group_id=g.id, title=title).order_by('id').first()
    if not rep:
        messages.error(request, 'Batch tugas tidak ditemukan.')
        return redirect('panel:classgroup_detail', pk=g.id)
    form = {'title': rep.title, 'assignment_type': rep.assignment_type, 'skill_focus': rep.skill_focus or '',
            'brief': rep.brief or '', 'due_on': rep.due_on.isoformat() if rep.due_on else '',
            'points': rep.points, 'estimated_minutes': rep.estimated_minutes}
    count = visible_queryset(IA.objects.all()).filter(class_group_id=g.id, title=title).count()
    return render(request, 'panel/classgroup_task_edit.html', _ctx(
        g=g, form=form, old_title=title, count=count, task_types=GROUP_TASK_TYPES))


@login_required
def classgroup_material_edit(request, pk):
    """Edit satu batch pertemuan (materi) → update salinan di SEMUA anggota kelompok."""
    CG, Student, IA, LM, Instructor = _cg_models()
    if CG is None:
        raise Http404
    g = get_object_or_404(CG, pk=pk)
    LS = _ls_model()
    member_ids = list(active_students().filter(class_group_id=g.id).values_list('id', flat=True))
    if request.method == 'POST':
        if LS is None:
            messages.error(request, 'Model pertemuan tidak tersedia.')
            return redirect('panel:classgroup_detail', pk=g.id)
        old_topik = (request.POST.get('old_title') or '').strip()
        topik = (request.POST.get('title') or '').strip()
        library_ids = request.POST.getlist('library_items')
        pr = (request.POST.get('pr') or '').strip()
        aktivitas = (request.POST.get('aktivitas') or '').strip()
        berikut = (request.POST.get('rencana_berikutnya') or '').strip()
        tgl_raw = (request.POST.get('tanggal') or '').strip()
        if not (topik and old_topik):
            messages.error(request, 'Judul pertemuan wajib diisi.')
        else:
            upd = dict(topik=topik, aktivitas=aktivitas, pr_diberikan=pr, rencana_berikutnya=berikut,
                       updated_at=timezone.now())
            if tgl_raw:
                from datetime import date as _date
                try:
                    upd['tanggal'] = _date.fromisoformat(tgl_raw)
                except ValueError:
                    pass
            sessions = list(LS.objects.filter(class_group_id=g.id, topik=old_topik))
            LS.objects.filter(id__in=[s.id for s in sessions]).update(**upd)
            for session in sessions:
                _sync_session_library(session.id, library_ids)
            messages.success(request, f'Pertemuan "{topik}" dan tautan Pustakanya diperbarui untuk seluruh anggota {g.name}.')
        return redirect('panel:classgroup_detail', pk=g.id)
    topik = (request.GET.get('title') or '').strip()
    rep = (LS.objects.filter(class_group_id=g.id, topik=topik).order_by('tanggal', 'id').first()
           if LS else None)
    if not rep:
        messages.error(request, 'Pertemuan tidak ditemukan.')
        return redirect('panel:classgroup_detail', pk=g.id)
    form = {'title': rep.topik, 'tanggal': rep.tanggal.isoformat() if rep.tanggal else '',
            'pr': rep.pr_diberikan or '',
            'aktivitas': rep.aktivitas or '', 'rencana_berikutnya': rep.rencana_berikutnya or ''}
    count = LS.objects.filter(student_id__in=member_ids, topik=topik).count()
    return render(request, 'panel/classgroup_material_edit.html', _ctx(
        g=g, form=form, old_title=topik, count=count, session=rep,
        legacy_material=(rep.materi or '').strip(),
        library_items=_published_library_items(),
        selected_library_ids=_session_library_ids(rep.id)))


@login_required
def session_promote_legacy(request, pk):
    """Pindahkan isi materi lama pertemuan menjadi satu item Pustaka kanonik."""
    LS = _ls_model()
    L = _models().get('reportcardapplibraryitem')
    SL = _session_library_model()
    if not (LS and L and SL):
        raise Http404
    session = get_object_or_404(visible_queryset(LS.objects.all()), pk=pk)
    if request.method == 'POST':
        legacy = (session.materi or '').strip()
        if not legacy:
            messages.info(request, 'Pertemuan ini tidak punya materi lama yang perlu dipindahkan.')
        else:
            now = timezone.now()
            existing = L.objects.filter(title=session.topik, body=legacy).first()
            item = existing or L.objects.create(
                kind='artikel', category='Umum', subcategory='Materi Pertemuan',
                title=session.topik, summary='Materi dari pertemuan sebelumnya.',
                body=legacy, media_url='', cover_emoji='📖', level='',
                reading_minutes=5, is_featured=0, status='published', sort_order=0,
                published_at=now, created_at=now, updated_at=now)
            current = _session_library_ids(session.id)
            if item.id not in current:
                current.append(item.id)
            _sync_session_library(session.id, current)
            session.materi = ''
            session.updated_at = now
            session.save(update_fields=['materi', 'updated_at'])
            messages.success(request, f'Materi lama dipindahkan ke Pustaka sebagai "{item.title}" dan ditautkan ke pertemuan.')
    if session.class_group_id:
        url = redirect('panel:classgroup_material_edit', pk=session.class_group_id).url
        return redirect(f'{url}?title={session.topik}')
    return redirect('panel:edit', slug=_short(LS._meta.model_name), pk=session.id)


def _cg_reset_submissions(g, Student, IA, title=None):
    """Reset progres: hapus submission DRAFT (submitted_at NULL) utk anggota kelompok.
    title=None → semua tugas kelompok (menyeluruh). Yang sudah submit DILEWATI (tidak dihapus).
    Return (jumlah_direset, jumlah_dilewati)."""
    Sub = _models().get('submissions')
    if Sub is None:
        return (0, 0)
    member_ids = list(active_students().filter(class_group_id=g.id).values_list('id', flat=True))
    ia_qs = visible_queryset(IA.objects.all()).filter(class_group_id=g.id)
    if title is not None:
        ia_qs = ia_qs.filter(title=title)
    aids = list(ia_qs.values_list('id', flat=True))
    if not (member_ids and aids):
        return (0, 0)
    # aids sudah khusus tugas kelompok ini (1 IA per murid) → submission ke aids = milik anggota.
    # (submissions.user_id = id tabel users, BUKAN id student, jadi jangan filter pakai student id)
    base = visible_queryset(Sub.objects.all()).filter(assignment_id__in=aids)
    skipped = base.filter(submitted_at__isnull=False).count()
    drafts = base.filter(submitted_at__isnull=True)
    n = drafts.count()
    drafts.delete()
    return (n, skipped)


@login_required
def classgroup_task_reset(request, pk):
    CG, Student, IA, LM, Instructor = _cg_models()
    if CG is None:
        raise Http404
    g = get_object_or_404(CG, pk=pk)
    if request.method == 'POST':
        title = (request.POST.get('title') or '').strip()
        n, skipped = _cg_reset_submissions(g, Student, IA, title=title)
        messages.success(request, f'Reset "{title}": {n} progres (belum submit) dihapus → murid mulai fresh. '
                                  f'{skipped} sudah dikumpulkan — dilewati (tidak direset).')
    return redirect('panel:classgroup_detail', pk=g.id)


@login_required
def classgroup_reset_all(request, pk):
    CG, Student, IA, LM, Instructor = _cg_models()
    if CG is None:
        raise Http404
    g = get_object_or_404(CG, pk=pk)
    if request.method == 'POST':
        n, skipped = _cg_reset_submissions(g, Student, IA, title=None)
        messages.success(request, f'Reset menyeluruh: {n} progres (belum submit) dihapus dari semua tugas kelompok. '
                                  f'{skipped} sudah dikumpulkan — dilewati.')
    return redirect('panel:classgroup_detail', pk=g.id)


# ===================================================================
#  TEMPLATE TUGAS / MATERI  (perpustakaan "resep" pakai-ulang)
#  Template hanya SUMBER salinan awal. Saat di-assign, ia menciptakan
#  tugas/materi MILIK-KELOMPOK biasa (class_group_id terisi) lewat jalur
#  yang sama dengan assign manual — tak terhubung hidup ke template.
# ===================================================================
def _tpl_model():
    return _models().get('reportcardappassignmenttemplate')


def _tpl_fill(T, obj, kind, post, now):
    """Isi/simpan field template dari POST. obj=None → create; selain itu update."""
    kind = 'materi' if (kind or '').strip().lower() == 'materi' else 'tugas'
    title = (post.get('title') or '').strip()
    skill = (post.get('skill_focus') or '').strip()
    brief = (post.get('brief') or post.get('content_text') or '').strip()
    atype = (post.get('assignment_type') or 'essay').strip().lower()
    if kind == 'tugas' and atype not in GROUP_TASK_TYPES:
        atype = 'essay'
    try:
        points = int(post.get('points') or 10)
    except (TypeError, ValueError):
        points = 10
    try:
        minutes = int(post.get('estimated_minutes') or 15)
    except (TypeError, ValueError):
        minutes = 15
    data = dict(
        kind=kind, title=title, assignment_type=(atype if kind == 'tugas' else ''),
        skill_focus=skill, brief=brief, points=points, estimated_minutes=minutes,
        aktivitas=(post.get('aktivitas') or '').strip(),
        pr_diberikan=(post.get('pr') or '').strip(),
        rencana_berikutnya=(post.get('rencana_berikutnya') or '').strip(),
        updated_at=now)
    if obj is None:
        return T.objects.create(created_at=now, **data)
    for k, v in data.items():
        setattr(obj, k, v)
    obj.save()
    return obj


@login_required
def template_library(request):
    T = _tpl_model()
    if T is None:
        messages.error(request, 'Tabel template belum ada. Jalankan DDL (bash /root/apply_template.sh) dulu.')
        return redirect('panel:classgroup')
    tugas = list(T.objects.filter(kind='tugas').order_by('title'))
    materi = list(T.objects.filter(kind='materi').order_by('title'))
    return render(request, 'panel/template_library.html', _paginated_ctx(request, {'tugas': 'tasks_page', 'materi': 'materials_page'}, 
        tugas=tugas, materi=materi, task_types=GROUP_TASK_TYPES, active='classgroup'))


@login_required
def template_add(request):
    T = _tpl_model()
    if T is None:
        raise Http404
    if request.method == 'POST':
        kind = (request.POST.get('kind') or 'tugas').strip().lower()
        title = (request.POST.get('title') or '').strip()
        if not title:
            messages.error(request, 'Judul template wajib diisi.')
        else:
            _tpl_fill(T, None, kind, request.POST, timezone.now())
            label = 'materi' if kind == 'materi' else 'tugas'
            messages.success(request, f'Template {label} "{title}" disimpan ke perpustakaan.')
    return redirect('panel:template_library')


@login_required
def template_edit(request, pk):
    T = _tpl_model()
    if T is None:
        raise Http404
    t = get_object_or_404(T, pk=pk)
    if request.method == 'POST':
        title = (request.POST.get('title') or '').strip()
        if not title:
            messages.error(request, 'Judul template wajib diisi.')
        else:
            _tpl_fill(T, t, t.kind, request.POST, timezone.now())
            messages.success(request, f'Template "{title}" diperbarui.')
        return redirect('panel:template_library')
    form_body = t.brief or ''
    if t.kind == 'materi' and form_body.strip():
        try:
            form_body = json.dumps(json.loads(form_body), ensure_ascii=False, indent=2)
        except (ValueError, TypeError):
            pass  # bukan JSON (materi teks polos lama) — tampilkan apa adanya
    return render(request, 'panel/template_form.html', _ctx(
        t=t, form_body=form_body, task_types=GROUP_TASK_TYPES))


@login_required
def template_delete(request, pk):
    T = _tpl_model()
    if T is None:
        raise Http404
    t = get_object_or_404(T, pk=pk)
    if request.method == 'POST':
        name = t.title
        t.delete()   # aman: tabel template berdiri sendiri, tak menyentuh tugas/nilai yang sudah dibuat
        messages.success(request, f'Template "{name}" dihapus. (Tugas/materi yang sudah terlanjur dibuat TIDAK terpengaruh.)')
    return redirect('panel:template_library')


@login_required
def template_save_from_group(request, pk):
    """Simpan tugas/materi kelompok yang SUDAH ADA sebagai template (sekali klik)."""
    CG, Student, IA, LM, Instructor = _cg_models()
    T = _tpl_model()
    if CG is None or T is None:
        raise Http404
    g = get_object_or_404(CG, pk=pk)
    if request.method == 'POST':
        kind = (request.POST.get('kind') or 'tugas').strip().lower()
        title = (request.POST.get('title') or '').strip()
        now = timezone.now()
        if kind == 'materi':
            LS = _ls_model()
            rep = LS.objects.filter(class_group_id=g.id, topik=title).order_by('tanggal', 'id').first() if LS else None
            if not rep:
                messages.error(request, 'Pertemuan tidak ditemukan.')
            elif T.objects.filter(kind='materi', title=title).exists():
                messages.error(request, f'Template materi "{title}" sudah ada.')
            else:
                T.objects.create(
                    kind='materi', title=rep.topik, assignment_type='', skill_focus='',
                    brief=(rep.materi or ''), points=10, estimated_minutes=45,  # simpan JSON blok apa adanya
                    aktivitas=rep.aktivitas or '', pr_diberikan=rep.pr_diberikan or '',
                    rencana_berikutnya=rep.rencana_berikutnya or '',
                    created_at=now, updated_at=now)
                messages.success(request, f'Materi "{title}" disimpan sebagai template.')
        else:
            rep = visible_queryset(IA.objects.all()).filter(class_group_id=g.id, title=title).order_by('id').first()
            if not rep:
                messages.error(request, 'Tugas tidak ditemukan.')
            elif T.objects.filter(kind='tugas', title=title).exists():
                messages.error(request, f'Template tugas "{title}" sudah ada.')
            else:
                T.objects.create(
                    kind='tugas', title=rep.title, assignment_type=rep.assignment_type,
                    skill_focus=rep.skill_focus or '', brief=rep.brief or '',
                    points=rep.points, estimated_minutes=rep.estimated_minutes,
                    aktivitas='', pr_diberikan='', rencana_berikutnya='',
                    created_at=now, updated_at=now)
                messages.success(request, f'Tugas "{title}" disimpan sebagai template.')
    return redirect('panel:classgroup_detail', pk=g.id)


@login_required
def classgroup_assign_from_template(request, pk):
    """Beri tugas/materi ke kelompok DARI template — 1 baris milik-kelompok, idempotent."""
    CG, Student, IA, LM, Instructor = _cg_models()
    T = _tpl_model()
    if CG is None or T is None:
        raise Http404
    g = get_object_or_404(CG, pk=pk)
    if request.method == 'POST':
        t = T.objects.filter(pk=request.POST.get('template_id')).first()
        members = list(active_students().filter(class_group_id=g.id))
        if not t:
            messages.error(request, 'Template tidak ditemukan.')
        elif not members:
            messages.error(request, 'Kelompok belum punya anggota.')
        else:
            now = timezone.now()
            nominal = min(s.id for s in members)
            if t.kind == 'materi':
                LS = _ls_model()
                if LS is None:
                    messages.error(request, 'Model pertemuan tidak tersedia.')
                elif LS.objects.filter(class_group_id=g.id, topik=t.title).exists():
                    messages.error(request, f'Pertemuan "{t.title}" sudah ada di {g.name}.')
                else:
                    LS.objects.create(
                        tanggal=now.date(), topik=t.title,
                        materi=json.dumps(_body_to_blocks(t.brief), ensure_ascii=False),  # JSON blok resmi
                        aktivitas=t.aktivitas or '', progress='', pr_diberikan=t.pr_diberikan or '',
                        rencana_berikutnya=t.rencana_berikutnya or '', durasi=t.estimated_minutes or 45,
                        catatan='', created_at=now, updated_at=now, student_id=nominal,
                        mode='online', status='', class_group_id=g.id)
                    messages.success(request, f'Materi "{t.title}" (dari template) diberikan ke seluruh {len(members)} anggota {g.name}.')
            else:
                atype = t.assignment_type if t.assignment_type in GROUP_TASK_TYPES else 'essay'
                if visible_queryset(IA.objects.all()).filter(class_group_id=g.id, title=t.title).exists():
                    messages.error(request, f'Tugas "{t.title}" sudah ada di {g.name}.')
                else:
                    IA.objects.create(
                        title=t.title, assignment_type=atype, skill_focus=t.skill_focus or '',
                        brief=t.brief or '', due_on=None, unlock_on=None,
                        estimated_minutes=t.estimated_minutes or 15, points=t.points or 10,
                        status='published', created_at=now, updated_at=now,
                        instructor_id=g.instructor_id, student_id=nominal, publication_days=0,
                        published_at=now, prompt_audio_path='', class_group_id=g.id)
                    messages.success(request, f'Tugas "{t.title}" (dari template) diberikan ke seluruh {len(members)} anggota {g.name}.')
    return redirect('panel:classgroup_detail', pk=g.id)


# ===================================================================
#  PERPUSTAKAAN (Library) — publikasi konten global ke LMS murid
#  Konten GLOBAL: semua item status='published' tampil ke semua murid
#  aktif di tab Perpustakaan LMS. Tabel report_card_app_libraryitem
#  berdiri sendiri (tak menyentuh data murid/nilai).
# ===================================================================
LIBRARY_KINDS = ['artikel', 'video', 'audio', 'pdf']
LIBRARY_CATEGORIES = ['Grammar', 'Vocabulary', 'Reading', 'Listening', 'Speaking',
                      'Writing', 'Culture', 'Fun & Games', 'Tips Belajar', 'Umum']

# Sub-kategori per rak — tingkat kedua di Perpustakaan (mis. Grammar > Tenses).
# Hanya saran untuk datalist di form; guru tetap boleh mengetik topik lain.
# Nama topik dibiarkan dalam bahasa Inggris kalau itu memang istilahnya
# (Tenses, Collocation, Modals), selebihnya bahasa Indonesia.
LIBRARY_SUBCATEGORIES = {
    'Grammar':      ['Tenses', 'Kesalahan Umum', 'Parts of Speech', 'Struktur Kalimat',
                     'Articles & Determiners', 'Modals', 'Conditionals', 'Passive Voice',
                     'Tanda Baca'],
    'Vocabulary':   ['Kata Sehari-hari', 'Collocation', 'Phrasal Verbs', 'Idiom',
                     'Sinonim & Antonim', 'Kosakata Akademik', 'Imbuhan & Keluarga Kata'],
    'Reading':      ['Cerita Pendek', 'Artikel & Berita', 'Pemahaman Bacaan',
                     'Teks Akademik', 'Membaca Cepat'],
    'Listening':    ['Percakapan Sehari-hari', 'Dikte Angka & Waktu', 'Aksen & Pelafalan',
                     'Lagu & Lirik', 'Podcast & Wawancara'],
    'Speaking':     ['Pelafalan', 'Percakapan Sehari-hari', 'Kelancaran', 'Presentasi',
                     'Debat', 'Wawancara'],
    'Writing':      ['Kalimat & Paragraf', 'Esai', 'Surat & Email', 'Cerita Naratif',
                     'Ejaan & Tanda Baca'],
    'Culture':      ['Kebiasaan & Etiket', 'Hari Besar & Perayaan', 'Sekolah di Luar Negeri',
                     'Film, Musik & Buku'],
    'Fun & Games':  ['Teka-teki & Kuis', 'Permainan Kata', 'Tantangan Harian', 'Komik & Humor'],
    'Tips Belajar': ['Rutinitas & Kebiasaan', 'Teknik Menghafal', 'Persiapan Ujian',
                     'Motivasi', 'Alat & Aplikasi'],
    'Umum':         ['Pengumuman', 'Serba-serbi'],
}
_KIND_EMOJI = {'artikel': '📖', 'video': '🎬', 'audio': '🎧', 'pdf': '📄'}


def _lib_model():
    return _models().get('reportcardapplibraryitem')


def _topic_model():
    return _models().get('reportcardapplibrarytopic')


def _topic_rows():
    """Semua topik terurut. Kembalikan [] kalau tabelnya belum dibuat."""
    T = _topic_model()
    if T is None:
        return []
    try:
        return list(T.objects.all().order_by('category_order', 'category', 'sort_order', 'name'))
    except Exception:
        return []


def _subcat_suggestions():
    """Saran sub-kategori per rak: yang SUDAH terdaftar di tabel topik lebih dulu
    (itulah yang tampil ke murid), disusul saran bawaan yang belum dipakai."""
    saran = {k: list(vs) for k, vs in LIBRARY_SUBCATEGORIES.items()}
    for t in _topic_rows():
        ada = saran.setdefault(t.category, [])
        if t.name in ada:
            ada.remove(t.name)
        ada.insert(0, t.name)
    return saran


def _daftar_topik(cat, nama, now, emoji=''):
    """Daftarkan topik baru kalau belum ada, ditaruh di urutan paling belakang
    rak itu. Dipakai otomatis saat guru mengetik topik baru di form konten."""
    T = _topic_model()
    if T is None or not cat or not nama:
        return
    try:
        if T.objects.filter(category=cat, name=nama).exists():
            return
        serak = list(T.objects.filter(category=cat))
        if serak:
            urut_rak = serak[0].category_order
            urut = max(t.sort_order for t in serak) + 10
        else:
            urut_rak = max((t.category_order for t in T.objects.all()), default=0) + 10
            urut = 10
        T.objects.create(category=cat, category_order=urut_rak, name=nama,
                         sort_order=urut, cover_emoji=emoji or '',
                         created_at=now, updated_at=now)
    except Exception:
        pass    # tabel topik belum ada / balapan simpan — konten tetap tersimpan


def _body_to_blocks(raw):
    """Format OFFICIAL body artikel = JSON blok (sama seperti materi). Fungsi ini
    menerima JSON blok langsung; kalau input bukan JSON, tiap paragraf (dipisah baris
    kosong) dijadikan blok 'paragraph'. TIDAK memakai konvensi markdown (##, -, ** dsb)
    — dilarang membuat format sendiri (lihat aturan konsistensi format)."""
    raw = (raw or '').strip()
    if not raw:
        return []
    try:
        data = json.loads(raw)
        if isinstance(data, list) and all(isinstance(b, dict) and b.get('type') for b in data):
            return data
    except Exception:
        pass
    return [{'type': 'paragraph', 'text': p.strip()}
            for p in raw.replace('\r\n', '\n').split('\n\n') if p.strip()]


BLOK_SAH = ('heading', 'subheading', 'paragraph', 'list', 'quote', 'question', 'image')


def _cek_blok_en(blok_id, blok_en):
    """Pastikan versi Inggris sebangun dengan versi Indonesia.

    Aturan yang sama dipakai /root/gh_terjemah.py: jumlah blok, urutan jenisnya,
    dan jumlah butir tiap list harus identik. Tanpa ini kedua bahasa tidak bisa
    diverifikasi otomatis, dan blok di luar 7 jenis resmi dibuang diam-diam oleh
    penampil LMS — isinya hilang tanpa galat.

    Mengembalikan daftar pesan galat; kosong berarti lolos.
    """
    galat = []
    liar = sorted({b.get('type') for b in blok_en if b.get('type') not in BLOK_SAH})
    if liar:
        galat.append('Jenis blok tidak sah: %s. Yang boleh cuma: %s.'
                     % (', '.join(liar), ', '.join(BLOK_SAH)))
    if len(blok_en) != len(blok_id):
        galat.append('Jumlah blok beda — Indonesia %d blok, Inggris %d blok.'
                     % (len(blok_id), len(blok_en)))
        return galat
    for i, (a, b) in enumerate(zip(blok_id, blok_en)):
        if a.get('type') != b.get('type'):
            galat.append('Blok ke-%d beda jenis — Indonesia "%s", Inggris "%s".'
                         % (i + 1, a.get('type'), b.get('type')))
        elif a.get('type') == 'list' and len(a.get('items') or []) != len(b.get('items') or []):
            galat.append('Blok ke-%d (list) beda jumlah butir — Indonesia %d, Inggris %d.'
                         % (i + 1, len(a.get('items') or []), len(b.get('items') or [])))
    return galat[:8]


def _lib_fill(L, obj, post, now):
    """Isi/simpan LibraryItem dari POST. obj=None → create, selain itu update."""
    kind = (post.get('kind') or 'artikel').strip().lower()
    if kind not in LIBRARY_KINDS:
        kind = 'artikel'
    # artikel → body = JSON blok (dari content_text); lainnya → body = deskripsi teks biasa
    raw = (post.get('content_text') or '').strip()
    body = json.dumps(_body_to_blocks(raw), ensure_ascii=False) if kind == 'artikel' else raw
    try:
        mins = int(post.get('reading_minutes') or 5)
    except (TypeError, ValueError):
        mins = 5
    try:
        sort_order = int(post.get('sort_order') or 0)
    except (TypeError, ValueError):
        sort_order = 0
    emoji = _KIND_EMOJI.get(kind, '📚')   # ikon otomatis mengikuti tipe konten
    status = 'published' if (post.get('status') or '').strip().lower() == 'published' else 'draft'
    # --- versi Inggris (opsional; kosong = LMS jatuh kembali ke teks Indonesia) ---
    raw_en = (post.get('content_text_en') or '').strip()
    judul_en = (post.get('title_en') or '').strip()
    ringkas_en = (post.get('summary_en') or '').strip()
    if kind == 'artikel' and raw_en:
        blok_en = _body_to_blocks(raw_en)
        galat = _cek_blok_en(_body_to_blocks(raw), blok_en)
        if galat:
            raise ValueError('Versi Inggris belum sebangun dengan versi Indonesia. '
                             + ' '.join(galat))
        if not judul_en:
            raise ValueError('Isi artikel versi Inggris sudah diisi, tapi Judul (EN) masih kosong.')
        body_en = json.dumps(blok_en, ensure_ascii=False)
    else:
        body_en = raw_en
    data = dict(
        kind=kind, category=(post.get('category') or 'Umum').strip() or 'Umum',
        subcategory=(post.get('subcategory') or '').strip(),
        title=(post.get('title') or '').strip(), summary=(post.get('summary') or '').strip(),
        body=body, media_url=(post.get('media_url') or '').strip(), cover_emoji=emoji,
        level=(post.get('level') or '').strip(), reading_minutes=mins,
        is_featured=1 if post.get('is_featured') else 0, status=status,
        sort_order=sort_order, updated_at=now,
        title_en=judul_en, summary_en=ringkas_en, body_en=body_en)
    was_published = bool(obj and obj.status == 'published')
    if obj is None:
        data['published_at'] = now if status == 'published' else None
        dibuat = L.objects.create(created_at=now, **data)
        _daftar_topik(data['category'], data['subcategory'], now, emoji)
        return dibuat
    # set published_at saat pertama kali dipublish
    if status == 'published' and not was_published and not obj.published_at:
        data['published_at'] = now
    for k, v in data.items():
        setattr(obj, k, v)
    obj.save()
    _daftar_topik(data['category'], data['subcategory'], now, emoji)
    return obj


@login_required
def library_board(request):
    L = _lib_model()
    if L is None:
        messages.error(request, 'Tabel perpustakaan belum ada. Jalankan DDL (bash /root/apply_library.sh) dulu.')
        return redirect('panel:dashboard')
    # Isi artikel tidak ditampilkan di papan → defer; cukup tahu ada/tidaknya versi Inggris.
    from django.db.models.functions import Length
    items = list(L.objects.defer('body', 'body_en').annotate(en_len=Length('body_en'))
                 .order_by('status', 'sort_order', '-updated_at'))
    pub = sum(1 for i in items if i.status == 'published')
    artikel = [i for i in items if i.kind == 'artikel']
    punya_en = sum(1 for i in artikel if i.en_len)
    q = request.GET.get('q','').strip()
    f = {k: (request.GET.get(k) or '').strip() for k in ('kind', 'kategori', 'status', 'unggulan', 'en')}
    def cocok(i):
        if q and q.casefold() not in (i.title+' '+(i.summary or '')+' '+(i.subcategory or '')).casefold():
            return False
        if f['kind'] and i.kind != f['kind']:
            return False
        if f['kategori'] and i.category != f['kategori']:
            return False
        if f['status'] and i.status != f['status']:
            return False
        if f['unggulan'] == '1' and not i.is_featured:
            return False
        if f['en'] == '0' and (i.kind != 'artikel' or i.en_len):
            return False
        return True
    visible_items = [i for i in items if cocok(i)]
    return render(request, 'panel/library_board.html', _paginated_ctx(request, {'items': 'page'},
        items=visible_items, search=q, pub=pub, total=len(items), kind_emoji=_KIND_EMOJI,
        punya_en=punya_en, total_artikel=len(artikel), active='library', f=f, jumlah_cocok=len(visible_items),
        kategori_list=sorted({i.category for i in items}), kind_list=sorted({i.kind for i in items}),
        n_unggulan=sum(1 for i in items if i.is_featured), filter_aktif=any(f.values()) or bool(q)))


@login_required
def library_featured(request, pk):
    """Tandai / lepas Unggulan (tampil di bagian atas halaman Pustaka LMS, maks 6 teratas)."""
    L = _lib_model()
    item = get_object_or_404(L, pk=pk)
    if request.method == 'POST':
        item.is_featured = 0 if item.is_featured else 1
        item.updated_at = timezone.now()
        item.save(update_fields=['is_featured', 'updated_at'])
        n = L.objects.filter(is_featured=1, status='published').count()
        if item.is_featured:
            pesan = f'"{item.title}" jadi Unggulan.'
            if item.status != 'published':
                pesan += ' Tampil di LMS setelah dipublish.'
            if n > 6:
                pesan += f' Ada {n} item unggulan tayang — LMS hanya menampilkan 6 teratas menurut urutan.'
            messages.success(request, pesan)
        else:
            messages.success(request, f'"{item.title}" tidak lagi Unggulan.')
    nxt = request.POST.get('next') or ''
    return redirect(nxt if nxt.startswith('/') and not nxt.startswith('//') else 'panel:library_board')


@login_required
def library_add(request):
    L = _lib_model()
    if L is None:
        raise Http404
    if request.method == 'POST':
        if not (request.POST.get('title') or '').strip():
            messages.error(request, 'Judul wajib diisi.')
        else:
            try:
                obj = _lib_fill(L, None, request.POST, timezone.now())
            except ValueError as e:
                messages.error(request, f'{e}')
            else:
                messages.success(request, f'"{obj.title}" disimpan ({obj.get_status_display() if hasattr(obj, "get_status_display") else obj.status}).')
                return redirect('panel:library_board')
    return render(request, 'panel/library_form.html', _ctx(
        item=None, kinds=LIBRARY_KINDS, categories=LIBRARY_CATEGORIES,
        subcategories=_subcat_suggestions(), mode='add'))


@login_required
def library_edit(request, pk):
    L = _lib_model()
    if L is None:
        raise Http404
    item = get_object_or_404(L, pk=pk)
    if request.method == 'POST':
        if not (request.POST.get('title') or '').strip():
            messages.error(request, 'Judul wajib diisi.')
        else:
            try:
                _lib_fill(L, item, request.POST, timezone.now())
            except ValueError as e:
                messages.error(request, f'{e}')
            else:
                messages.success(request, f'"{item.title}" diperbarui.')
                return redirect('panel:library_board')
    def _rapi(teks):
        try:
            return json.dumps(json.loads(teks), ensure_ascii=False, indent=2)
        except Exception:
            return teks or ''
    if item.kind == 'artikel':
        form_body = _rapi(item.body)
        form_body_en = _rapi(item.body_en)
    else:
        form_body = item.body or ''
        form_body_en = item.body_en or ''
    try:
        jml_blok = len(json.loads(item.body)) if item.kind == 'artikel' else 0
    except Exception:
        jml_blok = 0
    return render(request, 'panel/library_form.html', _ctx(
        item=item, form_body=form_body, form_body_en=form_body_en,
        jml_blok=jml_blok, kinds=LIBRARY_KINDS,
        categories=LIBRARY_CATEGORIES, subcategories=_subcat_suggestions(),
        mode='edit'))


@login_required
def library_publish(request, pk):
    """Toggle publish/draft cepat dari daftar."""
    L = _lib_model()
    if L is None:
        raise Http404
    item = get_object_or_404(L, pk=pk)
    if request.method == 'POST':
        now = timezone.now()
        if item.status == 'published':
            item.status = 'draft'
            item.updated_at = now
            item.save(update_fields=['status', 'updated_at'])
            messages.success(request, f'"{item.title}" ditarik jadi draft (tak tampil ke murid).')
        else:
            item.status = 'published'
            if not item.published_at:
                item.published_at = now
            item.updated_at = now
            item.save(update_fields=['status', 'published_at', 'updated_at'])
            messages.success(request, f'"{item.title}" dipublikasikan — tampil di Perpustakaan semua murid.')
    nxt = request.POST.get('next') or ''
    return redirect(nxt if nxt.startswith('/') and not nxt.startswith('//') else 'panel:library_board')


@login_required
def library_topics(request):
    """Susunan Pustaka: menata rak, topik, dan urutan tampilnya ke murid."""
    T = _topic_model()
    if T is None:
        messages.error(request, 'Tabel topik belum ada. Jalankan DDL (bash /root/apply_topik_pustaka.sh) dulu.')
        return redirect('panel:library_board')
    L = _lib_model()

    # jumlah konten per (rak, topik) — untuk menandai topik yang masih kosong
    isi, tayang = {}, {}
    if L is not None:
        for it in L.objects.all().only('category', 'subcategory', 'status'):
            kunci = (it.category, it.subcategory)
            isi[kunci] = isi.get(kunci, 0) + 1
            if it.status == 'published':
                tayang[kunci] = tayang.get(kunci, 0) + 1

    baris = _topic_rows()
    rak, urutan = [], {}
    for t in baris:
        if t.category not in urutan:
            urutan[t.category] = len(rak)
            rak.append({'nama': t.category, 'urut': t.category_order, 'topik': []})
        n_isi = isi.get((t.category, t.name), 0)
        n_tayang = tayang.get((t.category, t.name), 0)
        rak[urutan[t.category]]['topik'].append({
            'obj': t, 'isi': n_isi, 'tayang': n_tayang, 'draft': n_isi - n_tayang})

    # topik yang dipakai konten tapi belum terdaftar — supaya guru sadar & bisa menatanya
    terdaftar = {(t.category, t.name) for t in baris}
    liar = sorted({(c, s) for (c, s) in isi if s and (c, s) not in terdaftar})

    flat = [{'category':r['nama'],'order':r['urut'],'topic':t} for r in rak for t in r['topik']]
    context = _paginated_ctx(request, {'topic_rows':'page','liar':'unregistered_page'},
        topic_rows=flat, liar=liar, categories=LIBRARY_CATEGORIES, subcategories=LIBRARY_SUBCATEGORIES, active='library')
    grouped = {}
    for row in context['topic_rows']:
        grouped.setdefault(row['category'],{'nama':row['category'],'urut':row['order'],'topik':[]})['topik'].append(row['topic'])
    context['rak'] = list(grouped.values())
    return render(request, 'panel/library_topics.html', context)


@login_required
def library_topic_save(request):
    """Tambah topik baru, atau ubah satu topik (nama/urutan/emoji)."""
    T = _topic_model()
    if T is None:
        raise Http404
    if request.method != 'POST':
        return redirect('panel:library_topics')
    now = timezone.now()
    cat = (request.POST.get('category') or '').strip()
    nama = (request.POST.get('name') or '').strip()
    emoji = (request.POST.get('cover_emoji') or '').strip()
    try:
        urut = int(request.POST.get('sort_order') or 0)
    except (TypeError, ValueError):
        urut = 0
    if not cat or not nama:
        messages.error(request, 'Rak dan nama topik wajib diisi.')
        return redirect('panel:library_topics')

    pk = request.POST.get('pk')
    bentrok = T.objects.filter(category=cat, name=nama)
    if pk:
        obj = get_object_or_404(T, pk=pk)
        if bentrok.exclude(pk=obj.pk).exists():
            messages.error(request, f'Topik "{nama}" sudah ada di rak {cat}.')
            return redirect('panel:library_topics')
        lama_nama, lama_cat = obj.name, obj.category
        obj.category, obj.name, obj.sort_order = cat, nama, urut
        obj.cover_emoji, obj.updated_at = emoji, now
        obj.save()
        # ikutkan konten yang memakai nama lama supaya tidak jadi yatim
        L = _lib_model()
        if L is not None and (lama_nama, lama_cat) != (nama, cat):
            n = L.objects.filter(category=lama_cat, subcategory=lama_nama).update(
                category=cat, subcategory=nama, updated_at=now)
            if n:
                messages.info(request, f'{n} konten ikut dipindah ke "{cat} > {nama}".')
        messages.success(request, f'Topik "{nama}" diperbarui.')
    else:
        if bentrok.exists():
            messages.error(request, f'Topik "{nama}" sudah ada di rak {cat}.')
            return redirect('panel:library_topics')
        serak = list(T.objects.filter(category=cat))
        urut_rak = serak[0].category_order if serak else (
            max((t.category_order for t in T.objects.all()), default=0) + 10)
        if not urut:
            urut = (max((t.sort_order for t in serak), default=0) + 10) if serak else 10
        T.objects.create(category=cat, category_order=urut_rak, name=nama, sort_order=urut,
                         cover_emoji=emoji, created_at=now, updated_at=now)
        messages.success(request, f'Topik "{cat} > {nama}" ditambahkan. Isinya boleh menyusul.')
    return redirect('panel:library_topics')


@login_required
def library_topic_reorder(request):
    """Simpan semua urutan sekaligus: urutan rak + urutan topik di tiap rak."""
    T = _topic_model()
    if T is None:
        raise Http404
    if request.method != 'POST':
        return redirect('panel:library_topics')
    now = timezone.now()
    for kunci, nilai in request.POST.items():
        if kunci.startswith('rak_'):
            try:
                T.objects.filter(category=kunci[4:]).update(
                    category_order=int(nilai), updated_at=now)
            except (TypeError, ValueError):
                pass
    diubah = 0
    for kunci, nilai in request.POST.items():
        if kunci.startswith('topik_'):
            try:
                diubah += T.objects.filter(pk=int(kunci[6:])).update(
                    sort_order=int(nilai), updated_at=now)
            except (TypeError, ValueError):
                pass
    messages.success(request, f'Urutan disimpan ({diubah} topik).')
    return redirect('panel:library_topics')


@login_required
def library_topic_delete(request, pk):
    """Hapus baris topik. Konten TIDAK ikut terhapus — hanya kehilangan
    tempatnya di susunan, lalu tampil di urutan belakang rak."""
    T = _topic_model()
    if T is None:
        raise Http404
    obj = get_object_or_404(T, pk=pk)
    if request.method == 'POST':
        L = _lib_model()
        sisa = L.objects.filter(category=obj.category, subcategory=obj.name).count() if L else 0
        nama = f'{obj.category} > {obj.name}'
        obj.delete()
        if sisa:
            messages.warning(request, f'Topik "{nama}" dihapus dari susunan. {sisa} konten masih memakai nama itu dan kini tampil di urutan belakang rak.')
        else:
            messages.success(request, f'Topik "{nama}" dihapus.')
    return redirect('panel:library_topics')


@login_required
def library_delete(request, pk):
    L = _lib_model()
    if L is None:
        raise Http404
    item = get_object_or_404(L, pk=pk)
    if request.method == 'POST':
        name = item.title
        item.delete()   # aman: tabel perpustakaan berdiri sendiri
        messages.success(request, f'"{name}" dihapus dari perpustakaan.')
    return redirect('panel:library_board')


# ===================================================================
#  GAMBAR PAKET — 1 gambar opsional per halaman quiz/essay (JSON "gambar").
#  Upload → diteruskan panel ke endpoint LMS (token) → file di storage
#  Hostinger → URL Hostinger ditulis ke JSON. NOL path lokal.
# ===================================================================
def _paket_pages(a):
    try:
        pages = json.loads(a.brief or '[]')
        return pages if isinstance(pages, list) else []
    except Exception:
        return []


@login_required
def paket_images(request, pk):
    IA = _models()['reportcardappindividualassignment']
    a = get_object_or_404(visible_queryset(IA.objects.all()), pk=pk, assignment_type='paket')
    rows = []
    for i, p in enumerate(_paket_pages(a)):
        if not isinstance(p, dict):
            continue
        t = p.get('type', 'essay')
        label = p.get('soal') or p.get('perintah') or p.get('indo') or f'Halaman {i + 1}'
        rows.append({'i': i, 'type': t, 'can_image': t in PAKET_IMAGE_TYPES,
                     'label': label, 'gambar': p.get('gambar', '')})
    return render(request, 'panel/paket_images.html', _ctx(
        a=a, rows=rows, has_token=bool(os.environ.get('GH_PAKET_UPLOAD_TOKEN', '')),
        title='Kelola Gambar Paket'))


@login_required
def paket_image_upload(request, pk):
    IA = _models()['reportcardappindividualassignment']
    a = get_object_or_404(visible_queryset(IA.objects.all()), pk=pk, assignment_type='paket')
    if request.method != 'POST':
        return JsonResponse({'error': 'POST only'}, status=405)
    try:
        idx = int(request.POST.get('page'))
    except (TypeError, ValueError):
        return JsonResponse({'error': 'halaman tidak valid'}, status=400)
    f = request.FILES.get('gambar')
    if not f:
        return JsonResponse({'error': 'tidak ada file'}, status=400)
    if f.size > 4 * 1024 * 1024:
        return JsonResponse({'error': 'ukuran maksimal 4 MB'}, status=400)
    ctype = f.content_type or ''
    if not ctype.startswith('image/'):
        return JsonResponse({'error': 'file harus gambar'}, status=400)
    pages = _paket_pages(a)
    if not (0 <= idx < len(pages)) or not isinstance(pages[idx], dict):
        return JsonResponse({'error': 'halaman tidak ditemukan'}, status=400)
    if pages[idx].get('type') not in PAKET_IMAGE_TYPES:
        return JsonResponse({'error': 'hanya halaman quiz/essay yang boleh bergambar'}, status=400)
    token = os.environ.get('GH_PAKET_UPLOAD_TOKEN', '')
    if not token:
        return JsonResponse({'error': 'GH_PAKET_UPLOAD_TOKEN belum diset di panel'}, status=500)
    try:
        code, resp = _post_multipart(
            PAKET_UPLOAD_ENDPOINT,
            [('gambar', f.name or 'gambar', ctype, f.read())],
            headers={'X-Upload-Token': token})
    except Exception as e:
        return JsonResponse({'error': f'gagal kirim ke Hostinger: {e}'}, status=502)
    if code != 200:
        return JsonResponse({'error': f'LMS menolak (HTTP {code})'}, status=502)
    try:
        url = json.loads(resp).get('url')
    except Exception:
        url = None
    if not url:
        return JsonResponse({'error': 'respons LMS tidak berisi url'}, status=502)
    # maks 1 gambar/halaman → set (mengganti yang lama kalau ada)
    pages[idx]['gambar'] = url
    a.brief = json.dumps(pages, ensure_ascii=False)
    a.updated_at = timezone.now()
    a.save(update_fields=['brief', 'updated_at'])
    return JsonResponse({'ok': True, 'url': url})


@login_required
def paket_image_remove(request, pk):
    IA = _models()['reportcardappindividualassignment']
    a = get_object_or_404(visible_queryset(IA.objects.all()), pk=pk, assignment_type='paket')
    if request.method != 'POST':
        return JsonResponse({'error': 'POST only'}, status=405)
    try:
        idx = int(request.POST.get('page'))
    except (TypeError, ValueError):
        return JsonResponse({'error': 'halaman tidak valid'}, status=400)
    pages = _paket_pages(a)
    if 0 <= idx < len(pages) and isinstance(pages[idx], dict) and 'gambar' in pages[idx]:
        pages[idx].pop('gambar', None)
        a.brief = json.dumps(pages, ensure_ascii=False)
        a.updated_at = timezone.now()
        a.save(update_fields=['brief', 'updated_at'])
    return JsonResponse({'ok': True})


@login_required
def materi_image_upload(request):
    """Upload 1 gambar MATERI ke storage Hostinger (folder materi/) → balikan URL.
    Dipakai widget di form materi/artikel untuk disisipkan sbg blok JSON
    {"type":"image","url":"<url hostinger>"} pada posisi yang diinginkan guru.
    File murni di Hostinger — nol path lokal."""
    if request.method != 'POST':
        return JsonResponse({'error': 'POST only'}, status=405)
    f = request.FILES.get('gambar')
    if not f:
        return JsonResponse({'error': 'tidak ada file'}, status=400)
    if f.size > 4 * 1024 * 1024:
        return JsonResponse({'error': 'ukuran maksimal 4 MB'}, status=400)
    ctype = f.content_type or ''
    if not ctype.startswith('image/'):
        return JsonResponse({'error': 'file harus gambar'}, status=400)
    token = os.environ.get('GH_PAKET_UPLOAD_TOKEN', '')
    if not token:
        return JsonResponse({'error': 'GH_PAKET_UPLOAD_TOKEN belum diset di panel'}, status=500)
    try:
        code, resp = _post_multipart(
            PAKET_UPLOAD_ENDPOINT,
            [('gambar', f.name or 'gambar', ctype, f.read())],
            fields={'folder': 'materi'},
            headers={'X-Upload-Token': token})
    except Exception as e:
        return JsonResponse({'error': f'gagal kirim ke Hostinger: {e}'}, status=502)
    if code != 200:
        return JsonResponse({'error': f'LMS menolak (HTTP {code})'}, status=502)
    try:
        url = json.loads(resp).get('url')
    except Exception:
        url = None
    if not url:
        return JsonResponse({'error': 'respons LMS tidak berisi url'}, status=502)
    return JsonResponse({'ok': True, 'url': url,
                         'block': {'type': 'image', 'url': url, 'caption': ''}})


# =============================================================================
# Live Assignment — tugas yang tayang HANYA selama guru membukanya
# =============================================================================
# Sasaran tugas tidak diatur di sini: satu baris tugas sudah punya student_id
# (privat, satu murid) ATAU class_group_id (kelompok, seluruh anggotanya).
# Kelompok memang tidak bisa dipilih per anak — itu aturan lama yang dipakai
# ulang, bukan sesuatu yang ditambahkan fitur ini.

def _asg_model():
    return _models().get('reportcardappindividualassignment')


def _sub_model():
    return _models().get('submissions')


def _live_punya_kolom():
    """Kolom live sudah ada di basis data atau belum (DDL dijalankan terpisah)."""
    A = _asg_model()
    if A is None:
        return False
    return 'is_live' in {f.name for f in A._meta.get_fields()}


def _nama_sasaran(a, kelompok_map, murid_map):
    """Label sasaran: nama kelas untuk tugas kelompok, nama murid untuk privat."""
    if a.class_group_id:
        k = kelompok_map.get(a.class_group_id)
        return ('Kelas ' + k.name) if k else f'Kelas #{a.class_group_id}'
    m = murid_map.get(a.student_id)
    return m.nama_lengkap if m else f'Murid #{a.student_id}'


@login_required
def live_board(request):
    """Daftar tugas: yang sedang live di atas, sisanya bisa dijadikan live."""
    A = _asg_model()
    if A is None or not _live_punya_kolom():
        messages.error(request, 'Kolom Live Assignment belum ada. Jalankan dulu: bash /root/apply_live_assignment_1.sh')
        return redirect('panel:dashboard')

    ms = _models()
    Kelompok = ms.get('reportcardappclassgroup')
    Student = ms.get('reportcardappstudent')
    kelompok_map = {k.pk: k for k in Kelompok.objects.all()} if Kelompok else {}
    murid_map = {m.pk: m for m in active_students().all()} if Student else {}

    semua = list(visible_queryset(A.objects.all()).order_by('-is_live', '-id'))
    Sub = _sub_model()

    baris = []
    for a in semua:
        jml_jawaban = visible_queryset(Sub.objects.all()).filter(assignment_id=a.pk).count() if Sub else 0
        baris.append({
            'obj': a,
            'sasaran': _nama_sasaran(a, kelompok_map, murid_map),
            'kelompok': bool(a.class_group_id),
            'terbuka': a.is_live and a.live_state == 'open',
            'jawaban': jml_jawaban,
        })

    live = [b for b in baris if b['obj'].is_live]
    lain = [b for b in baris if not b['obj'].is_live]
    return render(request, 'panel/live_board.html', _paginated_ctx(request, {'live': 'live_page', 'lain': 'other_page'}, 
        live=live, lain=lain, terbuka=sum(1 for b in live if b['terbuka']), active='live'))


@login_required
def live_mark(request, pk):
    """Jadikan sebuah tugas biasa menjadi tugas Live, atau kembalikan lagi."""
    A = _asg_model()
    if A is None or not _live_punya_kolom():
        raise Http404
    a = get_object_or_404(visible_queryset(A.objects.all()), pk=pk)
    if request.method != 'POST':
        return redirect('panel:live_board')

    if a.is_live:
        # dikembalikan jadi tugas biasa — pastikan tidak tertinggal dalam keadaan terbuka
        a.is_live = False
        a.live_state = 'closed'
        a.save(update_fields=['is_live', 'live_state'])
        messages.success(request, f'"{a.title}" kembali menjadi tugas biasa.')
    else:
        a.is_live = True
        a.live_state = 'closed'   # sengaja: jadi Live dulu, dibuka belakangan
        a.save(update_fields=['is_live', 'live_state'])
        messages.success(request, f'"{a.title}" ditandai sebagai Live Assignment. Belum tayang sampai dibuka.')
    return redirect('panel:live_board')


@login_required
def live_open(request, pk):
    """Buka sesi: mulai detik ini tugas tayang di LMS murid sasaran."""
    A = _asg_model()
    if A is None or not _live_punya_kolom():
        raise Http404
    a = get_object_or_404(visible_queryset(A.objects.all()), pk=pk)
    if request.method != 'POST':
        return redirect('panel:live_board')

    a.is_live = True
    a.live_state = 'open'
    a.live_opened_at = timezone.now()
    a.save(update_fields=['is_live', 'live_state', 'live_opened_at'])
    messages.success(request, f'Sesi "{a.title}" DIBUKA. Tugasnya sekarang tayang di LMS murid sasaran.')
    return redirect('panel:live_board')


@login_required
def live_close(request, pk):
    """
    Tutup sesi. Dua hal terjadi sekaligus:
      1. tugasnya hilang dari LMS murid
      2. seluruh jawaban sesi ini dikunci (locked_at) — sesudah ini murid
         tidak bisa membacanya lagi lewat jalur mana pun, hanya guru yang bisa
    """
    A = _asg_model()
    if A is None or not _live_punya_kolom():
        raise Http404
    a = get_object_or_404(visible_queryset(A.objects.all()), pk=pk)
    if request.method != 'POST':
        return redirect('panel:live_board')

    sekarang = timezone.now()
    a.live_state = 'closed'
    a.live_closed_at = sekarang
    a.save(update_fields=['live_state', 'live_closed_at'])

    dikunci = 0
    Sub = _sub_model()
    if Sub is not None:
        dikunci = visible_queryset(Sub.objects.all()).filter(assignment_id=a.pk, locked_at__isnull=True).update(locked_at=sekarang)

    messages.success(
        request,
        f'Sesi "{a.title}" DITUTUP. {dikunci} jawaban dikunci sebagai histori — '
        f'murid tidak bisa membukanya lagi, isinya hanya terbaca di panel.')
    return redirect('panel:live_board')


def _live_sasaran(a):
    """Daftar akun LMS yang menerima tugas ini, dalam urutan nama.

    Mengikuti aturan lama: tugas kelompok menjangkau SELURUH anggota kelasnya,
    tugas privat hanya satu murid. Tidak ada jalan memilih sebagian anggota.
    """
    ms = _models()
    Users, Student = ms.get('users'), ms.get('reportcardappstudent')
    if Users is None:
        return []
    if a.class_group_id:
        sid = list(active_students().filter(class_group_id=a.class_group_id)
                   .values_list('id', flat=True)) if Student else []
        qs = active_users().filter(backend_student_id__in=sid)
    else:
        qs = active_users().filter(backend_student_id=a.student_id)
    return list(qs.order_by('name'))


def _ringkas_jawaban(teks, batas=140):
    """Ubah isi jawaban jadi satu baris pendek untuk ditengok guru."""
    if not teks:
        return ''
    try:
        data = json.loads(teks)
    except (ValueError, TypeError):
        return teks[:batas]
    if isinstance(data, dict):
        bagian = []
        for k, v in data.items():
            if k == '_slide' or v in (None, ''):
                continue
            bagian.append(f'{k}. {v}')
        teks = ' · '.join(bagian)
    elif isinstance(data, list):
        teks = ' · '.join(str(x) for x in data if x not in (None, ''))
    else:
        teks = str(data)
    return teks[:batas]


def _jam(dt):
    """Jam saja. Kolom submissions bertipe TIMESTAMP dan bisa datang tanpa
    zona waktu, sedangkan kolom Django bawa zona — keduanya harus jalan."""
    if not dt:
        return ''
    try:
        if timezone.is_naive(dt):
            return dt.strftime('%H:%M:%S')
        return timezone.localtime(dt).strftime('%H:%M:%S')
    except (ValueError, TypeError):
        return ''


def _live_keadaan(a):
    """Keadaan tiap murid sasaran: belum mulai / sedang mengerjakan / sudah kumpul."""
    Sub = _sub_model()
    murid = _live_sasaran(a)
    jawaban = {}
    if Sub is not None:
        for s in visible_queryset(Sub.objects.all()).filter(assignment_id=a.pk):
            jawaban[s.user_id] = s

    baris, n_mulai, n_kumpul = [], 0, 0
    for u in murid:
        s = jawaban.get(u.pk)
        if s is None:
            keadaan, sejak = 'belum', None
        elif s.submitted_at:
            keadaan, sejak = 'kumpul', s.submitted_at
            n_kumpul += 1
        else:
            keadaan, sejak = 'kerja', s.updated_at
            n_mulai += 1
        baris.append({
            'nama': u.nickname or u.name,
            'keadaan': keadaan,
            'sejak': _jam(sejak),
            'isi': _ringkas_jawaban(s.response if s else ''),
            'terkunci': bool(s and s.locked_at),
        })
    return baris, n_mulai, n_kumpul


@login_required
def live_monitor(request, pk):
    """Layar pantau: siapa sudah mulai, siapa sudah kumpul, dan isinya apa."""
    A = _asg_model()
    if A is None or not _live_punya_kolom():
        raise Http404
    a = get_object_or_404(visible_queryset(A.objects.all()), pk=pk)
    baris, n_mulai, n_kumpul = _live_keadaan(a)
    return render(request, 'panel/live_monitor.html', _paginated_ctx(request, {'baris': 'page'}, 
        a=a, participant_total=len(baris), baris=baris, n_mulai=n_mulai, n_kumpul=n_kumpul,
        terbuka=(a.is_live and a.live_state == 'open'), active='live'))


@login_required
def live_monitor_data(request, pk):
    """Data yang sama dalam bentuk JSON — dipanggil berulang oleh layar pantau.

    Hostinger tidak mendukung websocket, jadi "langsung"-nya dikerjakan dengan
    menanyakan ulang tiap beberapa detik. Untuk jumlah murid Grovehill sekarang
    bebannya tidak terasa.
    """
    A = _asg_model()
    if A is None or not _live_punya_kolom():
        raise Http404
    a = get_object_or_404(visible_queryset(A.objects.all()), pk=pk)
    baris, n_mulai, n_kumpul = _live_keadaan(a)
    total = len(baris)
    page = Paginator(baris, 12).get_page(request.GET.get('page'))
    return JsonResponse({
        'terbuka': bool(a.is_live and a.live_state == 'open'),
        'mulai': n_mulai, 'kumpul': n_kumpul, 'total': total,
        'baris': list(page),
        'jam': _jam(timezone.now()),
    })


# ---------------------------------------------------------------------------
# Hasil Live Quiz — kuis interaktif (blok "quiz") di halaman sesi LMS.
# Murid mengirim jawaban ke Laravel (POST /portal/sessions/{n}/quiz) → tabel
# report_card_app_quizresult. Halaman ini hanya MEMBACA: siapa sudah/belum ikut.
# ---------------------------------------------------------------------------
def _quiz_table_ready():
    from django.db import connection
    with connection.cursor() as c:
        c.execute("SHOW TABLES LIKE 'report_card_app_quizresult'")
        return c.fetchone() is not None


@login_required
def quiz_results(request):
    from django.db import connection
    LS = _ls_model()
    ms = _models()
    Student = ms['reportcardappstudent']
    Users = ms['users']
    CG = ms.get('reportcardappclassgroup')
    groups = {g.id: g.name for g in CG.objects.all()} if CG else {}
    ready = _quiz_table_ready()

    kuis = []
    for s in visible_queryset(LS.objects.all()).filter(materi__contains='"quiz"').order_by('-tanggal', '-id'):
        try:
            blocks = json.loads(s.materi or '[]')
        except ValueError:
            continue
        if not isinstance(blocks, list):
            continue
        if s.class_group_id:
            murid = list(active_students().filter(class_group_id=s.class_group_id).order_by('panggilan', 'nama_lengkap'))
            sasaran = 'Kelas ' + groups.get(s.class_group_id, f'#{s.class_group_id}')
        else:
            murid = list(active_students().filter(id=s.student_id))
            sasaran = murid[0].nama_lengkap if murid else f'Murid #{s.student_id}'
        akun = {u.backend_student_id: u for u in active_users().filter(backend_student_id__in=[m.id for m in murid])}
        for qi, b in enumerate(blocks):
            if not (isinstance(b, dict) and b.get('type') == 'quiz'):
                continue
            total = len([it for it in b.get('items') or [] if isinstance(it, dict) and it.get('q')])
            hasil = {}
            if ready:
                with connection.cursor() as c:
                    c.execute('SELECT user_id, score, best_score, attempts, first_submitted_at, last_submitted_at '
                              'FROM report_card_app_quizresult WHERE session_id=%s AND quiz_index=%s', [s.id, qi])
                    for uid, sc, best, att, first, last in c.fetchall():
                        hasil[uid] = dict(score=sc, best=best, attempts=att, first=first, last=last)
            baris = []
            for m in murid:
                u = akun.get(m.id)
                h = hasil.get(u.id) if u else None
                baris.append(dict(nama=m.panggilan or m.nama_lengkap, lengkap=m.nama_lengkap, h=h,
                                  pct=(round(h['best'] * 100 / total) if h and total else None)))
            baris.sort(key=lambda r: (r['h'] is None, -(r['h']['best'] if r['h'] else 0), r['nama'].lower()))
            sudah = [r for r in baris if r['h']]
            rata = round(sum(r['h']['best'] for r in sudah) / len(sudah), 1) if sudah else None
            kuis.append(dict(session=s, judul=b.get('title') or 'Kuis', total=total, sasaran=sasaran,
                             baris=baris, n_sudah=len(sudah), n_murid=len(baris), n_belum=len(baris) - len(sudah), rata=rata))
    return render(request, 'panel/quiz_results.html', _ctx(kuis=kuis, ready=ready, title='Hasil Live Quiz'))
