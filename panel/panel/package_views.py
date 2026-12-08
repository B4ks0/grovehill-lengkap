"""Pengelolaan paket, gratis sekaligus, dan ketentuan hitung sesi."""
from django import forms
from django.contrib import messages
from django.contrib.admin.views.decorators import staff_member_required
from django.core.exceptions import ValidationError
from django.core.paginator import Paginator
from django.db import transaction
from django.db.models import Q
from django.shortcuts import render,redirect,get_object_or_404
from django.utils import timezone
from .models import (BillingAccount as Account,BillingPackage as Package,BillingGrant as Grant,
                     BillingOverride as Override,BillingUsage as Usage,
                     ReportCardAppStudent as Student,ReportCardAppClassgroup as Group,
                     ReportCardAppLessonsession as Session,ReportCardAppPayment as Pay)
from . import package_billing as billing


def style(form):
    for field in form.fields.values():field.widget.attrs['class']='form-check-input' if isinstance(field.widget,forms.CheckboxInput) else 'form-select' if isinstance(field.widget,forms.Select) else 'form-control'


def paginate(request,qs):return Paginator(qs,12).get_page(request.GET.get('page'))


def filters(request):
    accounts=billing.live_accounts();program=request.GET.get('program','');cg=request.GET.get('cg','');q=request.GET.get('q','').strip()
    if program=='privat':accounts=accounts.filter(class_group_id=None,student_id__isnull=False)
    elif program=='classroom':accounts=accounts.filter(class_group_id__isnull=False,student_id__isnull=False)
    elif program=='lembaga':accounts=accounts.filter(student_id=None)
    if cg.isdigit():accounts=accounts.filter(class_group_id=int(cg))
    if q:accounts=accounts.filter(Q(label__icontains=q)|Q(student_id__in=Student.objects.filter(nama_lengkap__icontains=q).values('id')))
    return accounts,{'program':program,'cg':cg,'q':q,'groups':Group.objects.order_by('name')}


@staff_member_required
def board(request):
    if not getattr(request,'_package_billing_refreshed',False):billing.refresh(provision=True)
    accounts,ctx=filters(request)
    page=paginate(request,accounts.order_by('label','student_id'));rows=billing.decorate_many(page)
    from .views import _ctx
    return render(request,'panel/package_board.html',_ctx(title='Paket belajar',rows=rows,page=page,**ctx))


class AccountForm(forms.ModelForm):
    class Meta:
        model=Account;fields=('anchor_date','session_quota','price','excused_limit','enabled','note')
        widgets={'anchor_date':forms.DateInput(attrs={'type':'date'},format='%Y-%m-%d'),'note':forms.Textarea(attrs={'rows':2})}
    def __init__(self,*args,**kwargs):
        super().__init__(*args,**kwargs);style(self)
        self.fields['session_quota'].help_text='Kuota paket berikutnya. Paket yang sudah terbit tetap memakai ketentuan saat diterbitkan.'
        self.fields['price'].help_text='Rupiah per paket, bukan per bulan kalender. Nilai nol berarti biaya belum diatur.'
    def clean_session_quota(self):
        v=self.cleaned_data['session_quota']
        if not 1<=v<=60:raise ValidationError('Isi 1–60 pertemuan.')
        return v
    def clean_excused_limit(self):
        v=self.cleaned_data['excused_limit']
        if not 0<=v<=2:raise ValidationError('Maksimal dua izin tanpa potong jatah per paket.')
        return v


@staff_member_required
def account(request,pk):
    acc=get_object_or_404(Account,pk=pk)
    if not getattr(request,'_package_billing_refreshed',False):billing.refresh(acc.pk)
    rows=paginate(request,Package.objects.filter(account=acc).order_by('-package_no'))
    from .views import _ctx
    return render(request,'panel/package_account.html',_ctx(title='Paket · '+billing.decorate(acc).student_name,account=acc,packages=rows,page=rows,grants=Grant.objects.filter(account=acc).order_by('-from_package')))


@staff_member_required
def account_edit(request,pk):
    acc=get_object_or_404(Account,pk=pk);old=acc.anchor_date;form=AccountForm(request.POST or None,instance=acc)
    if request.method=='POST' and form.is_valid():
        with transaction.atomic():
            row=form.save(commit=False);row.updated_at=timezone.now();row.save()
            if old!=row.anchor_date:Package.objects.filter(account=row,package_no=1,used_sessions=0).update(starts_on=row.anchor_date)
            billing.refresh(row.pk)
        messages.success(request,'Pengaturan paket disimpan. Kuota dan biaya paket yang telah terbit tetap tersimpan.')
        return redirect('panel:package_account',pk=pk)
    from .views import _ctx
    return render(request,'panel/package_form.html',_ctx(title='Pengaturan paket · '+billing.decorate(acc).student_name,form=form,account=acc))


@staff_member_required
def detail(request,pk):
    pkg=get_object_or_404(Package.objects.select_related('account'),pk=pk)
    if not getattr(request,'_package_billing_refreshed',False):billing.refresh(pkg.account_id)
    pkg.refresh_from_db()
    if request.method=='POST':
        sid=request.POST.get('session_id','');treatment=request.POST.get('treatment','');note=request.POST.get('note','').strip()[:500]
        qs=Session.objects.filter(pk=sid) if sid.isdigit() else Session.objects.none()
        a=pkg.account
        qs=qs.filter(class_group_id=a.class_group_id) if a.class_group_id else qs.filter(class_group_id=None,student_id=a.student_id)
        session=qs.first()
        if not session or session.tanggal<a.anchor_date:messages.error(request,'Sesi tidak termasuk program pelajar ini.')
        elif treatment not in ('auto','count','excuse','cancel'):messages.error(request,'Ketentuan sesi tidak valid.')
        elif treatment=='excuse' and not note:messages.error(request,'Tuliskan alasan izin yang disetujui, misalnya sakit dengan bukti atau kegiatan sekolah penting.')
        else:
            with transaction.atomic():
                Account.objects.select_for_update().get(pk=a.pk)
                if treatment=='auto':Override.objects.filter(account=a,session_id=session.pk).delete()
                else:Override.objects.update_or_create(account=a,session_id=session.pk,defaults={'treatment':treatment,'note':note,'created_at':timezone.now(),'updated_at':timezone.now()})
                billing.refresh(a.pk)
            messages.success(request,'Ketentuan sesi tersimpan; jatah dan tanggal akhir paket dihitung ulang dari data sesi.')
            return redirect('panel:package_detail',pk=pk)
    usage=paginate(request,Usage.objects.filter(package=pkg,current_row=True).order_by('session_date','session_id'))
    topics=dict(Session.objects.filter(pk__in=[u.session_id for u in usage]).values_list('id','topik'))
    overrides={o.session_id:o for o in Override.objects.filter(account=pkg.account,session_id__in=[u.session_id for u in usage])}
    for u in usage:u.topic=topics.get(u.session_id,'');u.override=overrides.get(u.session_id)
    cancelled=list(Override.objects.filter(account=pkg.account,treatment='cancel'))
    cancelled_topics=dict(Session.objects.filter(pk__in=[o.session_id for o in cancelled]).values_list('id','topik'))
    for o in cancelled:o.topic=cancelled_topics.get(o.session_id,'')
    from .views import _ctx
    return render(request,'panel/package_detail.html',_ctx(title=f'Paket {pkg.package_no} · '+billing.decorate(pkg.account).student_name,package=pkg,usage=usage,page=usage,cancelled=cancelled,payment=Pay.objects.filter(billing_package_id=pkg.pk).first()))


@staff_member_required
def grants(request):
    if not getattr(request,'_package_billing_refreshed',False):billing.refresh(provision=True)
    accounts,ctx=filters(request);accounts=accounts.filter(student_id__isnull=False)
    if ctx['program'] not in ('privat','classroom'):accounts=accounts.none()
    selected=request.POST.getlist('accounts') if request.method=='POST' else []
    if request.method=='POST':
        count=request.POST.get('package_count','1');position=request.POST.get('position','current');note=request.POST.get('note','').strip()[:500]
        try:
            if count not in ('0','1','2') or position not in ('current','next') or not selected:raise ValidationError('Pilih pelajar dan durasi gratis.')
            rows=list(accounts.filter(pk__in=selected));assert len(rows)==len(set(selected))
            with transaction.atomic():
                pending=[]
                for acc in rows:
                    Account.objects.select_for_update().get(pk=acc.pk);current=billing.current_package(acc)
                    start=(current.package_no if current else 1)+(position=='next')
                    grant=Grant(account=acc,from_package=start,package_count=int(count),enabled=True,note=note,created_at=timezone.now(),updated_at=timezone.now())
                    billing.validate_grant(grant);pending.append(grant)
                for grant in pending:grant.save();billing.refresh(grant.account_id)
            duration='tanpa batas paket' if count=='0' else f'{count} paket'
            messages.success(request,f'Gratis {duration} diterapkan ke {len(rows)} pelajar.')
            return redirect(request.get_full_path())
        except (ValidationError,AssertionError) as exc:messages.error(request,'; '.join(getattr(exc,'messages',[])) or 'Pilihan pelajar tidak sesuai filter.')
    page=paginate(request,accounts.order_by('label','student_id'));rows=billing.decorate_many(page)
    from .views import _ctx
    return render(request,'panel/package_grants.html',_ctx(title='Gratis paket',rows=rows,page=page,selected=selected,**ctx))


class GrantForm(forms.ModelForm):
    package_count=forms.TypedChoiceField(label="Durasi gratis",choices=((1,"1 paket"),(2,"2 paket"),(0,"Tanpa batas paket")),coerce=int)
    class Meta:
        model=Grant;fields=('from_package','package_count','enabled','note');widgets={'note':forms.Textarea(attrs={'rows':2})}
    def __init__(self,*args,**kwargs):super().__init__(*args,**kwargs);style(self)
    def clean(self):
        data=super().clean()
        if self.errors:return data
        for k,v in data.items():setattr(self.instance,k,v)
        billing.validate_grant(self.instance)
        return data


@staff_member_required
def grant_edit(request,pk):
    grant=get_object_or_404(Grant.objects.select_related('account'),pk=pk);form=GrantForm(request.POST or None,instance=grant)
    if request.method=='POST' and form.is_valid():
        with transaction.atomic():
            row=form.save(commit=False);Account.objects.select_for_update().get(pk=row.account_id);billing.validate_grant(row);row.updated_at=timezone.now();row.save();billing.refresh(row.account_id)
        messages.success(request,'Ketentuan gratis disimpan.');return redirect('panel:package_account',pk=grant.account_id)
    from .views import _ctx
    return render(request,'panel/package_form.html',_ctx(title='Edit gratis paket',form=form,account=grant.account))


@staff_member_required
def legacy_redirect(request,**kwargs):return redirect('panel:package_grants')
