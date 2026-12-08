"""Tie actual instructor ratings to the month of completed lesson sources."""
from .student_visibility import active_users
from datetime import date
import calendar
from django import forms
from django.contrib import messages
from django.contrib.auth.decorators import login_required
from django.db import transaction
from django.db.models import Q
from django.http import HttpResponseForbidden
from django.shortcuts import get_object_or_404, redirect, render
from django.utils import timezone
from .models import Users, ReportCardAppStudent, ReportCardAppLessonsession, BloomIndicator, BloomSkillAssessment, BloomSessionSkill
from .views import _ctx, _paginated_ctx

class IndicatorsField(forms.ModelMultipleChoiceField):
    def label_from_instance(self, obj):
        return f'{obj.cefr_level} · {obj.title_en or obj.title}'

class SessionsField(forms.ModelChoiceField):
    def label_from_instance(self, obj): return f'{obj.tanggal} · {obj.topik}'

class MonthlyForm(forms.Form):
    session = SessionsField(label='Completed lesson', queryset=ReportCardAppLessonsession.objects.none())
    indicators = IndicatorsField(label='Related Bloom skills (choose more than one)', queryset=BloomIndicator.objects.filter(is_active=True).order_by('cefr_level','sort_order'), widget=forms.SelectMultiple(attrs={'size':12}))
    rating = forms.ChoiceField(label='Rating', choices=[('existing','Use existing instructor ratings'),('pending','Not assessed yet')]+[(str(i),f'{i} stars') for i in range(1,6)])
    basis = forms.CharField(label='How the lesson supports these skills', required=False, max_length=2000, widget=forms.Textarea(attrs={'rows':3}))
    def __init__(self,*args,sessions,student,**kwargs):
        super().__init__(*args,**kwargs)
        self.fields['session'].queryset=sessions
        self.student=student
    def clean(self):
        data=super().clean()
        if data.get('rating')=='existing' and data.get('indicators') is not None:
            keys=list(data['indicators'].values_list('skill_key',flat=True))
            existing=set(BloomSkillAssessment.objects.filter(student=self.student,skill_key__in=keys,assessed_on__lte=date.today()).values_list('skill_key',flat=True))
            if set(keys)-existing: self.add_error('rating','Some chosen skills have no existing rating. Choose Not assessed yet or provide stars.')
        return data

@login_required
def board(request):
    if not request.user.is_staff: return HttpResponseForbidden('Instructor access required.')
    students=active_users().filter(role='student').order_by('name')
    chosen=request.POST.get('student') or request.GET.get('student')
    student=get_object_or_404(students,pk=chosen) if chosen else students.first()
    period=request.POST.get('month') or request.GET.get('month') or date.today().strftime('%Y-%m')
    try:
        start=date.fromisoformat(period+'-01');end=date(start.year,start.month,calendar.monthrange(start.year,start.month)[1])
    except (TypeError,ValueError):
        return render(request,'panel/bloom_monthly.html',_ctx(title='Monthly Bloom',students=students,student=student,error='Invalid month.'))
    sessions=ReportCardAppLessonsession.objects.none()
    if student and student.backend_student_id:
        backend=ReportCardAppStudent.objects.filter(pk=student.backend_student_id).first()
        ownership=Q(student_id=student.backend_student_id,class_group_id__isnull=True)
        if backend and backend.class_group_id: ownership |= Q(class_group_id=backend.class_group_id)
        sessions=ReportCardAppLessonsession.objects.filter(ownership,status='completed',tanggal__range=(start,min(end,date.today()))).order_by('tanggal','id')
    form=MonthlyForm(request.POST or None,sessions=sessions,student=student)
    if request.method=='POST' and student:
        if request.POST.get('action')=='remove':
            link=get_object_or_404(BloomSessionSkill,pk=request.POST.get('link'),student=student,session__in=sessions)
            link.delete();messages.success(request,'Lesson link removed. Original rating history is preserved.')
            return redirect(f'/bloom/monthly/?student={student.pk}&month={period}')
        if form.is_valid():
            session=form.cleaned_data['session'];now=timezone.now()
            assessor=Users.objects.filter(email__iexact=request.user.email,role__in=['admin','instructor']).first()
            with transaction.atomic():
                for indicator in form.cleaned_data['indicators']:
                    rating=form.cleaned_data['rating'];assessment=None
                    if rating=='existing': assessment=BloomSkillAssessment.objects.filter(student=student,skill_key=indicator.skill_key,assessed_on__lte=date.today()).order_by('-assessed_on','-id').first()
                    elif rating.isdigit(): assessment=BloomSkillAssessment.objects.create(student=student,assessor=assessor,skill_key=indicator.skill_key,score=int(rating)*20,assessed_on=date.today(),evidence=form.cleaned_data['basis'] or f'Lesson: {session.tanggal} — {session.topik}',created_at=now,updated_at=now)
                    BloomSessionSkill.objects.update_or_create(student=student,session=session,skill_key=indicator.skill_key,defaults={'assessment':assessment,'basis':form.cleaned_data['basis'],'created_at':now,'updated_at':now})
            messages.success(request,'Skills linked to the lesson month. Assessment dates stay unchanged.')
            return redirect(f'/bloom/monthly/?student={student.pk}&month={period}')
    links=list(BloomSessionSkill.objects.filter(student=student,session__in=sessions).select_related('session','assessment').order_by('session__tanggal','skill_key')) if student else []
    catalog={i.skill_key:i for i in BloomIndicator.objects.filter(skill_key__in=[l.skill_key for l in links])}
    for link in links:
        indicator=catalog.get(link.skill_key);link.label=(indicator.title_en or indicator.title) if indicator else link.skill_key
        link.star_count=max(0, min(5, round(link.assessment.score/20))) if link.assessment else None
    return render(request,'panel/bloom_monthly.html',_paginated_ctx(request, {'links':'page'}, title='Monthly Bloom',students=students,student=student,month=period,sessions=sessions,form=form,links=links))
