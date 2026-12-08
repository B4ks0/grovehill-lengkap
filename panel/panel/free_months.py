"""Explicit learner waivers, stored per month and shared by every billing reader."""
from calendar import monthrange
from datetime import date
from django import forms
from django.contrib import messages
from django.contrib.admin.views.decorators import staff_member_required
from django.core.exceptions import ValidationError
from django.db import transaction, IntegrityError
from django.db.models import Case, When, Value, CharField, OuterRef, Exists, Q
from django.shortcuts import get_object_or_404, redirect, render
from django.utils import timezone
from .models import ClassroomFreeMonth, ReportCardAppStudent as Student, ReportCardAppClassgroup as CG, ReportCardAppPayment as Pay
from .student_visibility import active_students, visible_queryset

BULAN = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli',
         'Agustus', 'September', 'Oktober', 'November', 'Desember']


def month_choices():
    today = timezone.now().date().replace(day=1)
    next_month = date(today.year + (today.month == 12), today.month % 12 + 1, 1)
    return [(d.isoformat(), month_label(d)) for d in (today, next_month)]


def month_label(value):
    return f'{BULAN[value.month - 1]} {value.year}'


def month_end(value):
    return value.replace(day=monthrange(value.year, value.month)[1])


def eligible_students():
    return active_students().filter(Q(program='privat') | Q(program='classroom', class_group_id__in=
        CG.objects.filter(billing_mode='per_murid', is_active=1).values('pk'))).order_by('nama_lengkap')


def validate_free_month(obj):
    """One child/month, current or next only; paid money can never be waived."""
    if not obj.student_id or not obj.period_start:
        return
    old = ClassroomFreeMonth.objects.filter(pk=obj.pk).first() if obj.pk else None
    if old and obj.student_id != old.student_id:
        raise ValidationError({'student': 'Pelajar pada konfigurasi ini tidak dapat diganti. Buat pengaturan untuk pelajar lainnya.'})
    today = timezone.now().date().replace(day=1)
    if old and old.period_start < today:
        if (obj.student_id, obj.period_start, obj.enabled) != (old.student_id, old.period_start, old.enabled):
            raise ValidationError('Bulan yang sudah lewat hanya dapat diedit catatannya. Riwayat gratis tetap disimpan.')
        return
    allowed = {date.fromisoformat(key) for key, _label in month_choices()}
    if obj.period_start not in allowed:
        raise ValidationError({'period_start': 'Pilih bulan berjalan atau bulan depan.'})
    if not eligible_students().filter(pk=obj.student_id).exists():
        raise ValidationError({'student': 'Pilih pelajar aktif Privat atau Classroom yang ditagih per anak.'})
    if obj.enabled and ClassroomFreeMonth.objects.filter(student_id=obj.student_id, enabled=True).exclude(pk=obj.pk).count() >= 2:
        raise ValidationError('Maksimal dua bulan gratis per anak, termasuk bulan gratis yang sudah dijalani.')
    if obj.enabled and Pay.objects.filter(student_id=obj.student_id, tahun=obj.period_start.year,
            bulan=BULAN[obj.period_start.month - 1]).filter(Q(status='lunas') | Q(jumlah_dibayar__gt=0)).exists():
        raise ValidationError('Bulan ini sudah lunas atau sudah menerima pembayaran. Pilih bulan lainnya.')


def free_ids(year, month):
    return set(ClassroomFreeMonth.objects.filter(enabled=True, period_start=date(year, month, 1))
               .values_list('student_id', flat=True))


def is_free(student_id, year, month):
    return ClassroomFreeMonth.objects.filter(student_id=student_id, enabled=True,
                                             period_start=date(year, month, 1)).exists()


def legacy_chargeable_payments(qs=None):
    qs = Pay.objects.all() if qs is None else qs
    label = Case(*[When(period_start__month=i + 1, then=Value(name)) for i, name in enumerate(BULAN)], output_field=CharField())
    free = ClassroomFreeMonth.objects.filter(enabled=True, student_id=OuterRef('student_id'),
        period_start__year=OuterRef('tahun')).annotate(month_name=label).filter(month_name=OuterRef('bulan'))
    # Also keep actual paid money visible if a record is changed outside these forms.
    return qs.filter(Q(status='lunas') | Q(jumlah_dibayar__gt=0) | ~Exists(free))


def legacy_payment_exclusion_sql(alias='p'):
    names = ','.join("'" + name + "'" for name in BULAN)
    return (f"({alias}.status='lunas' OR COALESCE({alias}.jumlah_dibayar,0)>0 OR NOT EXISTS "
            f"(SELECT 1 FROM report_card_app_classroomfreemonth f WHERE f.enabled=1 "
            f"AND f.student_id={alias}.student_id AND YEAR(f.period_start)={alias}.tahun "
            f"AND ELT(MONTH(f.period_start),{names})={alias}.bulan))")


def legacy_validate_payment_form(form, data):
    student, year, month = data.get('student'), data.get('tahun'), data.get('bulan')
    if student:
        from django.db import connection
        if connection.in_atomic_block:
            Student.objects.select_for_update().filter(pk=student.pk).first()
    if student and year and month in BULAN and is_free(student.pk, year, BULAN.index(month) + 1):
        form.add_error(None, f'{month} {year} sedang gratis. Batalkan mode gratis bulan tersebut sebelum membuat atau mengubah tagihan.')


class StudentChoice(forms.ModelChoiceField):
    def label_from_instance(self, obj):
        return obj.nama_lengkap


def style_form(form):
    for field in form.fields.values():
        if isinstance(field.widget, forms.CheckboxSelectMultiple):
            field.widget.attrs['class'] = 'form-check-input m-0'
            continue
        field.widget.attrs['class'] = 'form-select' if isinstance(field.widget, forms.Select) else 'form-control'


class FreeMonthForm(forms.ModelForm):
    student = StudentChoice(label='Pelajar', queryset=eligible_students())
    period_start = forms.TypedChoiceField(label='Bulan', coerce=date.fromisoformat)
    enabled = forms.TypedChoiceField(label='Mode', choices=[('1','Gratis'),('0','Bayar normal')], coerce=lambda x: x == '1')

    class Meta:
        model = ClassroomFreeMonth
        fields = ('student','period_start','enabled','note')
        widgets = {'note': forms.Textarea(attrs={'rows':2,'maxlength':500})}

    def __init__(self, *args, **kwargs):
        super().__init__(*args, **kwargs)
        self.fields['period_start'].choices = month_choices()
        self.initial['enabled'] = '1' if self.instance.enabled else '0'
        if self.instance.pk:
            self.initial['period_start'] = self.instance.period_start.isoformat()
            self.fields['student'].disabled = True
            self.fields['student'].queryset = active_students().filter(pk=self.instance.student_id)
            if self.instance.period_start < timezone.now().date().replace(day=1):
                self.fields['period_start'].choices = [(self.instance.period_start.isoformat(), month_label(self.instance.period_start))]
                for name in ('student','period_start','enabled'):
                    self.fields[name].disabled = True
                self.fields['note'].help_text = 'Bulan ini sudah lewat. Hanya catatannya yang dapat diubah.'
        style_form(self)

    def clean(self):
        data = super().clean()
        from django.db import connection
        if data.get('student') and connection.in_atomic_block:
            Student.objects.select_for_update().get(pk=data['student'].pk)
        return data


class FreeMonthsAddForm(forms.Form):
    student = StudentChoice(label='Pelajar classroom', queryset=eligible_students())
    months = forms.MultipleChoiceField(label='Bulan gratis', widget=forms.CheckboxSelectMultiple)
    note = forms.CharField(label='Catatan (opsional)', required=False, max_length=500,
                          widget=forms.Textarea(attrs={'rows':2,'maxlength':500}))

    def __init__(self, *args, **kwargs):
        group_id = kwargs.pop('group_id', None)
        super().__init__(*args, **kwargs)
        self.fields['months'].choices = month_choices()
        if group_id:
            self.fields['student'].queryset = eligible_students().filter(class_group_id=group_id)
        style_form(self)

    def clean(self):
        data = super().clean()
        student = data.get('student')
        if student and ClassroomFreeMonth.objects.filter(student=student, enabled=True).count() + len(set(data.get('months') or [])) > 2:
            self.add_error('months', 'Maksimal dua bulan gratis per anak, termasuk bulan gratis yang sudah dijalani.')
        for month in set(data.get('months') or []):
            period = date.fromisoformat(month)
            if student:
                if ClassroomFreeMonth.objects.filter(student=student, period_start=period).exists():
                    self.add_error('months', f'{month_label(period)} sudah dikonfigurasi. Gunakan Edit untuk mengubahnya.')
                try:
                    validate_free_month(ClassroomFreeMonth(student=student, period_start=period, enabled=True))
                except ValidationError as error:
                    self.add_error(None, error)
        return data


def picker_rows(students):
    """Read availability in bulk; the browser receives no payment amounts or emails."""
    students = list(students)
    ids = [student.pk for student in students]
    eligible = set(eligible_students().filter(pk__in=ids).values_list('pk', flat=True))
    groups = {group.pk: group for group in CG.objects.all()}
    periods = [date.fromisoformat(key) for key, _label in month_choices()]
    payment_filter = Q()
    for period in periods:
        payment_filter |= Q(tahun=period.year, bulan=BULAN[period.month - 1])
    paid = {}
    for payment in Pay.objects.filter(payment_filter, student_id__in=ids).filter(Q(status='lunas') | Q(jumlah_dibayar__gt=0)):
        paid.setdefault(payment.student_id, []).append(date(payment.tahun, next(i + 1 for i, name in enumerate(BULAN) if name.casefold() == payment.bulan.casefold()), 1).isoformat())
    free = {}
    for record in ClassroomFreeMonth.objects.filter(student_id__in=ids, enabled=True):
        free.setdefault(record.student_id, []).append(record.period_start.isoformat())
    rows = []
    for student in students:
        group = groups.get(student.class_group_id)
        reason = ''
        if student.pk not in eligible:
            reason = 'Dibiayai mitra; tagihan bukan per anak.' if group and group.billing_mode == 'lembaga' else 'Belum berada dalam kelas aktif yang ditagih per anak.'
        rows.append({'id':str(student.pk), 'name':student.nama_lengkap, 'program':student.program,
            'group':str(student.class_group_id or ''), 'group_name':group.name if group else 'Belum masuk kelas',
            'eligible':student.pk in eligible, 'reason':reason, 'paid':paid.get(student.pk, []),
            'free':free.get(student.pk, [])})
    return rows


def batch_issues(row, periods):
    if not row['eligible']:
        return [row['reason']]
    issues = []
    for period in periods:
        if period in row['paid']:
            issues.append(f'{month_label(date.fromisoformat(period))}: sudah lunas atau menerima pembayaran.')
    if len(set(row['free']) | set(periods)) > 2:
        issues.append('Maksimal dua bulan gratis per anak, termasuk yang sudah dijalani.')
    return issues


class StudentMultipleChoice(forms.ModelMultipleChoiceField):
    def label_from_instance(self, obj):
        return obj.nama_lengkap


class FreeMonthsBulkForm(forms.Form):
    program = forms.ChoiceField(label='Program', choices=[('', 'Pilih program'), ('classroom','Classroom'), ('privat','Privat')])
    cg = forms.ChoiceField(label='Kelas', required=False)
    students = StudentMultipleChoice(label='Pelajar', queryset=eligible_students(), widget=forms.CheckboxSelectMultiple,
        error_messages={'required':'Centang sedikitnya satu pelajar.',
            'invalid_choice':'Pilihan pelajar tidak sesuai dengan program atau sudah nonaktif.'})
    months = forms.MultipleChoiceField(label='Bulan gratis yang sama untuk semua pilihan', widget=forms.CheckboxSelectMultiple)
    note = forms.CharField(label='Catatan bersama (opsional)', max_length=500, required=False,
                          widget=forms.Textarea(attrs={'rows':2,'maxlength':500}))

    def __init__(self, *args, **kwargs):
        super().__init__(*args, **kwargs)
        self.fields['months'].choices = month_choices()
        self.fields['cg'].choices = [('', 'Semua kelas')] + list(CG.objects.filter(is_active=1).order_by('name').values_list('id','name'))
        program = self.data.get('program') if self.is_bound else self.initial.get('program')
        self.fields['students'].queryset = eligible_students().filter(program=program) if program in ('privat','classroom') else Student.objects.none()
        style_form(self)

    def clean(self):
        data = super().clean()
        students = list(data.get('students') or [])
        months = list(dict.fromkeys(data.get('months') or []))
        allowed = {key for key, _label in month_choices()}
        if months and any(month not in allowed for month in months):
            self.add_error('months', 'Pilih bulan berjalan atau bulan depan. Muat ulang bila bulan baru saja berganti.')
            return data
        if students and months:
            from django.db import connection
            if connection.in_atomic_block:
                # Match billing's lock order; all targets validate before any record is saved.
                list(Student.objects.select_for_update().filter(pk__in=[s.pk for s in students]).order_by('pk'))
            for row in picker_rows(students):
                for issue in batch_issues(row, months):
                    self.add_error(None, row['name'] + ': ' + issue)
        return data


def save_bulk_months(form):
    """Called in the same transaction as validation, with every target student locked."""
    students = list(form.cleaned_data['students'])
    periods = [date.fromisoformat(key) for key in sorted(set(form.cleaned_data['months']))]
    records = {(row.student_id, row.period_start):row for row in ClassroomFreeMonth.objects.filter(
        student_id__in=[student.pk for student in students], period_start__in=periods)}
    now = timezone.now()
    new, reactivate, unchanged = [], [], 0
    for student in students:
        for period in periods:
            record = records.get((student.pk,period))
            if record and record.enabled:
                unchanged += 1
            elif record:
                reactivate.append(record.pk)
            else:
                new.append(ClassroomFreeMonth(student=student, period_start=period, enabled=True,
                    note=form.cleaned_data['note'], created_at=now, updated_at=now))
    ClassroomFreeMonth.objects.bulk_create(new)
    if reactivate:
        ClassroomFreeMonth.objects.filter(pk__in=reactivate).update(enabled=True,
            note=form.cleaned_data['note'], updated_at=now)
    return len(new) + len(reactivate), unchanged


@staff_member_required(login_url='/accounts/login/')
def bulk_add(request):
    from .views import _ctx
    from django.urls import reverse
    from urllib.parse import urlencode
    initial = {}
    group_id = request.GET.get('cg','')
    student_id = request.GET.get('student','')
    program = request.GET.get('program','')
    if program in ('privat','classroom'):
        initial['program'] = program
    if group_id.isdecimal() and CG.objects.filter(pk=group_id).exists() and initial.get('program') != 'privat':
        initial.update(program='classroom', cg=group_id)
    if student_id.isdecimal():
        student = eligible_students().filter(pk=student_id).first()
        if student:
            initial.update(program=student.program, students=[str(student.pk)])
            if student.program == 'classroom':
                initial['cg'] = str(student.class_group_id or '')
    form = FreeMonthsBulkForm(request.POST if request.method == 'POST' else None, initial=initial)
    if request.method == 'POST':
        try:
            with transaction.atomic():
                if form.is_valid():
                    count, unchanged = save_bulk_months(form)
                    total = len(form.cleaned_data['students'])
                    messages.success(request, f'Gratis diterapkan untuk {total} pelajar: {count} pengaturan bulanan disimpan, {unchanged} sudah gratis.')
                    query = {'program':form.cleaned_data['program']}
                    if total == 1:
                        query['student'] = form.cleaned_data['students'][0].pk
                    return redirect(reverse('panel:free_months') + '?' + urlencode(query))
        except (ValidationError, IntegrityError) as error:
            form.add_error(None, error.messages if isinstance(error,ValidationError) else 'Data berubah saat disimpan. Periksa pilihan lalu coba lagi; seluruh perubahan dibatalkan.')
    rows = picker_rows(active_students().filter(program__in=['privat','classroom']).order_by('nama_lengkap'))
    selected = set(request.POST.getlist('students') if request.method == 'POST' else initial.get('students',[]))
    for row in rows:
        row['checked'] = row['id'] in selected
    return render(request, 'panel/free_month_bulk.html', _ctx(title='Atur gratis sekaligus', form=form, picker_rows=rows))


def decorate_records(records):
    today = timezone.now().date().replace(day=1)
    for row in records:
        row.month_label = month_label(row.period_start)
        row.ends_on = month_end(row.period_start)
        row.can_delete = row.period_start >= today
        row.state = ('Bayar normal' if not row.enabled else 'Selesai' if row.period_start < today
                     else 'Gratis aktif' if row.period_start == today else 'Gratis bulan depan')
    return records


def student_records(student_id):
    return decorate_records(list(ClassroomFreeMonth.objects.filter(student_id=student_id).order_by('-period_start')[:6]))


@staff_member_required(login_url='/accounts/login/')
def board(request):
    from .views import _ctx
    from django.core.paginator import Paginator
    group_id = request.GET.get('cg', '')
    student_id = request.GET.get('student', '')
    program = request.GET.get('program','')
    if program not in ('privat','classroom'):
        program = 'classroom' if group_id.isdecimal() else ''
    if program == 'privat':
        group_id = ''
    q = request.GET.get('q', '').strip()[:100]
    records = visible_queryset(ClassroomFreeMonth.objects.all()).select_related('student').order_by('-period_start','student__nama_lengkap')
    if program:
        records = records.filter(student__program=program)
    if group_id.isdecimal():
        records = records.filter(student__class_group_id=int(group_id))
    if student_id.isdecimal():
        records = records.filter(student_id=int(student_id))
    if q:
        records = records.filter(student__nama_lengkap__icontains=q)
    # Filter bulan: kosong = semua bulan; pilihan diambil dari bulan yang benar-benar punya data gratis
    month = request.GET.get('bulan', '')
    month_options = [(d.isoformat()[:7], month_label(d)) for d in
                     visible_queryset(ClassroomFreeMonth.objects.all()).order_by('-period_start')
                     .values_list('period_start', flat=True).distinct()]
    if month in dict(month_options):
        y, m = (int(x) for x in month.split('-'))
        records = records.filter(period_start=date(y, m, 1))
    else:
        month = ''
    page = Paginator(records, 12).get_page(request.GET.get('page'))
    decorate_records(page.object_list)
    groups = list(CG.objects.filter(is_active=1, billing_mode='per_murid').order_by('name'))
    names = dict(CG.objects.values_list('id','name'))
    for row in page.object_list:
        row.group_name = 'Privat' if row.student.program == 'privat' else names.get(row.student.class_group_id,'—')
    query = request.GET.copy();query.pop('page',None)
    return render(request, 'panel/free_months.html', _ctx(title='Gratis bulanan', page=page, selected_program=program,
        groups_list=groups, selected_cg=group_id, selected_student=student_id, q=q, query=query.urlencode(),
        month_options=month_options, selected_month=month, total=page.paginator.count))


@staff_member_required(login_url='/accounts/login/')
def edit(request, pk=None):
    if pk is None:
        return bulk_add(request)
    from .views import _ctx
    from django.urls import reverse
    obj = get_object_or_404(visible_queryset(ClassroomFreeMonth.objects.all()), pk=pk)
    form = FreeMonthForm(request.POST if request.method == 'POST' else None, instance=obj)
    if request.method == 'POST':
        try:
            with transaction.atomic():
                Student.objects.select_for_update().get(pk=obj.student_id)
                if form.is_valid():
                    form.save()
                    messages.success(request, 'Pengaturan gratis bulanan disimpan. Tagihan dan dashboard langsung menyesuaikan.')
                    return redirect(reverse('panel:free_months') + '?student=' + str(obj.student_id))
        except (ValidationError, IntegrityError) as error:
            form.add_error(None, error.messages if isinstance(error, ValidationError) else 'Bulan tersebut sudah dikonfigurasi. Muat ulang daftar.')
    return render(request, 'panel/free_month_form.html', _ctx(title='Edit gratis bulanan', form=form, obj=obj,
        student_id=obj.student_id, group_id=None))


@staff_member_required(login_url='/accounts/login/')
def delete(request, pk):
    from .views import _ctx
    obj = get_object_or_404(visible_queryset(ClassroomFreeMonth.objects.all()), pk=pk)
    if request.method == 'POST':
        try:
            with transaction.atomic():
                Student.objects.select_for_update().get(pk=obj.student_id)
                obj.delete()
            messages.success(request, 'Pengaturan gratis dihapus. Tagihan yang sebelumnya belum dibayar kembali berlaku.')
        except ValidationError as error:
            messages.error(request, ' '.join(error.messages))
        return redirect('panel:free_months')
    decorate_records([obj])
    return render(request, 'panel/free_month_delete.html', _ctx(title='Hapus gratis bulanan', obj=obj))

# Semua penampil keuangan memakai paket; kalkulasi bulanan hanya untuk arsip lama yang belum ditautkan.
def chargeable_payments(qs=None):
    from .package_billing import chargeable_payments as fn
    return fn(qs)

def payment_exclusion_sql(alias='p'):
    from .package_billing import payment_exclusion_sql as fn
    return fn(alias)

def validate_payment_form(form,data):
    from .package_billing import validate_payment_form as fn
    return fn(form,data)
