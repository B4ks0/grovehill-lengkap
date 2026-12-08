from django.contrib import admin
from django.apps import apps
from .models import Inquiries, StudentLearningProfile, StudentMonthlyRecap, StudentSkillProgress
from .parent_data import ProfileForm, MonthlyRecapForm, SkillProgressForm
from django.utils import timezone
from .registration import RegistrationForm
from .session_ownership import SessionOwnershipForm
from .student_visibility import StudentVisibilityAdminMixin, SHARED_MODELS, ActiveLearnerModelForm
from .models import ClassroomFreeMonth
from .free_months import FreeMonthForm, month_label, decorate_records
from .models import ReportCardAppClassgroup, ReportCardAppClassschedule
from django.shortcuts import redirect, get_object_or_404
from django.core.exceptions import PermissionDenied
from django.utils.html import format_html
from django.urls import reverse


@admin.register(ReportCardAppClassgroup)
class ClassgroupAdmin(admin.ModelAdmin):
    """Satu jalur CRUD agar ringkasan LMS, slot, dan aturan mitra tetap sinkron."""
    list_per_page = 12
    list_display = ('name', 'meeting_schedule', 'meetings_per_month', 'is_active', 'schedule_link')
    search_fields = ('name', 'meeting_schedule')
    list_filter = ('is_active', 'billing_mode')
    actions = None

    @admin.display(description='Hari & jam')
    def schedule_link(self, obj):
        return format_html('<a href="{}">Atur jadwal</a>', reverse('panel:classgroup_schedule', args=[obj.pk]))

    def add_view(self, request, form_url='', extra_context=None):
        if not self.has_add_permission(request):
            raise PermissionDenied
        return redirect('panel:classgroup_add')

    def change_view(self, request, object_id, form_url='', extra_context=None):
        obj = get_object_or_404(ReportCardAppClassgroup, pk=object_id)
        if not self.has_change_permission(request, obj):
            raise PermissionDenied
        return redirect('panel:classgroup_edit', pk=obj.pk)

    def delete_view(self, request, object_id, extra_context=None):
        obj = get_object_or_404(ReportCardAppClassgroup, pk=object_id)
        if not self.has_delete_permission(request, obj):
            raise PermissionDenied
        return redirect('panel:classgroup_delete', pk=obj.pk)


@admin.register(ReportCardAppClassschedule)
class ClassscheduleAdmin(admin.ModelAdmin):
    """Slot dikelola dari kelas, bukan melalui formulir angka ID terpisah."""
    def changelist_view(self, request, extra_context=None):
        return redirect('panel:classgroup')

    def add_view(self, request, form_url='', extra_context=None):
        return redirect('panel:classgroup')

    def change_view(self, request, object_id, form_url='', extra_context=None):
        obj = get_object_or_404(ReportCardAppClassschedule, pk=object_id)
        return redirect('panel:classgroup_schedule', pk=obj.class_group_id)

    def delete_view(self, request, object_id, extra_context=None):
        return self.change_view(request, object_id, extra_context=extra_context)

    def get_model_perms(self, request):
        return {}  # Akses dari menu kelas, tanpa menu slot mentah kedua.


@admin.register(ClassroomFreeMonth)
class ClassroomFreeMonthAdmin(StudentVisibilityAdminMixin, admin.ModelAdmin):
    form = FreeMonthForm
    list_per_page = 12
    list_display = ('student_name','month','mode','note')
    list_filter = ('enabled','period_start')
    search_fields = ('student__nama_lengkap','student__email','note')
    fields = ('student','period_start','enabled','note')
    list_select_related = ('student',)
    actions = None

    @admin.display(description='Pelajar')
    def student_name(self, obj): return obj.student.nama_lengkap

    @admin.display(description='Bulan')
    def month(self, obj): return month_label(obj.period_start)

    @admin.display(description='Status')
    def mode(self, obj): return decorate_records([obj])[0].state

    def has_delete_permission(self, request, obj=None):
        return super().has_delete_permission(request,obj) and (obj is None or obj.period_start >= timezone.now().date().replace(day=1))

    def delete_queryset(self, request, queryset):
        for obj in queryset: obj.delete()

@admin.register(Inquiries)
class RegistrationAdmin(StudentVisibilityAdminMixin, admin.ModelAdmin):
    list_per_page = 12
    form = RegistrationForm
    list_display = ('student_name', 'parent_name', 'email', 'wa_number', 'program', 'status', 'created_at')
    search_fields = ('student_name', 'parent_name', 'email', 'wa_number')
    list_filter = ('status', 'program')
    readonly_fields = ('created_at', 'updated_at')
    ordering = ('-id',)

class ParentDataAdmin(StudentVisibilityAdminMixin, admin.ModelAdmin):
    list_per_page = 12
    readonly_fields = ('created_at','updated_at')
    list_select_related = ('user',)
    search_fields = ('user__name','user__email')
    ordering = ('-id',)

    def save_model(self, request, obj, form, change):
        now = timezone.now()
        if not obj.created_at:
            obj.created_at = now
        obj.updated_at = now
        super().save_model(request,obj,form,change)

@admin.register(StudentLearningProfile)
class StudentLearningProfileAdmin(ParentDataAdmin):
    form = ProfileForm
    list_display = ('user','cefr_level','assessed_on','vocabulary_estimate','vocabulary_assessed_on')
    list_filter = ('cefr_level',)

@admin.register(StudentMonthlyRecap)
class StudentMonthlyRecapAdmin(ParentDataAdmin):
    form = MonthlyRecapForm
    list_display = ('user','period_start','cefr','vocabulary','updated_at')
    list_filter = ('period_start',)
    ordering = ('-period_start',)
    readonly_fields = ('created_at','updated_at','source_info')
    fields = ('user','period_start','cefr_level','vocabulary_estimate','vocabulary_is_lower_bound','use_profile','source_info','created_at','updated_at')

    @admin.display(description='CEFR')
    def cefr(self,obj):
        return ((obj.data if isinstance(obj.data,dict) else {}).get('metrics') or {}).get('cefr_level') or '—'

    @admin.display(description='Kosakata')
    def vocabulary(self,obj):
        return ((obj.data if isinstance(obj.data,dict) else {}).get('metrics') or {}).get('vocabulary_estimate')

    @admin.display(description='Sumber nilai skill dan rating')
    def source_info(self,obj):
        return 'Skill dan rating dihitung dari penilaian Bloom yang ditautkan ke sesi selesai melalui halaman Monthly Bloom. Form ini hanya mengubah catatan CEFR dan kosakata; nilai skill, sumber sesi, dan catatan asal data tidak dihapus.'

@admin.register(StudentSkillProgress)
class StudentSkillProgressAdmin(ParentDataAdmin):
    form = SkillProgressForm
    list_display = ('user','skill_key','percentage','status','assessed_on')
    list_filter = ('skill_key','status')

from .library_guides import LibraryGuideAdmin, LibraryGuideProgressAdmin

from .models import BillingAccount,BillingPackage,BillingGrant,BillingUsage,BillingOverride

class PackageAccountAdmin(admin.ModelAdmin):
    list_per_page=12
    def changelist_view(self,request,extra_context=None):return redirect('panel:package_board')
    def add_view(self,request,form_url='',extra_context=None):return redirect('panel:package_board')
    def change_view(self,request,object_id,form_url='',extra_context=None):return redirect('panel:package_account_edit',pk=object_id)
    def has_delete_permission(self,request,obj=None):return False
admin.site.register(BillingAccount,PackageAccountAdmin)
class PackageGrantAdmin(PackageAccountAdmin):
    def changelist_view(self,request,extra_context=None):return redirect('panel:package_grants')
    def add_view(self,request,form_url='',extra_context=None):return redirect('panel:package_grants')
    def change_view(self,request,object_id,form_url='',extra_context=None):return redirect('panel:package_grant_edit',pk=object_id)
admin.site.register(BillingGrant,PackageGrantAdmin)
class DerivedPackageAdmin(admin.ModelAdmin):
    list_per_page=12
    def has_add_permission(self,request):return False
    def has_delete_permission(self,request,obj=None):return False
    def get_readonly_fields(self,request,obj=None):return [f.name for f in self.model._meta.fields]
for _model in [BillingPackage,BillingUsage,BillingOverride]:admin.site.register(_model,DerivedPackageAdmin)
# Catatan bulanan lama tetap menjadi arsip; ketentuan baru dikelola lewat Gratis paket.
ClassroomFreeMonthAdmin.changelist_view=lambda self,request,extra_context=None:redirect('panel:package_grants')
ClassroomFreeMonthAdmin.add_view=lambda self,request,form_url='',extra_context=None:redirect('panel:package_grants')
ClassroomFreeMonthAdmin.change_view=lambda self,request,object_id,form_url='',extra_context=None:redirect('panel:package_grants')
ClassroomFreeMonthAdmin.has_delete_permission=lambda self,request,obj=None:False

from .models import GalleryPhoto
@admin.register(GalleryPhoto)
class GalleryPhotoAdmin(admin.ModelAdmin):
    list_per_page = 8
    def changelist_view(self, request, extra_context=None):
        if not self.has_view_permission(request): raise PermissionDenied
        return redirect('panel:gallery_board')
    def add_view(self, request, form_url='', extra_context=None):
        if not self.has_add_permission(request): raise PermissionDenied
        return redirect('panel:gallery_add')
    def change_view(self, request, object_id, form_url='', extra_context=None):
        if not self.has_change_permission(request): raise PermissionDenied
        return redirect('panel:gallery_edit', pk=object_id)
    def delete_view(self, request, object_id, extra_context=None):
        if not self.has_delete_permission(request): raise PermissionDenied
        return redirect('panel:gallery_delete', pk=object_id)

for model in apps.get_app_config('panel').get_models():
    if model._meta.model_name == 'libraryguidestep':
        continue
    if admin.site.is_registered(model):
        continue
    if model in (Inquiries, StudentLearningProfile, StudentMonthlyRecap, StudentSkillProgress):
        continue
    fields = [f.name for f in model._meta.fields]
    attrs = {'list_display': [name for name in fields if name != 'cover_emoji'][:8], 'list_per_page': 12, 'form': ActiveLearnerModelForm}
    if model._meta.model_name in SHARED_MODELS:
        attrs['list_display'] = ['learner_or_class' if name == 'student' else name for name in attrs['list_display']]
    if model._meta.model_name in ('reportcardapppayment','partnerbill'):
        attrs['add_view']=lambda self,request,form_url='',extra_context=None:redirect('panel:package_board')
    if model._meta.model_name == 'reportcardappstudent':
        attrs['readonly_fields'] = ('free_month_settings',)
    if 'cover_emoji' in fields:
        attrs['exclude'] = ('cover_emoji',)
    if model._meta.model_name == 'reportcardapplessonsession':
        attrs['form'] = SessionOwnershipForm
    if model._meta.model_name == 'reportcardapplibraryitem':
        attrs['search_fields'] = ('title','title_en')
    admin.site.register(model, type(f'{model.__name__}Admin', (StudentVisibilityAdminMixin, admin.ModelAdmin), attrs))

admin.site.site_header = 'Grovehill LMS Admin'
admin.site.site_title = 'Grovehill Admin'
