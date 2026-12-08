from datetime import date
from django.http import QueryDict
from django.test import SimpleTestCase, RequestFactory
from .student_growth import summarize
from .dashboard_live import prepare_context

class StudentGrowthTests(SimpleTestCase):
    today=date(2026,10,31)
    groups=[{'id':4,'label':'1A'},{'id':5,'label':'1B'}]
    def row(self,day,cohort,n,active=None):
        return {'recorded_on':day,'cohort':cohort,'added':n,'active':n if active is None else active,'group_name':None}
    def data(self):
        return [self.row(date(2026,9,1),'kelas:4',3,2),self.row(date(2026,10,1),'kelas:5',4),self.row(date(2026,10,20),'privat',2)]
    def summary(self,query='',rows=None):
        return summarize(QueryDict(query),self.data() if rows is None else rows,self.groups,self.today)
    def test_month_baseline_and_percentage(self):
        s=self.summary('growth_period=month')
        self.assertEqual((s['before'],s['added'],s['total']),(3,6,9))
        self.assertEqual(s['percent'],200)
        self.assertEqual(s['active_now'],8)
        self.assertEqual(sum(r['added'] for r in s['rows']),6)
        self.assertEqual(s['rows'][-1]['total'],9)
    def test_all_records_include_inactive_and_do_not_need_payment(self):
        s=self.summary()
        self.assertEqual((s['before'],s['added'],s['total']),(0,9,9))
        self.assertIsNone(s['percent'])
    def test_class_and_private_combination(self):
        s=self.summary('growth_filter=1&growth_class=kelas%3A5&growth_class=privat')
        self.assertEqual(s['total'],6)
        self.assertEqual(s['active_now'],6)
    def test_unchecked_all_means_zero_not_all(self):
        s=self.summary('growth_filter=1');self.assertEqual(s['total'],0);self.assertFalse(s['has_data'])
    def test_duplicate_or_invalid_filters_do_not_duplicate_students(self):
        s=self.summary('growth_filter=1&growth_class=kelas%3A5&growth_class=kelas%3A5&growth_class=invalid')
        self.assertEqual(s['total'],4)
    def test_unknown_and_future_dates_not_invented(self):
        s=self.summary(rows=[self.row(None,'privat',2),self.row(date(2026,11,1),'privat',3)])
        self.assertEqual(s['total'],0);self.assertEqual(s['missing'],2);self.assertEqual(s['future'],3)
    def test_custom_range_counts_baseline_correctly(self):
        s=self.summary('growth_period=custom&growth_from=2026-10-10&growth_to=2026-10-31')
        self.assertEqual((s['before'],s['added'],s['total']),(7,2,9))
    def test_reversed_or_invalid_dates_have_clear_fallback(self):
        s=self.summary('growth_period=custom&growth_from=bad&growth_to=2026-10-31')
        self.assertTrue(s['warning']);self.assertEqual(s['total'],9)
        s=self.summary('growth_period=custom&growth_from=2026-10-31&growth_to=2026-10-10')
        self.assertTrue(s['warning']);self.assertEqual(s['added'],2)
    def test_dates_in_same_cohort_count_once_independently_of_active_status(self):
        s=self.summary(rows=[self.row(date(2026,10,30),'kelas:5',2,1)])
        self.assertEqual(s['total'],2);self.assertEqual(s['active_now'],1)
    def test_archived_classes_have_no_operational_class_name_in_filter(self):
        s=self.summary(rows=[self.row(date(2026,5,1),'arsip',2,0)])
        archive=next(c for c in s['choices'] if c['value']=='arsip')
        self.assertEqual(archive['label'],'Riwayat kelas nonaktif');self.assertEqual(s['total'],2)
    def test_growth_and_finance_filters_preserve_each_other(self):
        r=RequestFactory().get('/?growth_filter=1&growth_class=kelas%3A5&filter_keuangan=1&keuangan_kelas=privat')
        c=prepare_context(r,{'data_unavailable':False,'murid':{'kelompok':self.groups,'daftar':{}},'growth_rows':self.data()})
        self.assertIn(('keuangan_kelas','privat'),c['growth_finance_query'])
        self.assertIn(('growth_class','kelas:5'),c['finance_growth_query'])
        self.assertEqual(c['growth']['total'],4)

    def test_point_names_only_include_new_students_in_selected_date_and_class(self):
        import json
        rows=self.data()
        rows[0]['members_json']=json.dumps([{'id':1,'name':'Earlier student','class_label':'1A','active':0}])
        rows[1]['members_json']=json.dumps([{'id':n,'name':'Student '+str(n),'class_label':'1B','active':1} for n in range(2,6)])
        rows[2]['members_json']=json.dumps([{'id':6,'name':'Private A','class_label':'Privat','active':1}, {'id':7,'name':'Private B','class_label':'Privat','active':1}])
        s=self.summary('growth_filter=1&growth_class=kelas%3A5&growth_period=month',rows)
        point=next(r for r in s['rows'] if r['from']==date(2026,10,1))
        self.assertEqual(len(point['members']),point['added'])
        self.assertEqual({m['class_label'] for m in point['members']},{'1B'})
        self.assertEqual(point['members_id'],'growth-members-2026-10-01')
        self.assertFalse(next(r for r in s['rows'] if r['from']==date(2026,10,2))['members'])
        self.assertNotIn('members',rows[1])  # Reader data is not mutated.

    def test_member_json_is_safely_embedded_as_inert_data(self):
        import json
        from django.utils.html import json_script
        payload=[{'id':1,'name':'</script><img src=x onerror=alert(1)>','class_label':'1B','active':1}]
        encoded=str(json_script(payload,'growth-test'))
        self.assertNotIn('<img',encoded)
        self.assertIn('\\u003C',encoded)
        self.assertEqual(json.loads(encoded.split('>',1)[1].rsplit('<',1)[0]),payload)
