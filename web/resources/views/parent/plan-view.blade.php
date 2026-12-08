<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Rencana Belajar — {{ $student->nickname ?? $student->name }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        /* Fade overlay + squircle */
        @keyframes _pv-spin  { to { transform:rotate(360deg); } }
        @keyframes _pv-color { 0%,33%{background:#54b948} 34%,66%{background:#29a9df} 67%,100%{background:#f5b61e} }
        #pv-loader {
            position:fixed; inset:0; z-index:9999;
            background:#fff; pointer-events:none;
            display:flex; align-items:center; justify-content:center;
            opacity:1; transition:opacity .35s ease;
        }
        #pv-loader.hidden-out { opacity:0; }
        #pv-loader .pvsq {
            width:52px; height:52px; border-radius:16px; background:#54b948;
            animation:_pv-spin .9s linear infinite,_pv-color 1.5s steps(1,end) infinite;
        }
        html, body {
            scrollbar-width: none;
            -ms-overflow-style: none;
            overflow-x: hidden;
        }
        html::-webkit-scrollbar,
        body::-webkit-scrollbar,
        *::-webkit-scrollbar {
            display: none;
            width: 0;
            height: 0;
        }
        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            background: #f8fafc;
            color: #0f172a;
            font-size: 14px;
            line-height: 1.6;
        }
        .toolbar {
            position: sticky; top: 0; z-index: 50;
            background: #fff; border-bottom: 1px solid #e2e8f0;
            padding: 10px 16px;
            display: flex; align-items: center; justify-content: space-between; gap: 10px;
        }
        .toolbar-back { font-size: 13px; font-weight: 700; color: #059669; text-decoration: none; }
        .btn-print {
            background: #0f172a; color: #fff; border: none; border-radius: 999px;
            padding: 8px 16px; font-size: 13px; font-weight: 700; cursor: pointer;
            display: flex; align-items: center; gap: 6px;
        }
        .doc {
            max-width: 600px; margin: 16px auto;
            background: #fff; border-radius: 16px;
            box-shadow: 0 4px 24px rgba(0,0,0,.08); overflow: hidden;
        }
        .doc-header { background: #059669; color: #fff; padding: 24px 20px 20px; }
        .doc-type { font-size: 11px; font-weight: 700; letter-spacing: 1px; text-transform: uppercase; color: #bbf7d0; margin-bottom: 6px; }
        .doc-title { font-size: 22px; font-weight: 900; line-height: 1.2; }
        .doc-sub { font-size: 13px; color: #bbf7d0; margin-top: 4px; }
        .level-strip { background: #047857; padding: 12px 20px; display: flex; align-items: center; gap: 16px; }
        .level-arrow { color: #6ee7b7; font-size: 20px; font-weight: 900; }
        .level-item .lbl { font-size: 10px; font-weight: 700; color: #6ee7b7; text-transform: uppercase; }
        .level-item .val { font-size: 18px; font-weight: 900; color: #fff; }
        .section { padding: 18px 20px; border-bottom: 1px solid #f1f5f9; }
        .section:last-child { border-bottom: none; }
        .section-title { font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: .8px; color: #94a3b8; margin-bottom: 10px; }
        .goal-box { background: #f0fdf4; border-left: 3px solid #059669; border-radius: 0 10px 10px 0; padding: 12px 14px; font-size: 13px; line-height: 1.7; }
        .skill-list { display: flex; flex-wrap: wrap; gap: 8px; }
        .skill-pill { background: #dcfce7; color: #166534; border-radius: 999px; padding: 4px 12px; font-size: 12px; font-weight: 700; }
        .routine-row { display: flex; gap: 10px; padding: 7px 0; border-bottom: 1px solid #f1f5f9; font-size: 13px; }
        .routine-row:last-child { border-bottom: none; }
        .routine-day { font-weight: 700; color: #059669; min-width: 70px; flex-shrink: 0; }
        .routine-val { color: #374151; }
        .note-box { background: #fefce8; border-left: 3px solid #eab308; border-radius: 0 10px 10px 0; padding: 12px 14px; font-size: 13px; line-height: 1.7; }
        .doc-footer { padding: 16px 20px; text-align: center; font-size: 11px; color: #94a3b8; background: #f8fafc; }
        @media print {
            body { background: #fff; }
            .toolbar { display: none !important; }
            .doc { max-width: 100%; margin: 0; border-radius: 0; box-shadow: none; }
            @page { size: A4; margin: 10mm 12mm; }
        }
        @media (max-width: 480px) {
            .doc { margin: 0; border-radius: 0; box-shadow: none; }
        }
</style>
</head>
<body>

{{-- Fade overlay + squircle --}}
<div id="pv-loader"><div class="pvsq"></div></div>

@php
    $studentText = fn ($value) => str_ireplace(['database backend', 'backend'], ['sistem Grovehill', 'sistem Grovehill'], (string) $value);
@endphp

<div class="toolbar">
    <a href="{{ route('parent.plan') }}" class="toolbar-back">← Rencana</a>
    <button class="btn-print" onclick="window.print()">
        <svg width="14" height="14" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.75 19.5m.97-5.671 2.27.227a2.25 2.25 0 0 1 1.944 2.244v1.529c0 1.035-.84 1.875-1.875 1.875h-.75a1.875 1.875 0 0 1-1.875-1.875v-1.529c0-1.058.77-1.966 1.811-2.116m4.72 5.644-.08-.011m0 0a1.875 1.875 0 0 1-3.72-.55m3.72.55.08.011m-.08-.011a1.875 1.875 0 0 0 3.718.552m-3.718-.552A1.875 1.875 0 0 1 12 17.25m4.72 2.394.08.011"/></svg>
        Cetak / PDF
    </button>
</div>

<div class="doc">
    <div class="doc-header">
        <div class="doc-type">Rencana Belajar Individual</div>
        <div class="doc-title">{{ $student->name }}</div>
        <div class="doc-sub">Grovehill &amp; Co · {{ $plan->review_on?->format('Review: d M Y') ?? '' }}</div>
    </div>

    <div class="level-strip">
        <div class="level-item"><div class="lbl">Level saat ini</div><div class="val">{{ $plan->current_level }}</div></div>
        <div class="level-arrow">→</div>
        <div class="level-item"><div class="lbl">Target</div><div class="val">{{ $plan->target_level }}</div></div>
    </div>

    <div class="section">
        <div class="section-title">Tujuan Utama</div>
        <div class="goal-box">{{ $studentText($plan->primary_goal) }}</div>
    </div>

    @if (!empty($plan->focus_skills))
    <div class="section">
        <div class="section-title">Fokus Skill</div>
        <div class="skill-list">
            @foreach ($plan->focus_skills as $skill)
                <span class="skill-pill">{{ $skill }}</span>
            @endforeach
        </div>
    </div>
    @endif

    @if (!empty($plan->weekly_routine))
    <div class="section">
        <div class="section-title">Rutinitas Mingguan</div>
        @foreach ($plan->weekly_routine as $day => $routine)
            <div class="routine-row">
                <span class="routine-day">{{ $day }}</span>
                <span class="routine-val">{{ $studentText($routine) }}</span>
            </div>
        @endforeach
    </div>
    @endif

    @if ($plan->teacher_note)
    <div class="section">
        <div class="section-title">Catatan Instruktur</div>
        <div class="note-box">{{ $studentText($plan->teacher_note) }}</div>
    </div>
    @endif

    <div class="doc-footer">
        Grovehill &amp; Co Independent Learning Center · kontak@example.com
    </div>
</div>

<script>
const pvFade = document.getElementById('pv-loader');

// Halaman dimuat → fade out putih (konten muncul)
window.addEventListener('DOMContentLoaded', () => {
    requestAnimationFrame(() => requestAnimationFrame(() => {
        if (pvFade) pvFade.classList.add('hidden-out');
    }));
});

// Klik "← Rencana" → fade in putih, lalu navigasi
const backLink = document.querySelector('a[href*="/orang-tua/rencana"]');
if (backLink) {
    backLink.addEventListener('click', e => {
        e.preventDefault();
        const url = backLink.href;
        if (pvFade) {
            pvFade.classList.remove('hidden-out');
            pvFade.style.pointerEvents = 'auto';
        }
        setTimeout(() => { window.location.href = url; }, 300);
    });
}
</script>
</body>
</html>
