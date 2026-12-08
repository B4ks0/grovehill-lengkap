"""Fresh same-origin login tokens; CSRF enforcement stays enabled."""
from django.http import JsonResponse
from django.middleware.csrf import get_token
from django.shortcuts import render
from django.views.decorators.cache import never_cache
from django.views.decorators.http import require_GET


@require_GET
@never_cache
def login_token(request):
    return JsonResponse({'token': get_token(request)})


@never_cache
def csrf_failure(request, reason=''):
    return render(request, 'registration/csrf_failure.html', status=403)
