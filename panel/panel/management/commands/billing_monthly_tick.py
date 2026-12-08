"""Idempotent month rollover; regular/free packages are deliberately excluded."""
from django.core.management.base import BaseCommand
from django.db import connection, transaction
from django.utils import timezone

class Command(BaseCommand):
    help = 'Terbitkan tagihan kalender mitra yang sudah jatuh pada bulan berjalan.'
    def handle(self, *args, **options):
        with transaction.atomic(), connection.cursor() as cursor:
            cursor.execute('CALL gh_refresh_calendar_partner_billing(%s,%s)', [None, timezone.now().date()])
            while cursor.nextset():
                pass
        self.stdout.write(self.style.SUCCESS('Tagihan bulanan mitra telah diperiksa; paket reguler tidak diubah.'))
