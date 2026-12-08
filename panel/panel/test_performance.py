"""Freshness and batching regressions: no test writes to live Hostinger data."""
from datetime import date
from types import SimpleNamespace
from unittest.mock import patch
from django.test import SimpleTestCase, RequestFactory
from . import billing_freshness as freshness, dashboard_stats
from .middleware import PackageBillingMiddleware


class BillingFreshnessTests(SimpleTestCase):
    def setUp(self):
        self.saved = freshness._last_revision, freshness._last_refresh
        freshness._last_revision = None
        freshness._last_refresh = 0
        self.addCleanup(self.restore)
    def restore(self):
        freshness._last_revision, freshness._last_refresh = self.saved
    def test_unchanged_source_does_not_rebuild_packages(self):
        with patch.object(freshness,'source_revision',return_value=('revision',)), patch('panel.package_billing.refresh') as rebuild:
            self.assertTrue(freshness.refresh_if_needed())
            self.assertFalse(freshness.refresh_if_needed())
            rebuild.assert_called_once_with(provision=True)
    def test_changed_sources_rebuild_even_inside_interval(self):
        with patch.object(freshness,'source_revision',side_effect=[(1,),(1,),(2,),(2,)]), patch('panel.package_billing.refresh') as rebuild:
            freshness.refresh_if_needed()
            self.assertTrue(freshness.refresh_if_needed())
            self.assertEqual(rebuild.call_count,2)
    def test_failed_rebuild_is_not_remembered(self):
        with patch.object(freshness,'source_revision',return_value=(1,)), patch('panel.package_billing.refresh',side_effect=RuntimeError('disconnected')):
            with self.assertRaises(RuntimeError):freshness.refresh_if_needed()
            self.assertIsNone(freshness._last_revision)
    def test_safety_interval_rebuilds_external_changes_without_timestamp(self):
        freshness._last_revision=(1,);freshness._last_refresh=1
        with patch.object(freshness,'source_revision',return_value=(1,)), patch.object(freshness,'monotonic',return_value=200), patch('panel.package_billing.refresh') as rebuild:
            self.assertTrue(freshness.refresh_if_needed())
            rebuild.assert_called_once()
    def test_force_rebuilds_unchanged_source(self):
        with patch.object(freshness,'source_revision',return_value=(1,)), patch('panel.package_billing.refresh') as rebuild:
            freshness.refresh_if_needed();freshness.refresh_if_needed(force=True)
            self.assertEqual(rebuild.call_count,2)
    def test_post_and_anonymous_reads_never_run_engine(self):
        for method,staff in [('get',False),('post',True)]:
            request=getattr(RequestFactory(),method)('/');request.user=SimpleNamespace(is_staff=staff)
            with patch.object(freshness,'refresh_if_needed') as refresh:
                self.assertEqual(PackageBillingMiddleware(lambda r:'response')(request),'response')
                refresh.assert_not_called()
    def test_finance_read_checks_revision_and_marks_request(self):
        request=RequestFactory().get('/keuangan/');request.user=SimpleNamespace(is_staff=True)
        with patch.object(freshness,'refresh_if_needed',return_value=False) as refresh:
            PackageBillingMiddleware(lambda r:None)(request)
            refresh.assert_called_once_with(force=False)
            self.assertTrue(request._package_billing_refreshed)


class DashboardBatchTests(SimpleTestCase):
    def test_batches_with_bound_parameters_and_restores_dates(self):
        rows=[{'dataset':0,'payload':'{"n":2}','position':1},
              {'dataset':1,'payload':'{"tanggal":"2026-10-31","topik":"<script>"}','position':1}]
        with patch.object(dashboard_stats,'_q',return_value=rows) as query:
            result=dashboard_stats._batch_q([('SELECT COUNT(*) n WHERE id=%s',[7],['n'],''),
                ('SELECT tanggal,topik FROM sessions WHERE id=%s',[8],['tanggal','topik'],'tanggal')])
        self.assertEqual(query.call_count,1)
        sql,params=query.call_args.args
        self.assertEqual(params,[7,8]);self.assertIn('UNION ALL',sql)
        self.assertEqual(result[1][0]['tanggal'],date(2026,10,31))
        self.assertEqual(result[1][0]['topik'],'<script>')
    def test_empty_summary_does_not_invent_rows(self):
        with patch.object(dashboard_stats,'_q',return_value=[]):
            self.assertEqual(dashboard_stats._batch_q([('SELECT n FROM empty',[],['n'],'')]),[[]])

    def test_failed_connection_does_not_repeat_reads_for_other_sections(self):
        token = dashboard_stats._read_errors.set(['OperationalError'])
        try:
            # SimpleTestCase forbids DB access, so any cursor call fails this test.
            self.assertEqual(dashboard_stats._q('SELECT 1'), [])
        finally:
            dashboard_stats._read_errors.reset(token)
