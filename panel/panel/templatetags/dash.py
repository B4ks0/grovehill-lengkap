"""Filter kecil untuk dashboard: format Rupiah gaya Indonesia."""
from django import template

register = template.Library()


@register.filter
def rp(v):
    """1500000 → Rp1.500.000"""
    try:
        return 'Rp' + f"{int(v or 0):,}".replace(',', '.')
    except (TypeError, ValueError):
        return 'Rp0'


@register.filter
def rps(v):
    """Ringkas untuk label grafik: 1500000 → 1,5 jt · 300000 → 300 rb"""
    v = int(v or 0)
    if v >= 1_000_000:
        return (f"{v / 1_000_000:.1f}".rstrip('0').rstrip('.')).replace('.', ',') + ' jt'
    if v >= 1000:
        return f"{v // 1000} rb"
    return str(v)


@register.filter
def split_pairs(v):
    """'a:A,b:B' → [('a','A'), ('b','B')] (spasi ditulis sebagai _ di label)."""
    out = []
    for part in (v or '').split(','):
        if ':' in part:
            k, l = part.split(':', 1)
            out.append((k, l.replace('_', ' ')))
    return out


@register.filter
def rp_abs(v):
    try:
        return rp(abs(int(v or 0)))
    except (TypeError, ValueError):
        return 'Rp0'


@register.filter
def rp_signed(v):
    """Laba: −Rp150.000 untuk minus."""
    try:
        v = int(v or 0)
    except (TypeError, ValueError):
        return 'Rp0'
    return ('−' if v < 0 else '') + rp(abs(v))


@register.filter
def persen(a, b):
    try:
        return f"{round(int(a) * 100 / int(b))}%" if int(b) else '—'
    except (TypeError, ValueError, ZeroDivisionError):
        return '—'
