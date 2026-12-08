"""Live operational visibility; financial history and underlying records stay intact."""
from django import forms
from django.contrib import admin
from django.db.models import Q, Subquery
from .models import Users, ReportCardAppStudent

FINANCIAL_MODELS = frozenset({
    'reportcardapppayment', 'reportcardappclasspayment', 'expense', 'partnerbill',
})
SHARED_MODELS = frozenset({
    'reportcardapplessonsession', 'reportcardappindividualassignment',
    'reportcardapplearningmaterial',
})


def inactive_student_ids():
    return Users.objects.filter(role='student', is_active=0,
                                backend_student_id__isnull=False).values('backend_student_id')


def active_students(qs=None):
    qs = ReportCardAppStudent.objects.all() if qs is None else qs
    from .models import ReportCardAppClassgroup
    inactive_groups = ReportCardAppClassgroup.objects.filter(is_active=0).values('pk')
    return (qs.exclude(pk__in=Subquery(inactive_student_ids()))
            .exclude(class_group_id__in=Subquery(inactive_groups)))


def active_users(qs=None):
    qs = Users.objects.all() if qs is None else qs
    return qs.exclude(role='student', is_active=0)


def visible_queryset(qs):
    """Use explicit filters, never a default manager that would erase finance history."""
    name = qs.model._meta.model_name
    if name == 'reportcardapppayment':
        from .free_months import chargeable_payments
        return chargeable_payments(qs)
    if name in FINANCIAL_MODELS:
        return qs
    if name == 'reportcardappstudent':
        return active_students(qs)
    if name == 'users':
        return active_users(qs)
    for f in qs.model._meta.fields:
        if not f.is_relation:
            continue
        related = f.remote_field.model._meta.model_name
        if related == 'reportcardappstudent':
            hidden = Q(**{f'{f.attname}__in': Subquery(inactive_student_ids())})
            if name in SHARED_MODELS:
                hidden &= Q(class_group_id__isnull=True)
            qs = qs.exclude(hidden)
        elif related == 'users':
            qs = qs.exclude(**{f'{f.name}__role': 'student', f'{f.name}__is_active': 0})
        elif related in {'reportcardapplessonsession', 'bloomskillassessment'}:
            qs = qs.filter(Q(**{f'{f.attname}__isnull': True}) | Q(**{
                f'{f.attname}__in': Subquery(visible_queryset(f.remote_field.model.objects.all()).values('pk'))}))
    if name == 'reportcardappclassattendance':
        qs = qs.exclude(student_id__in=Subquery(inactive_student_ids()))
    elif name == 'reportcardappsessionlibrary':
        from .models import ReportCardAppLessonsession
        qs = qs.filter(session_id__in=Subquery(visible_queryset(
            ReportCardAppLessonsession.objects.all()).values('pk')))
    elif name in {'inquiries', 'appointments'}:
        emails = Users.objects.filter(role='student', is_active=0).exclude(email='').values('email')
        qs = qs.exclude(email__in=Subquery(emails))
    return qs


def filter_form_choices(form):
    if (form._meta.model._meta.model_name == 'users' and form.instance.pk
            and form.instance.role == 'student' and form.instance.backend_student_id):
        from .profile_sync import DERIVED_USER_FIELDS
        for name in DERIVED_USER_FIELDS & form.fields.keys():
            form.fields[name].disabled = True
            form.fields[name].help_text = 'Mengikuti Data murid. Ubah profil dari menu Data murid agar LMS tetap sinkron.'
    if form._meta.model._meta.model_name in FINANCIAL_MODELS:
        return
    if (form._meta.model._meta.model_name in SHARED_MODELS and form.instance.pk
            and form.instance.class_group_id and 'student' in form.fields):
        field = form.fields['student']
        field.widget = forms.HiddenInput()
        field.disabled = True
        field.queryset = ReportCardAppStudent.objects.filter(pk=form.instance.student_id)
    for name, field in form.fields.items():
        # Existing classroom representative is an internal, hidden FK only.
        if (name == 'student' and form._meta.model._meta.model_name in SHARED_MODELS
                and isinstance(field.widget, forms.HiddenInput)):
            continue
        if hasattr(field, 'queryset') and field.queryset is not None:
            field.queryset = visible_queryset(field.queryset)


class ActiveLearnerModelForm(forms.ModelForm):
    def __init__(self, *args, **kwargs):
        super().__init__(*args, **kwargs)
        filter_form_choices(self)

    def clean(self):
        data = super().clean()
        if self._meta.model._meta.model_name == 'reportcardappstudent':
            from .profile_sync import email_conflict
            candidate = ReportCardAppStudent(pk=self.instance.pk, email=data.get('email') or '')
            if email_conflict(candidate):
                self.add_error('email', 'Email ini sudah dipakai akun atau pelajar lain.')
        if self._meta.model._meta.model_name == 'reportcardapppayment':
            from .free_months import validate_payment_form
            validate_payment_form(self, data)
        return data


def classroom_label(obj):
    if obj._meta.model_name in SHARED_MODELS and obj.class_group_id:
        from .models import ReportCardAppClassgroup
        group = ReportCardAppClassgroup.objects.filter(pk=obj.class_group_id).first()
        return group.name if group else f'Classroom #{obj.class_group_id}'
    return None


class StudentVisibilityAdminMixin:
    def get_queryset(self, request):
        return visible_queryset(super().get_queryset(request))

    def formfield_for_foreignkey(self, db_field, request, **kwargs):
        if self.model._meta.model_name not in FINANCIAL_MODELS:
            kwargs['queryset'] = visible_queryset(kwargs.get('queryset', db_field.remote_field.model.objects.all()))
        return super().formfield_for_foreignkey(db_field, request, **kwargs)

    @admin.display(description='Pelajar / Classroom')
    def learner_or_class(self, obj):
        return classroom_label(obj) or obj.student

    @admin.display(description='Gratis paket')
    def free_month_settings(self, obj):
        from .package_billing import live_accounts
        from django.urls import reverse
        from django.utils.html import format_html
        if not obj.pk or not live_accounts().filter(student_id=obj.pk).exists():
            return 'Pengaturan ini berlaku untuk pelajar Privat atau Classroom yang ditagih per anak.'
        return format_html('<a href="{}">Kelola paket dan gratis untuk {}</a>',
                           reverse('panel:package_account',args=[live_accounts().filter(student_id=obj.pk).first().pk]), obj.nama_lengkap)
