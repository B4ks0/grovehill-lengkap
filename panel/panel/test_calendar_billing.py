"""Calendar partner presentation must not reinterpret legacy regular packages."""
from datetime import date
from django.test import SimpleTestCase
from .models import Partner, PartnerBill
from .partners import kesepakatan_teks

class CalendarBillingTests(SimpleTestCase):
    def partner(self,cycle):
        return Partner(siklus=cycle,pertemuan_per_siklus=4,nilai_kesepakatan=1000000)
    def test_calendar_agreement_says_month_and_first_day(self):
        text=kesepakatan_teks(self.partner('kalender'))
        self.assertIn('per bulan',text);self.assertIn('tanggal 1',text)
        self.assertNotIn('per paket',text)
    def test_legacy_cycle_stays_quota_based(self):
        text=kesepakatan_teks(self.partner('bulanan'))
        self.assertIn('per paket',text);self.assertIn('mengikuti awal sesi',text)
    def test_calendar_period_never_needs_an_extra_package_query(self):
        bill=PartnerBill(siklus='kalender',bulan='November',tahun=2026,billing_package_id=99999)
        self.assertEqual(bill.periode,'November 2026')
    def test_legacy_unlinked_invoice_still_has_its_original_period(self):
        bill=PartnerBill(siklus='bulanan',bulan='Oktober',tahun=2026,billing_package_id=None)
        self.assertEqual(bill.periode,'Oktober 2026')
