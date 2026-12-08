from django.contrib import admin
from django.urls import include, path
from panel import pwa, login_security

urlpatterns = [
    path('accounts/login-token/', login_security.login_token, name='panel_login_token'),
    path('panel.webmanifest', pwa.manifest, name='panel_manifest'),
    path('panel-sw.js', pwa.service_worker, name='panel_service_worker'),
    path('panel-offline/', pwa.offline, name='panel_offline'),
    path('panel-health/', pwa.health, name='panel_health'),
    path('admin/', admin.site.urls),
    path('accounts/', include('django.contrib.auth.urls')),
    path('', include('panel.urls')),
]
