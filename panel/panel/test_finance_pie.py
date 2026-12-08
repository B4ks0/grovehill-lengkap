from datetime import date
from django.test import SimpleTestCase
from .dashboard_stats import _sumber_penghasilan, _ringkasan_keuangan
from .dashboard_finance_filter import filter_rows

class IncomePieTests(SimpleTestCase):
    def row(self, name='1B', paid=0, **extra):
        row=dict(jenis='murid',id=1,sid=1,gid=5,nama='Murid',grup=name,program='Kelas Reguler',
                 tahun=2026,bulan='November',ym=2026*12+10,jumlah=150000,dibayar=paid,
                 sisa=max(150000-paid,0),status='lunas' if paid==150000 else 'belum',
                 gratis=False,nonaktif=False,tanggal_bayar=None,periode='Paket 2')
        row['jumlah'] = max(150000, paid)
        row.update(extra)
        row['sisa'] = max(row['jumlah'] - paid, 0)
        return row
    def test_paid_partial_and_unpaid_invoices_are_partitioned_and_private_packages_merge(self):
        rows=[self.row(paid=150000),self.row(name='1A',paid=50000),self.row(paid=0),
              self.row(name='Privat · paket A',paid=500000,program='Privat',gid=None),
              self.row(name='Privat · paket B',paid=800000,program='Privat',gid=None)]
        pie=_sumber_penghasilan(rows)
        self.assertEqual(pie['total'],1750000)
        self.assertEqual({s['nama']:s['jumlah'] for s in pie['segments']},
                         {'Privat':1300000,'1B':300000,'1A':150000})
        self.assertEqual(sum(s['jumlah'] for s in pie['segments']),pie['total'])
    def test_unpaid_month_still_has_a_pie(self):
        pie = _sumber_penghasilan([self.row()])
        self.assertEqual(pie['total'],150000)
        self.assertTrue(pie['segments'][0]['full'])
    def test_zero_value_or_empty_month_has_no_slices(self):
        self.assertEqual(_sumber_penghasilan([self.row(jumlah=0)]),{'total':0,'segments':[]})
    def test_one_source_is_a_full_circle_not_a_degenerate_arc(self):
        self.assertTrue(_sumber_penghasilan([self.row(paid=150000)])['segments'][0]['full'])
    def test_partner_income_uses_class_name(self):
        pie=_sumber_penghasilan([self.row(name='PPA',paid=1000000,jenis='lembaga',program='Kelas Mitra',gid=3)])
        self.assertEqual(pie['segments'][0]['nama'],'PPA')
    def test_each_month_pie_equals_existing_invoice_total(self):
        rows=[self.row(paid=150000),self.row(paid=800000,bulan='Oktober',ym=2026*12+9)]
        summary=_ringkasan_keuangan(rows,date(2026,11,1))
        for month in summary['grafik']:
            self.assertEqual(month['detail']['penghasilan']['total'],month['detail']['total']['ditagih'])
        self.assertEqual(summary['grafik'][-1]['detail']['penghasilan']['total'],150000)

    def test_class_filter_is_applied_before_slicing(self):
        rows = [self.row(), self.row(name='1A', gid=4), self.row(name='Privat', program='Privat', gid=None)]
        pie = _sumber_penghasilan(filter_rows(rows, {'kelas:5'}))
        self.assertEqual(pie['total'], 150000)
        self.assertEqual([s['nama'] for s in pie['segments']], ['1B'])
