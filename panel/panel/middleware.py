"""Coba-ulang otomatis saat koneksi MySQL remote putus sesaat (errno 2006/2013).

Koneksi tablet -> server database sering putus sepersekian detik di tengah query.
Untuk request baca (GET/HEAD) yang aman diulang, coba beberapa kali dengan koneksi segar
sebelum menyerah, supaya user tidak melihat halaman 500 gara-gara jaringan cegukan.
"""
import time

from django.db import OperationalError, close_old_connections, connections


class DbRetryMiddleware:
    RETRYABLE = {2006, 2013}  # server gone away / lost connection
    MAX_ATTEMPTS = 3          # 1 percobaan awal + 2 ulang

    def __init__(self, get_response):
        self.get_response = get_response

    def _reset(self):
        for conn in connections.all():
            try:
                conn.close()
            except Exception:
                pass
        close_old_connections()

    def __call__(self, request):
        safe = request.method in ('GET', 'HEAD')
        last = None
        for attempt in range(self.MAX_ATTEMPTS):
            try:
                return self.get_response(request)
            except OperationalError as e:
                code = e.args[0] if e.args and isinstance(e.args[0], int) else None
                if not (safe and code in self.RETRYABLE):
                    raise
                last = e
                self._reset()
                if attempt < self.MAX_ATTEMPTS - 1:
                    time.sleep(0.4 * (attempt + 1))  # jeda singkat sebelum coba lagi
        raise last


class PackageBillingMiddleware:
    """Check source revisions; rebuild only when needed, read payments live."""
    def __init__(self,get_response):self.get_response=get_response
    def __call__(self,request):
        if (request.method=='GET' and getattr(request.user,'is_staff',False)
                and (request.path=='/' or request.path.startswith(('/keuangan/','/kelas/','/m/payments','/mitra/','/paket-belajar/','/admin/panel/reportcardapppayment')))):
            from .billing_freshness import refresh_if_needed
            refresh_if_needed(force=request.GET.get('segar') == '1')
            request._package_billing_refreshed=True
        return self.get_response(request)
