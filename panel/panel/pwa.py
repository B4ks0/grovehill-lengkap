"""Public installation assets for the local instructor panel; no database reads."""
from pathlib import Path
from django.http import HttpResponse, JsonResponse
from django.views.decorators.http import require_safe

_ASSETS = Path(__file__).resolve().parent / 'static' / 'panel' / 'pwa'

@require_safe
def health(request):
    """Probe server reachability without a database login or private data."""
    response = JsonResponse({'service': 'grovehill-panel', 'reachable': True})
    response['Cache-Control'] = 'no-store, max-age=0'
    return response

@require_safe
def manifest(request):
    response = JsonResponse({
        'id': '/grovehill-panel',
        'name': 'Grovehill Panel',
        'short_name': 'Grovehill',
        'description': 'Panel instruktur Grovehill untuk pelajar, sesi belajar, dan administrasi.',
        'lang': 'id',
        'start_url': '/?source=app',
        'scope': '/',
        'display': 'standalone',
        'background_color': '#f3f5f9',
        'theme_color': '#111f37',
        'icons': [
            {'src': '/static/panel/pwa/icon-192.png', 'sizes': '192x192', 'type': 'image/png', 'purpose': 'any'},
            {'src': '/static/panel/pwa/icon-512.png', 'sizes': '512x512', 'type': 'image/png', 'purpose': 'any'},
            {'src': '/static/panel/pwa/icon-maskable-512.png', 'sizes': '512x512', 'type': 'image/png', 'purpose': 'maskable'},
        ],
    }, content_type='application/manifest+json')
    response['Cache-Control'] = 'no-cache'
    return response

@require_safe
def service_worker(request):
    response = HttpResponse((_ASSETS / 'service-worker.js').read_text(), content_type='application/javascript')
    response['Service-Worker-Allowed'] = '/'
    response['Cache-Control'] = 'no-cache, no-store, must-revalidate'
    response['X-Content-Type-Options'] = 'nosniff'
    return response

@require_safe
def offline(request):
    response = HttpResponse((_ASSETS / 'offline.html').read_text(), content_type='text/html')
    response['Cache-Control'] = 'no-cache'
    return response
