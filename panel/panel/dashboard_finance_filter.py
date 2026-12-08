"""Minimal class/private checklist for the existing dashboard finance section."""
from .models import ReportCardAppClassgroup


def selection(params):
    if params.get('filter_keuangan') != '1':
        return None
    return {value for value in params.getlist('keuangan_kelas')
            if value == 'privat' or (value.startswith('kelas:') and value[6:].isdigit())}


def filter_rows(rows, selected):
    if selected is None:
        return rows
    return [row for row in rows
            if ('privat' if row.get('program') == 'Privat' else 'kelas:' + str(row.get('gid'))) in selected]


def choices(selected, groups=None):
    if groups is None:
        groups = ReportCardAppClassgroup.objects.filter(is_active=1).order_by('name').values('id', 'name')
    items = [{'value': 'kelas:' + str(group['id']), 'label': group.get('name', group.get('label', ''))}
             for group in groups]
    items.append({'value': 'privat', 'label': 'Privat'})
    for item in items:
        item['checked'] = selected is None or item['value'] in selected
    return items
