"""Skip redundant package rebuilds; never cache payment amounts or HTML.

A single read checks the source tables on each financial GET. A changed source,
a new WITA day, explicit refresh, or the two-minute safety interval rebuilds the
packages. Normal reads still query current invoices directly from Hostinger.
"""
from threading import RLock
from time import monotonic

from django.db import connection
from django.utils import timezone

from . import models

_lock = RLock()
_last_revision = None
_last_refresh = 0.0
SAFETY_INTERVAL = 120


def source_revision():
    tables = (
        models.ReportCardAppStudent, models.Users,
        models.ReportCardAppLessonsession, models.ReportCardAppClassattendance,
        models.ReportCardAppClassgroup, models.ReportCardAppClassschedule,
        models.Partner, models.BillingAccount, models.BillingGrant,
        models.BillingOverride, models.ReportCardAppPayment, models.PartnerBill,
    )
    fields = []
    for model in tables:
        names = {field.name for field in model._meta.fields}
        timestamp = 'updated_at' if 'updated_at' in names else 'created_at'
        table = connection.ops.quote_name(model._meta.db_table)
        fields.extend((f'(SELECT COUNT(*) FROM {table})',
                       f'(SELECT MAX({timestamp}) FROM {table})'))
    with connection.cursor() as cursor:
        cursor.execute('SELECT ' + ','.join(fields))
        return (timezone.now().date(), *cursor.fetchone())


def refresh_if_needed(*, force=False):
    """A failed rebuild is never marked successful. Explicit writes use refresh()."""
    global _last_revision, _last_refresh
    from .package_billing import refresh
    with _lock:
        revision = source_revision()
        if not force and revision == _last_revision and monotonic() - _last_refresh < SAFETY_INTERVAL:
            return False
        refresh(provision=True)
        # Provisioning can create accounts and invoices; remember the committed state.
        _last_revision = source_revision()
        _last_refresh = monotonic()
        return True
