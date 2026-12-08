from django.apps import apps


def pendaftar_baru(request):
    """Jumlah pendaftar berstatus 'new' (calon murid dari form konsultasi yang
    belum diproses) untuk badge sidebar. Defensif: apa pun gagal -> 0, jangan
    sampai menjatuhkan render halaman (termasuk halaman login)."""
    try:
        if not getattr(request, 'user', None) or not request.user.is_authenticated:
            return {'pendaftar_baru': 0}
        if hasattr(request, '_pendaftar_baru'):
            return {'pendaftar_baru': request._pendaftar_baru}
        Inquiry = apps.get_model('panel', 'Inquiries')
        return {'pendaftar_baru': Inquiry.objects.filter(status='new').count()}
    except Exception:
        return {'pendaftar_baru': 0}
