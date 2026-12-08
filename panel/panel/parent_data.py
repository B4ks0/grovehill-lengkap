"""Typed editing of the existing parent portal tables. No generated learning results."""
from copy import deepcopy
from datetime import date
from django import forms
from django.utils import timezone
from .models import StudentLearningProfile, StudentMonthlyRecap, StudentSkillProgress
from .student_visibility import filter_form_choices

class ActiveLearnerForm(forms.ModelForm):
    def __init__(self, *args, **kwargs):
        super().__init__(*args, **kwargs)
        filter_form_choices(self)

LEVELS = [('', 'Belum dicatat')] + [(v,v) for v in ['PRE-A1','A1','A2','B1','B2','C1','C2']]
DATE_WIDGET = forms.DateInput(attrs={'type':'date'}, format='%Y-%m-%d')

class ProfileForm(ActiveLearnerForm):
    class Meta:
        model = StudentLearningProfile
        exclude = ('created_at','updated_at')
        widgets = {k:DATE_WIDGET for k in ['learning_started_on','assessed_on','vocabulary_assessed_on']}

    def clean(self):
        data = super().clean()
        for value, stamp in [('cefr_level','assessed_on'),('vocabulary_estimate','vocabulary_assessed_on')]:
            if data.get(value) is not None and data.get(value) != '' and not data.get(stamp):
                self.add_error(stamp, 'Cantumkan tanggal pencatatan agar nilai masuk ke bulan yang benar.')
        for key in ['learning_started_on','assessed_on','vocabulary_assessed_on']:
            if data.get(key) and data[key] > timezone.now().date():
                self.add_error(key, 'Tanggal tidak boleh berada di masa depan.')
        return data

class MonthlyRecapForm(ActiveLearnerForm):
    cefr_level = forms.ChoiceField(label='CEFR pada bulan ini', choices=LEVELS, required=False)
    vocabulary_estimate = forms.IntegerField(label='Perkiraan kosakata pada bulan ini', min_value=0, required=False)
    vocabulary_is_lower_bound = forms.BooleanField(label='Jumlah kosakata merupakan batas bawah (+)', required=False)
    use_profile = forms.BooleanField(label='Gunakan pencatatan profil untuk bulan ini', required=False,
        help_text='Centang untuk mengikuti profil bertanggal pada bulan yang sama. Jika tidak, nilai bulanan disimpan sebagai catatan instruktur dan tidak ditimpa profil terbaru.')

    class Meta:
        model = StudentMonthlyRecap
        fields = ('user','period_start')
        widgets = {'period_start':DATE_WIDGET}

    def __init__(self,*args,**kwargs):
        super().__init__(*args,**kwargs)
        data = self.instance.data if isinstance(self.instance.data,dict) else {}
        metrics = data.get('metrics') or {}
        for key in ['cefr_level','vocabulary_estimate','vocabulary_is_lower_bound']:
            self.fields[key].initial = metrics.get(key)
        if self.instance.pk:
            self.fields['user'].disabled = True
            self.fields['period_start'].disabled = True
        self.fields['period_start'].help_text = 'Gunakan tanggal 1. Tidak menerima bulan yang belum dimulai.'
        self.fields['vocabulary_estimate'].help_text = 'Masukkan catatan instruktur; kosong berarti belum dicatat, bukan nol.'

    def clean_period_start(self):
        value = self.cleaned_data['period_start']
        if value.day != 1 or value > timezone.now().date().replace(day=1):
            raise forms.ValidationError('Pilih tanggal 1 pada bulan berjalan atau bulan sebelumnya.')
        return value

    def save(self, commit=True):
        obj = super().save(commit=False)
        data = deepcopy(obj.data) if isinstance(obj.data,dict) else {}
        metrics = data.get('metrics') or {}
        data['metrics'] = metrics
        if self.cleaned_data['use_profile']:
            metrics.pop('manual_fields',None)
        else:
            for key in ['cefr_level','vocabulary_estimate','vocabulary_is_lower_bound']:
                metrics[key] = self.cleaned_data[key]
            # Zero is a valid recorded count; never convert it into missing data.
            metrics['vocabulary_estimate'] = self.cleaned_data['vocabulary_estimate']
            metrics['manual_fields'] = ['cefr_level','vocabulary_estimate','vocabulary_is_lower_bound']
            for key in ['cefr_date','vocabulary_date']:
                metrics.pop(key,None)
        for key,value in {'observations':{},'report':None,'completedCount':None,'sessions':[],'startedOn':None,'startSource':None,'duration':None,
                          'monthlyBloom':{'skills':[],'target_count':0,'rated_count':0,'achieved_count':0,'average':None,'session_count':0,'material_count':0}}.items():
            data.setdefault(key,value)
        obj.data = data
        if commit:
            obj.save()
            self.save_m2m()
        return obj

class SkillProgressForm(ActiveLearnerForm):
    class Meta:
        model = StudentSkillProgress
        exclude = ('created_at','updated_at')
        widgets = {'assessed_on':DATE_WIDGET}

    def clean_percentage(self):
        value=self.cleaned_data['percentage']
        if value is not None and not 0 <= value <= 100:
            raise forms.ValidationError('Nilai harus berada antara 0 dan 100.')
        return value

    def clean_assessed_on(self):
        value=self.cleaned_data['assessed_on']
        if value and value > timezone.now().date():
            raise forms.ValidationError('Tanggal tidak boleh berada di masa depan.')
        return value
