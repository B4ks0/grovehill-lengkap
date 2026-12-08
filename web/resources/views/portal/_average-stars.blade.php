@php $starSummary = \App\Support\StudentStarSummary::forStudent($student); @endphp
<a href="{{ route('portal.bloom') }}" class="gh-home-average-stars" style="display:inline-flex;align-items:center;gap:6px;margin-top:8px;max-width:100%;font-size:13px;line-height:1.5;color:var(--gh-ink)"
   title="{{ $starSummary['count'] }} kemampuan dinilai · Buka penilaian Bloom">
    <span aria-hidden="true" style="color:#cf930c;font-size:17px">★</span>
    @if ($starSummary['average'] !== null)
        <strong style="font-weight:800">{{ number_format($starSummary['average'], 2) }}<span style="font-weight:500;color:var(--gh-muted)"> / 5</span></strong>
        <span style="color:var(--gh-muted)">Average stars</span>
        <span class="sr-only">· {{ $starSummary['count'] }} kemampuan dinilai</span>
    @else
        <span style="color:var(--gh-muted)">Belum dinilai</span>
    @endif
</a>
