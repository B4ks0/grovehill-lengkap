"""Cuplikan dashboard yang selalu dibaca dari Hostinger; polling tidak mengubah data."""
import hashlib
from datetime import datetime
from zoneinfo import ZoneInfo

from django.contrib.auth.decorators import login_required
from django.http import JsonResponse
from django.template.loader import render_to_string
from django.views.decorators.cache import never_cache
from django.views.decorators.http import require_GET

from . import dashboard_stats


def prepare_context(request, data):
    context = dict(data)
    if context.get('data_unavailable'):
        return context
    from .dashboard_finance_filter import selection, choices
    context['finance_choices'] = choices(selection(request.GET), groups=context['murid'].get('kelompok', []))
    context['finance_all'] = all(item['checked'] for item in context['finance_choices'])
    if 'growth_rows' in context:
        from .student_growth import summarize
        context['growth'] = summarize(request.GET, context.pop('growth_rows'), context['murid'].get('kelompok', []))
        context['growth_finance_query'] = [(k, value) for k, values in request.GET.lists() for value in values
                                           if k in ('filter_keuangan', 'keuangan_kelas')]
    context['finance_growth_query'] = [(k, v) for k, values in request.GET.lists() for v in values
                                      if k.startswith('growth_')]
    context['pendaftar_baru'] = context['murid']['daftar'].get('new', 0)
    request._pendaftar_baru = context['pendaftar_baru']
    return context


@never_cache
@login_required
@require_GET
def data(request):
    """Login wajib; jangan jalankan engine penagihan pada setiap polling."""
    from .dashboard_finance_filter import selection
    context = prepare_context(request, dashboard_stats.build(finance_selection=selection(request.GET)))
    if context.get('data_unavailable'):
        return JsonResponse({'ok': False, 'message': 'Koneksi Hostinger terganggu. Data terakhir tetap ditampilkan.'}, status=503)
    html = render_to_string('panel/_dashboard_content.html', context)
    version = hashlib.sha256(html.encode()).hexdigest()
    result = {'ok': True, 'version': version,
              'checked_at': datetime.now(ZoneInfo('Asia/Makassar')).isoformat(timespec='seconds'),
              'date_label': context['hari_ini_teks'],
              'pendaftar_baru': context['pendaftar_baru']}
    if request.GET.get('version') != version:
        result['html'] = html
    return JsonResponse(result)
