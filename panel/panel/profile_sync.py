"""Project canonical student records to existing LMS logins in the same database.

No generated learning results, no credentials or activation changes. Profile and
historical/monthly learning assessments retain their own dated records.
"""
from django.db import transaction
from django.utils import timezone
from .gender import normalize_gender

# These fields mirror BackendProgressSync::syncStudents in Hostinger Laravel.
DERIVED_USER_FIELDS = frozenset({
    'name', 'nickname', 'email', 'guardian_name', 'phone', 'english_level', 'package',
    'program', 'instructor_name', 'age', 'gender', 'domicile', 'backend_student_id',
})


def values_for(student, group=None, instructor=None):
    from .models import ReportCardAppClassgroup as CG, ReportCardAppInstructor as Instructor
    if group is None and student.class_group_id:
        group = CG.objects.filter(pk=student.class_group_id).first()
    if instructor is None and student.instructor_id:
        instructor = Instructor.objects.filter(pk=student.instructor_id).first()
    program = (student.program or '').strip().lower() or 'privat'
    return {
        'name': student.nama_lengkap, 'nickname': student.panggilan.strip() or None,
        'guardian_name': student.orang_tua, 'phone': student.telp,
        'english_level': student.cefr_level.strip() or None,
        'package': (group.name if group else None) if program == 'classroom' else student.kelas,
        'program': program,
        'instructor_name': (instructor.panggilan.strip() or instructor.nama_lengkap) if instructor else None,
        'age': student.usia, 'gender': normalize_gender(student.jenis_kelamin) or None,
        'domicile': student.domisili,
    }


@transaction.atomic
def sync_students(students):
    from .models import Users, ReportCardAppClassgroup as CG, ReportCardAppInstructor as Instructor
    students = list(students)
    if not students:
        return 0
    users = {u.backend_student_id: u for u in Users.objects.filter(
        role='student', backend_student_id__in=[s.pk for s in students])}
    groups = CG.objects.in_bulk({s.class_group_id for s in students if s.class_group_id})
    instructors = Instructor.objects.in_bulk({s.instructor_id for s in students if s.instructor_id})
    changed = 0
    for student in students:
        user = users.get(student.pk)
        if user is None:
            continue  # Provisioning/reset-password owns account creation and password hashes.
        values = values_for(student, groups.get(student.class_group_id), instructors.get(student.instructor_id))
        email = student.email.strip()
        if email:
            values['email'] = email
        updates = {key: value for key, value in values.items() if getattr(user, key) != value}
        if updates:
            updates['updated_at'] = timezone.now()
            Users.objects.filter(pk=user.pk, role='student', backend_student_id=student.pk).update(**updates)
            changed += 1
    return changed


def email_conflict(student):
    from .models import Users, ReportCardAppStudent as Student
    email = (student.email or '').strip()
    if not email:
        return False
    users = Users.objects.filter(email__iexact=email)
    if student.pk:
        users = users.exclude(role='student', backend_student_id=student.pk)
    return (users.exists() or Student.objects.filter(email__iexact=email).exclude(pk=student.pk).exists())
