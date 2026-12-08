from django.apps import AppConfig


class PanelConfig(AppConfig):
    name = 'panel'

    def ready(self):
        from django.db.models.signals import pre_save,post_save,post_delete
        from .models import ReportCardAppStudent,ReportCardAppLessonsession,ReportCardAppClassattendance,ReportCardAppClassgroup,Partner
        from .package_billing import refresh_after_source_change,capture_terms,apply_terms
        for model in [ReportCardAppClassgroup,Partner]:
            pre_save.connect(capture_terms,sender=model,dispatch_uid='billing-before-'+model._meta.model_name)
            post_save.connect(apply_terms,sender=model,dispatch_uid='billing-terms-'+model._meta.model_name)
        for model in [ReportCardAppStudent,ReportCardAppLessonsession,ReportCardAppClassattendance,ReportCardAppClassgroup,Partner]:
            post_save.connect(refresh_after_source_change,sender=model,dispatch_uid='billing-save-'+model._meta.model_name)
            post_delete.connect(refresh_after_source_change,sender=model,dispatch_uid='billing-delete-'+model._meta.model_name)
