from django.contrib import admin
from django.forms import BaseInlineFormSet
from django.core.exceptions import ValidationError
from django.utils import timezone
from .models import LibraryGuide, LibraryGuideStep, LibraryGuideProgress
from .student_visibility import StudentVisibilityAdminMixin

class GuideStepFormSet(BaseInlineFormSet):
    def clean(self):
        super().clean()
        if any(self.errors):return
        active=[f for f in self.forms if f.cleaned_data and not f.cleaned_data.get('DELETE') and f.cleaned_data.get('title')]
        if self.instance.status=='published' and not active:
            raise ValidationError('Panduan terbit harus memiliki setidaknya satu langkah lengkap.')
        positions=[f.cleaned_data.get('position') for f in active]
        if len(positions)!=len(set(positions)):
            raise ValidationError('Urutan langkah tidak boleh sama. Pilih 1, 2, 3, dan seterusnya.')

class GuideStepInline(admin.StackedInline):
    model=LibraryGuideStep
    formset=GuideStepFormSet
    extra=1
    max_num=50
    fields=('position','title','title_en','instructions','instructions_en','prompt','prompt_en','placeholder','placeholder_en')
    def get_formset(self,request,obj=None,**kwargs):
        kwargs['can_delete']=not(obj and obj.responses.exists())
        kwargs['validate_max']=True
        return super().get_formset(request,obj,**kwargs)

@admin.register(LibraryGuide)
class LibraryGuideAdmin(admin.ModelAdmin):
    list_per_page=12
    list_display=('title','article','status','step_count','updated_at')
    list_filter=('status',)
    search_fields=('title','title_en','article__title')
    autocomplete_fields=('article',)
    readonly_fields=('revision','created_at','updated_at')
    fields=('article','title','title_en','introduction','introduction_en','status','revision','created_at','updated_at')
    inlines=(GuideStepInline,)
    list_select_related=('article',)
    @admin.display(description='Langkah')
    def step_count(self,obj):return obj.steps.count()
    def formfield_for_foreignkey(self,db_field,request,**kwargs):
        if db_field.name=='article':kwargs['queryset']=db_field.remote_field.model.objects.filter(kind='artikel').order_by('title')
        return super().formfield_for_foreignkey(db_field,request,**kwargs)
    def save_model(self,request,obj,form,change):
        now=timezone.now()
        obj.revision=LibraryGuide.objects.select_for_update().get(pk=obj.pk).revision+1 if change else 1
        if not obj.created_at:obj.created_at=now
        obj.updated_at=now
        super().save_model(request,obj,form,change)
    def save_formset(self,request,form,formset,change):
        instances=formset.save(commit=False)
        for obj in formset.deleted_objects:obj.delete()
        for obj in instances:
            now=timezone.now()
            if not obj.created_at:obj.created_at=now
            obj.updated_at=now
            obj.save()
        formset.save_m2m()
    def has_delete_permission(self,request,obj=None):
        return super().has_delete_permission(request,obj) and not(obj and obj.responses.exists())
    actions=None

@admin.register(LibraryGuideProgress)
class LibraryGuideProgressAdmin(StudentVisibilityAdminMixin, admin.ModelAdmin):
    list_per_page=12
    list_display=('user','guide','completed_count','updated_at')
    list_select_related=('user','guide')
    search_fields=('user__name','user__email','guide__title')
    readonly_fields=('user','guide','answers','completed_step_ids','current_step_id','version','created_at','updated_at')
    ordering=('-updated_at',)
    actions=None
    @admin.display(description='Langkah selesai')
    def completed_count(self,obj):return len(obj.completed_step_ids or [])
    def has_add_permission(self,request):return False
    def has_change_permission(self,request,obj=None):return False
    def has_delete_permission(self,request,obj=None):return False
