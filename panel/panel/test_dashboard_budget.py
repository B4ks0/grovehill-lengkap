"""Satu daftar keuangan mencakup paket terdaftar dan pembayaran tanpa duplikasi."""
from datetime import date
from django.test import SimpleTestCase
from .dashboard_stats import _gabung_paket, _ringkasan_keuangan


class DashboardBudgetTests(SimpleTestCase):
    today = date(2026,10,19)
    def pending(self, **extra):
        row=dict(id=4636,sid=65,gid=5,nama='Murid Contoh Satu',grup='1B',
                 package_no=1,session_quota=8,price=150000,is_free=False,
                 starts_on=date(2026,10,22),recognized_amount=0,recognized_invoice_id=None)
        row.update(extra);return row
    def invoice(self, **extra):
        row=dict(jenis='murid',id=107,sid=66,gid=5,nama='Murid Dua',grup='1B',program='Kelas Reguler',
                 ym=2026*12+9,bulan='Oktober',tahun=2026,jumlah=150000,dibayar=150000,
                 sisa=0,status='lunas',gratis=False,nonaktif=False,tanggal_bayar=None,periode='Paket 1')
        row.update(extra);return row
    def test_registered_package_in_same_list_graph_month_and_class(self):
        rows=_gabung_paket([], [self.pending()]);money=_ringkasan_keuangan(rows,self.today)
        self.assertEqual(money['piutang'],150000)
        self.assertEqual(money['tagih_ini'],150000)
        self.assertEqual(money['bayar_ini'],0)
        month=money['grafik'][-1]
        self.assertEqual(month['sisa'],150000)
        self.assertEqual(month['detail']['rows'][0]['nama'],'Murid Contoh Satu')
        self.assertEqual(month['detail']['per_kelas'][0]['ditagih'],150000)
        self.assertEqual(month['detail']['per_kelas'][0]['n'],1)
    def test_paid_package_appears_once(self):
        rows=_gabung_paket([self.invoice()], [self.pending(sid=66,recognized_amount=150000,recognized_invoice_id=107)])
        money=_ringkasan_keuangan(rows,self.today)
        self.assertEqual(len(rows),1)
        self.assertEqual(money['tagih_ini'],150000)
        self.assertEqual(money['bayar_ini'],150000)
        self.assertEqual(money['piutang'],0)
    def test_partial_payment_has_single_remaining(self):
        rows=_gabung_paket([self.invoice(dibayar=50000,sisa=100000,status='belum')], [self.pending(sid=66,recognized_amount=150000,recognized_invoice_id=107)])
        money=_ringkasan_keuangan(rows,self.today)
        self.assertEqual(len(rows),1)
        self.assertEqual(money['tagih_ini'],150000)
        self.assertEqual(money['bayar_ini'],50000)
        self.assertEqual(money['piutang'],100000)
    def test_price_difference_added_to_same_payment_row_without_mutating_database_input(self):
        invoice=self.invoice(jumlah=100000,dibayar=100000)
        rows=_gabung_paket([invoice], [self.pending(sid=66,recognized_amount=100000,recognized_invoice_id=107)])
        money=_ringkasan_keuangan(rows,self.today)
        self.assertEqual(len(rows),1)
        self.assertEqual(money['tagih_ini'],150000)
        self.assertEqual(money['bayar_ini'],100000)
        self.assertEqual(money['piutang'],50000)
        self.assertEqual(invoice['jumlah'],100000)
    def test_free_package_does_not_increase_totals(self):
        rows=_gabung_paket([], [self.pending(is_free=True)])
        money=_ringkasan_keuangan(rows,self.today)
        self.assertEqual(rows,[])
        self.assertEqual(money['piutang'],0)
        self.assertEqual(money['tagih_ini'],0)
    def test_prepaid_and_registered_children_share_one_class_total(self):
        rows=_gabung_paket([self.invoice()], [self.pending(),self.pending(id=4637,sid=66,recognized_amount=150000,recognized_invoice_id=107)])
        money=_ringkasan_keuangan(rows,self.today)
        self.assertEqual(money['tagih_ini'],300000)
        self.assertEqual(money['bayar_ini'],150000)
        self.assertEqual(money['piutang'],150000)
        classes=money['grafik'][-1]['detail']['per_kelas']
        self.assertEqual(len(classes),1)
        self.assertEqual(classes[0]['n'],2)
        self.assertEqual(classes[0]['ditagih'],300000)
    def test_financial_history_including_inactive_accounts_preserved(self):
        row=self.invoice(tahun=2025,bulan='Januari',ym=2025*12,nonaktif=True)
        money=_ringkasan_keuangan(_gabung_paket([row],[]),self.today)
        self.assertEqual(money['total_bayar'],150000)
        self.assertEqual(money['tahun_lalu_bayar'],150000)
        self.assertEqual(money['bayar_ini'],0)
