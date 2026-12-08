"""Shared Indonesian gender codes; accept known legacy codes without extra options."""
from django import forms

GENDER_CHOICES = [('L', 'Laki-laki'), ('P', 'Perempuan')]
GENDER_LABELS = dict(GENDER_CHOICES)

def normalize_gender(value):
    raw = str(value or '').strip()
    return {'L':'L', 'M':'L', 'MALE':'L', 'LAKI-LAKI':'L',
            'P':'P', 'F':'P', 'FEMALE':'P', 'PEREMPUAN':'P'}.get(raw.upper(), raw)

class GenderChoiceField(forms.ChoiceField):
    def __init__(self, *args, **kwargs):
        kwargs.setdefault('choices', [('', 'Belum diisi')] + GENDER_CHOICES)
        super().__init__(*args, **kwargs)

    def clean(self, value):
        return super().clean(normalize_gender(value))
