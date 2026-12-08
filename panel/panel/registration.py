"""Admin CRUD for public consultation registrations."""
from .student_visibility import visible_queryset
from django import forms
from django.contrib import messages
from django.contrib.auth.decorators import login_required
from django.http import HttpResponseForbidden
from django.shortcuts import get_object_or_404, redirect, render
from django.utils import timezone
from .models import Inquiries
from .gender import GenderChoiceField, normalize_gender
from .views import _ctx, REG_STATUS_LABEL

class RegistrationForm(forms.ModelForm):
    email = forms.EmailField(label='Email')
    parent_name = forms.CharField(label='Nama wali', required=False, max_length=255)
    status = forms.ChoiceField(label='Status', choices=list(REG_STATUS_LABEL.items()), initial='new')
    program = forms.ChoiceField(label='Program', required=False, choices=[('', 'Belum dipilih'), ('privat', 'Privat'), ('classroom', 'Classroom')])
    jenis_kelamin = GenderChoiceField(label='Jenis kelamin', required=False)
    registration_type = forms.ChoiceField(label='Yang mendaftar', initial='guardian',
                                          choices=[('guardian', 'Didaftarkan orang tua / wali'), ('self', 'Murid daftar sendiri')])
    class Meta:
        model = Inquiries
        exclude = ['id', 'created_at', 'updated_at']
        labels = {'student_name':'Nama peserta', 'wa_number':'Nomor WhatsApp', 'age_group':'Usia / kelompok usia', 'current_level':'Kemampuan bahasa Inggris saat ini', 'learning_goals':'Tujuan belajar', 'alamat':'Alamat', 'kelurahan':'Kelurahan', 'kecamatan':'Kecamatan', 'kota':'Kota', 'provinsi':'Provinsi'}
        widgets = {'learning_goals': forms.Textarea(attrs={'rows':4})}
    def __init__(self, *args, **kwargs):
        super().__init__(*args, **kwargs)
        self.initial['jenis_kelamin'] = normalize_gender(self.initial.get('jenis_kelamin'))
        for field in self.fields.values():
            field.widget.attrs['class'] = 'form-select' if isinstance(field.widget, forms.Select) else 'form-control'
    def save(self, commit=True):
        obj = super().save(commit=False)
        now = timezone.now()
        if obj._state.adding and not obj.created_at:
            obj.created_at = now
        obj.updated_at = now
        if commit:
            obj.save()
        return obj

@login_required
def edit(request, pk=None):
    if not request.user.is_staff:
        return HttpResponseForbidden('Hanya admin yang dapat mengelola pendaftar.')
    obj = get_object_or_404(visible_queryset(Inquiries.objects.all()), pk=pk) if pk is not None else None
    form = RegistrationForm(request.POST if request.method == 'POST' else None, instance=obj)
    if request.method == 'POST' and form.is_valid():
        obj = form.save()
        messages.success(request, 'Data pendaftar berhasil disimpan.')
        return redirect('panel:registration')
    return render(request, 'panel/registration_form.html', _ctx(form=form, obj=obj, title='Edit pendaftar' if obj else 'Tambah pendaftar'))

@login_required
def delete(request, pk):
    if not request.user.is_staff:
        return HttpResponseForbidden('Hanya admin yang dapat mengelola pendaftar.')
    obj = get_object_or_404(visible_queryset(Inquiries.objects.all()), pk=pk)
    if request.method == 'POST':
        obj.delete()
        messages.success(request, 'Data pendaftaran dihapus. Akun siswa tetap tersimpan.')
        return redirect('panel:registration')
    return render(request, 'panel/registration_delete.html', _ctx(obj=obj, title='Hapus pendaftaran'))
