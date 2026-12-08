"""Perilaku akses, pemulihan koneksi, dan pagination dashboard tanpa menulis DB."""
import json
from types import SimpleNamespace
from unittest.mock import patch

from django.contrib.auth.models import AnonymousUser
from django.test import RequestFactory, SimpleTestCase

from . import dashboard_live


class DashboardLiveTests(SimpleTestCase):
    def setUp(self):
        self.factory = RequestFactory()
        self.snapshot = {
            'data_unavailable': False, 'hari_ini_teks': '19 Oktober 2026',
            'uang': {'grafik': [], 'paket_belum_mulai': [
                {'id': n, 'account_id': n, 'package_no': 1, 'session_quota': 8,
                 'nama': 'Pelajar ' + str(n), 'grup': '1B', 'price': 150000,
                 'starts_on': None, 'is_free': False} for n in range(1, 18)]},
            'murid': {'daftar': {'new': 2}}, 'belajar': {}, 'nilai': {}, 'web': {},
        }
    def request(self, method='get', query=''):
        request = getattr(self.factory, method)('/dashboard/data/' + query)
        request.user = SimpleNamespace(is_authenticated=True)
        return request
    def result(self, request):
        with patch.object(dashboard_live.dashboard_stats, 'build', return_value=self.snapshot):
            return dashboard_live.data(request)
    def test_login_required(self):
        request = self.request(); request.user = AnonymousUser()
        response = dashboard_live.data(request)
        self.assertEqual(response.status_code, 302)
        self.assertIn('/accounts/login/', response['Location'])
    def test_post_not_allowed(self):
        self.assertEqual(self.result(self.request('post')).status_code, 405)
    def test_failed_read_returns_503_without_overwriting_last_data(self):
        self.snapshot = {'data_unavailable': True}
        response = self.result(self.request())
        self.assertEqual(response.status_code, 503)
        self.assertFalse(json.loads(response.content)['ok'])
        self.assertNotIn('html', json.loads(response.content))
        self.assertIn('no-store', response['Cache-Control'])
    def test_valid_fragment_and_no_private_response_cache(self):
        response = self.result(self.request())
        payload = json.loads(response.content)
        self.assertTrue(payload['ok'])
        self.assertIn('id="h-uang"', payload['html'])
        self.assertNotIn('rencana-paket', payload['html'])
        self.assertNotIn('Prediksi anggaran paket mendatang', payload['html'])
        self.assertNotIn('<script', payload['html'])
        self.assertIn('private', response['Cache-Control'])
        self.assertIn('no-store', response['Cache-Control'])
        self.assertEqual(payload['pendaftar_baru'], 2)
    def test_unchanged_snapshot_omits_fragment(self):
        first = json.loads(self.result(self.request()).content)
        second = json.loads(self.result(self.request(query='?version=' + first['version'])).content)
        self.assertEqual(first['version'], second['version'])
        self.assertNotIn('html', second)
        self.assertIn('checked_at', second)
    def test_changed_number_delivers_new_snapshot(self):
        first = json.loads(self.result(self.request()).content)
        self.snapshot['murid']['aktif'] = 99
        second = json.loads(self.result(self.request(query='?version=' + first['version'])).content)
        self.assertNotEqual(first['version'], second['version'])
        self.assertIn('99', second['html'])
    def test_no_separate_future_package_context(self):
        context = dashboard_live.prepare_context(self.request(), self.snapshot)
        self.assertNotIn('paket_mendatang', context)
        self.assertEqual(context['pendaftar_baru'], 2)
