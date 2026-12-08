"""A private session belongs to one private student; a classroom session belongs to the class."""
from django import forms
from django.utils import timezone
from .models import ReportCardAppClassgroup, ReportCardAppLessonsession, ReportCardAppStudent
from .student_visibility import active_students


def _id(value):
    try:
        return int(value) if value else None
    except (ValueError, TypeError):
        return None


class SessionOwnershipForm(forms.ModelForm):
    session_program = forms.ChoiceField(
        label='Program pembelajaran',
        choices=[('', 'Pilih program'), ('privat', 'Privat'), ('classroom', 'Classroom')],
        required=True,
    )

    class Meta:
        model = ReportCardAppLessonsession
        fields = '__all__'

    class Media:
        js = ('panel/session-owner-v1.js',)

    def __init__(self, *args, **kwargs):
        super().__init__(*args, **kwargs)
        existing = bool(self.instance and self.instance.pk)
        # Existing ownership cannot silently change while editing dates/materials.
        program = ('classroom' if self.instance.class_group_id else 'privat') if existing else (
            self.data.get('session_program', '') if self.is_bound else self.initial.get('session_program', ''))
        group_id = self.instance.class_group_id if existing else _id(
            self.data.get('class_group_id') if self.is_bound else self.initial.get('class_group_id'))
        if not self.is_bound and not program:
            if group_id:
                program = 'classroom'
            elif self.initial.get('student'):
                initial_student = active_students().filter(pk=_id(self.initial['student'])).first()
                if initial_student and initial_student.program == 'privat':
                    program = 'privat'
        self.initial['session_program'] = program
        self.fields['session_program'].disabled = existing
        groups = list(ReportCardAppClassgroup.objects.filter(is_active=1).order_by('name').values_list('id', 'name'))
        self.fields['class_group_id'] = forms.TypedChoiceField(
            label='Classroom', required=False, coerce=int, empty_value=None,
            choices=[('', 'Pilih kelas')] + groups,
            help_text='Sesi dan materi berlaku untuk seluruh anggota kelas.',
        )
        self.initial['class_group_id'] = group_id
        self.fields['student'].label = 'Pelajar privat'
        self.fields['student'].required = False
        self.fields['student'].queryset = active_students().filter(program='privat').order_by('nama_lengkap')
        self.session_group_name = dict(groups).get(group_id, '') if program == 'classroom' else ''
        self._nominal_student = None
        if program == 'classroom':
            # The NOT NULL FK is only a representative. The LMS distributes the session by class_group_id.
            if existing:
                self._nominal_student = ReportCardAppStudent.objects.filter(pk=self.instance.student_id).first()
            elif group_id:
                self._nominal_student = active_students().filter(
                    program='classroom', class_group_id=group_id).order_by('id').first()
            self.fields['student'].queryset = ReportCardAppStudent.objects.filter(
                pk=self._nominal_student.pk) if self._nominal_student else ReportCardAppStudent.objects.none()
            self.fields['student'].widget = forms.HiddenInput()
            self.fields['student'].disabled = True
            self.initial['student'] = self._nominal_student.pk if self._nominal_student else None
        if existing:
            self.fields['class_group_id'].disabled = True
            self.fields['class_group_id'].widget = forms.HiddenInput()
        for name in ('materi', 'aktivitas', 'progress', 'pr_diberikan', 'rencana_berikutnya',
                     'catatan', 'created_at', 'updated_at'):
            if name in self.fields:
                self.fields[name].required = False
        self.order_fields(['session_program', 'class_group_id', 'student'] + list(self.fields))

    def clean(self):
        data = super().clean()
        program = data.get('session_program')
        if program == 'classroom':
            if not data.get('class_group_id'):
                self.add_error('class_group_id', 'Classroom wajib memilih kelas.')
            elif not self._nominal_student:
                self.add_error(None, 'Kelas belum memiliki anggota Classroom aktif. Tambahkan anggota sebelum membuat sesi.')
            else:
                data['student'] = self._nominal_student
        elif program == 'privat':
            data['class_group_id'] = None
            student = data.get('student')
            if not student:
                self.add_error('student', 'Pilih pelajar privat.')
            elif student.program != 'privat':
                self.add_error('student', 'Materi Classroom harus dibuat untuk kelas, bukan per anggota.')
        return data

    def save(self, commit=True):
        obj = super().save(commit=False)
        now = timezone.now()
        if not obj.created_at:
            obj.created_at = now
        obj.updated_at = now
        if commit:
            obj.save()
            self.save_m2m()
        return obj
