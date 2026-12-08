<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $assignment->title }} — Grovehill</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { background: #f8fafc; }

        /* Progress bar */
        .exam-progress-bar {
            position: fixed; top: 0; left: 0; right: 0; height: 3px;
            background: #e2e8f0; z-index: 100;
        }
        .exam-progress-fill {
            height: 100%; background: var(--gh-green);
            transition: width .3s ease;
        }

        /* Top bar — top: 3px to sit below the 3px progress bar */
        .exam-topbar {
            position: sticky; top: 3px; z-index: 50;
            background: #fff; border-bottom: 1px solid var(--gh-line);
            padding: 12px 16px;
            display: flex; align-items: center; justify-content: space-between; gap: 12px;
        }
        .exam-topbar-logo { font-size: 13px; font-weight: 900; color: var(--gh-ink); }
        .exam-topbar-meta { font-size: 12px; color: var(--gh-muted); font-weight: 600; }

        /* Question card */
        .exam-card {
            max-width: 680px; margin: 24px auto; padding: 0 16px 100px;
        }
        .exam-q-num {
            font-size: 11px; font-weight: 900; text-transform: uppercase;
            letter-spacing: .5px; color: var(--gh-muted); margin-bottom: 10px;
        }
        .exam-q-text {
            font-size: 18px; font-weight: 800; color: var(--gh-ink);
            line-height: 1.5; margin-bottom: 20px;
        }
        .exam-textarea {
            width: 100%; min-height: 160px; padding: 14px 16px;
            border: 1.5px solid var(--gh-line); border-radius: 16px;
            font-family: inherit; font-size: 15px; line-height: 1.6;
            color: var(--gh-ink); resize: vertical; background: #fff;
            transition: border-color .2s;
        }
        .exam-textarea:focus { outline: none; border-color: var(--gh-green); }
        /* Petunjuk per soal — sengaja lembut supaya tidak mencuri perhatian
           dari soalnya sendiri, tetapi tetap terbaca di layar HP. */
        .exam-petunjuk {
            margin: 8px 0 12px; padding: 10px 12px;
            background: var(--gh-yellow-bg, #FEF9E7);
            border-left: 3px solid var(--gh-yellow-dark, #B7791F);
            border-radius: 10px;
            font-size: 13px; line-height: 1.5;
            color: var(--gh-body, #475569);
        }
        .exam-petunjuk b { color: var(--gh-ink, #0f172a); }
        .exam-draft-hint {
            font-size: 11px; color: var(--gh-muted); margin-top: 6px;
            min-height: 16px; transition: opacity .2s;
        }

        /* Bottom nav */
        .exam-nav {
            position: fixed; bottom: 0; left: 0; right: 0;
            background: #fff; border-top: 1px solid var(--gh-line);
            padding: 12px 16px; display: flex; align-items: center; gap: 10px;
        }
        .exam-nav-dots {
            display: flex; gap: 5px; flex: 1; justify-content: center;
            flex-wrap: wrap;
        }
        .exam-dot {
            width: 10px; height: 10px; border-radius: 50%;
            background: #e2e8f0; cursor: pointer; transition: background .2s;
            border: none; padding: 0;
        }
        .exam-dot.answered { background: var(--gh-green); }
        .exam-dot.active   { background: var(--gh-ink); transform: scale(1.3); }
        .mcq-opt:has(input:checked) { border-color: var(--gh-green) !important; background: #f0fdf4 !important; }
        .mcq-opt:hover { border-color: #94a3b8; }

        /* Submitted view */
        .exam-submitted-card {
            max-width: 680px; margin: 32px auto; padding: 0 16px;
        }
        .exam-ans-item {
            background: #fff; border-radius: 16px; border: 1px solid var(--gh-line);
            padding: 16px; margin-bottom: 12px;
        }
        .exam-ans-num { font-size: 11px; font-weight: 900; color: var(--gh-muted); text-transform: uppercase; margin-bottom: 6px; }
        .exam-ans-q   { font-size: 14px; font-weight: 700; color: var(--gh-ink); margin-bottom: 8px; }
        .exam-ans-a   { font-size: 14px; color: var(--gh-body); line-height: 1.6; white-space: pre-wrap; }
        .exam-ans-empty { font-size: 13px; color: var(--gh-muted); font-style: italic; }

        .leave-modal {
            position: fixed; inset: 0; z-index: 220; display: none;
            align-items: center; justify-content: center; padding: 16px;
            background: rgba(15, 23, 42, .54);
        }
        .leave-modal.show { display: flex; }
        .leave-modal-card {
            width: min(100%, 420px); border-radius: 20px; background: #fff;
            border: 1px solid var(--gh-line); padding: 22px;
            box-shadow: 0 24px 70px rgba(15, 23, 42, .25);
        }
        .leave-modal-title { font-size: 18px; font-weight: 950; color: var(--gh-ink); }
        .leave-modal-copy { margin-top: 8px; font-size: 14px; line-height: 1.65; color: var(--gh-body); }
        .leave-modal-actions { display: flex; gap: 10px; margin-top: 18px; }
        .leave-modal-actions button { flex: 1; border-radius: 999px; padding: 12px 14px; font-size: 13px; font-weight: 900; }
        .leave-stay { border: 1px solid var(--gh-line); background: #fff; color: var(--gh-ink); }
        .leave-exit { border: 1px solid #fecaca; background: #fee2e2; color: #991b1b; }
        @media (max-width: 480px) {
            .leave-modal-actions { display: grid; }
        }
    </style>
</head>
<body>

@php
    $type      = $assignment->type ?? 'essay';
    $submitted = $submission !== null && $submission->submitted_at !== null;   // draf (submitted_at NULL) BUKAN pengumpulan
    $rawBrief  = $assignment->brief ?? '';
    // buang marker sumber materi dari teks instruksi (ditampilkan terpisah lewat partial 'sumber-materi')
    $rawBrief  = trim(preg_replace('/\s*\[\[\s*sumber\s*\|\s*\d+\s*\|\s*[^\]]+?\s*\]\]\s*/u', ' ', $rawBrief));
    $isQuiz    = $type === 'quiz';

    // Parse questions — JSON array preferred
    $questions = [];
    $jsonQ = json_decode($rawBrief, true);
    if (is_array($jsonQ)) {
        foreach ($jsonQ as $q) {
            $no = (int)($q['no'] ?? 0);
            if ($no > 0) $questions[$no] = $q; // full array: {soal, pilihan, jawaban, poin}
        }
    }
    if (empty($questions)) {
        preg_match_all('/(?:^|\n)\s*(\d+)\.\s*(.+?)(?=\n\s*\d+\.|$)/s', $rawBrief, $m);
        foreach ($m[1] as $i => $num) {
            $questions[(int)$num] = ['soal' => trim($m[2][$i])];
        }
    }
    if (empty($questions)) {
        $questions = [1 => ['soal' => trim($rawBrief) ?: 'Tulis jawabanmu.']];
    }
    ksort($questions);
    $total = count($questions);
    $qKeys = array_keys($questions);

    // Parse existing answers if submitted
    $savedAnswers = [];
    if ($submitted && $submission->response) {
        $decoded = json_decode($submission->response, true);
        $savedAnswers = is_array($decoded) ? $decoded : ['1' => $submission->response];
    }
@endphp

{{-- Progress bar (top) --}}
<div class="exam-progress-bar">
    <div class="exam-progress-fill" id="progress-fill" style="width: {{ $submitted ? '100' : round(100 / $total) }}%"></div>
</div>

{{-- Top bar --}}
<div class="exam-topbar" style="padding-top: 7px;">
    <a href="{{ route('portal.assignments') }}" class="flex items-center gap-1.5 text-[color:var(--gh-body)]" id="back-btn">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/>
        </svg>
        <span class="text-sm font-bold">Kembali</span>
    </a>
    <div class="text-center">
        <p class="exam-topbar-logo">{{ $assignment->title }}</p>
        <p class="exam-topbar-meta" id="q-counter">
            @if ($submitted) Sudah dikumpulkan @else Soal 1 dari {{ $total }} @endif
        </p>
    </div>
    <div style="width:72px"></div>{{-- spacer --}}
</div>

@if ($submitted)
{{-- ─── SUBMITTED VIEW ─── --}}
<div class="exam-submitted-card">
    <div class="gh-card mb-4 bg-[var(--gh-mint)] p-4 text-center">
        <p class="text-2xl">✅</p>
        <p class="mt-2 font-black text-[color:var(--gh-green-dark)]">Tugas sudah dikumpulkan</p>
        <p class="mt-1 text-xs text-[color:var(--gh-green-dark)]">{{ $submission->submitted_at?->locale('id')->translatedFormat('d M Y, H:i') }}</p>
        @if ($submission->score !== null)
            <p class="mt-2 inline-block rounded-full bg-white px-4 py-1 text-lg font-black text-[color:var(--gh-green-dark)]">Nilai: {{ $submission->score }} poin</p>
        @endif
        @if ($submission->feedback)
            <div class="mt-3 rounded-[12px] bg-white p-3 text-left">
                <p class="text-xs font-black text-[color:var(--gh-ink)]">Feedback dari teacher</p>
                <p class="mt-1 text-sm text-[color:var(--gh-body)]">{{ $submission->feedback }}</p>
            </div>
        @endif
    </div>

    @include('portal.partials.sumber-materi')

    @foreach ($questions as $num => $qData)
        @php
            $qText   = is_array($qData) ? ($qData['soal'] ?? '') : $qData;
            $choices = is_array($qData) ? ($qData['pilihan'] ?? []) : [];
            $correct = is_array($qData) ? ($qData['jawaban'] ?? '') : '';
            $given   = $savedAnswers[(string)$num] ?? '';
            $isRight = $isQuiz && $correct && strtoupper(trim($given)) === strtoupper(trim($correct));
        @endphp
        <div class="exam-ans-item">
            <p class="exam-ans-num">Soal {{ $num }}</p>
            <p class="exam-ans-q">{{ $qText }}</p>
            @if ($isQuiz && !empty($choices))
                @foreach (['A','B','C','D'] as $ci => $lbl)
                    @if (!empty($choices[$ci]))
                        @php
                            $chosen   = strtoupper(trim($given)) === $lbl;
                            $isCorr   = strtoupper(trim($correct)) === $lbl;
                            $bg = $chosen ? ($isRight ? '#dcfce7' : '#fee2e2') : ($isCorr && $given ? '#f0fdf4' : '#f8fafc');
                            $border = $chosen ? ($isRight ? '#86efac' : '#fca5a5') : '#e2e8f0';
                        @endphp
                        <div style="display:flex;align-items:center;gap:8px;border-radius:8px;border:1.5px solid {{ $border }};background:{{ $bg }};padding:8px 10px;margin-top:6px;font-size:13px;">
                            <span style="font-weight:900;min-width:18px;color:{{ $chosen ? '#0f172a' : '#94a3b8' }}">{{ $lbl }}.</span>
                            <span>{{ $choices[$ci] }}</span>
                            @if ($chosen)<span style="margin-left:auto;font-weight:900">{{ $isRight ? '✓' : '✗' }}</span>@endif
                            @if (!$chosen && $isCorr && $given)<span style="margin-left:auto;font-size:11px;color:#16a34a;font-weight:700">Jawaban benar</span>@endif
                        </div>
                    @endif
                @endforeach
            @elseif ($given)
                <p class="exam-ans-a">{{ $given }}</p>
            @else
                <p class="exam-ans-empty">— tidak dijawab —</p>
            @endif
        </div>
    @endforeach
</div>

@else
{{-- ─── EXAM VIEW ─── --}}

{{-- Confirmation modal --}}
<div id="confirm-modal" class="fixed inset-0 z-[200] hidden items-center justify-center p-4" style="background:rgba(0,0,0,.5)">
    <div class="w-full max-w-sm rounded-[24px] bg-white p-6 shadow-2xl">
        <p class="text-lg font-black text-[color:var(--gh-ink)]">Kumpulkan jawaban?</p>
        <p class="mt-1 text-sm text-[color:var(--gh-body)]" id="unanswered-hint"></p>
        <div class="mt-5 flex gap-3">
            <button onclick="closeConfirm()" class="flex-1 rounded-full border border-[var(--gh-line)] py-3 text-sm font-black">Cek Dulu</button>
            <button onclick="doSubmit()" class="gh-btn-green flex-1 py-3 text-sm">Ya, Kumpulkan!</button>
        </div>
    </div>
</div>

{{-- Leave warning modal --}}
<div id="leave-modal" class="leave-modal" role="dialog" aria-modal="true" aria-labelledby="leave-modal-title">
    <div class="leave-modal-card">
        <p class="leave-modal-title" id="leave-modal-title">Yakin mau keluar?</p>
        <p class="leave-modal-copy">
            Jawaban yang belum dikumpulkan belum tersimpan sebagai hasil tugas. Kalau keluar sekarang, kamu mungkin perlu membuka ulang halaman dan mengecek jawaban dari draft lokal sebelum submit.
        </p>
        <div class="leave-modal-actions">
            <button type="button" class="leave-stay" onclick="cancelLeave()">Tetap kerjakan</button>
            <button type="button" class="leave-exit" onclick="confirmLeave()">Keluar tanpa submit</button>
        </div>
    </div>
</div>

<form id="exam-form" method="POST" action="{{ route('submissions.store') }}">
@csrf
<input type="hidden" name="assignment_id" value="{{ $assignment->id }}">

<div class="exam-card" id="exam-card">
    <div class="mb-4">
        @include('portal.partials.assignment-rules', ['type' => $isQuiz ? 'quiz' : 'essay'])
    </div>

    @include('portal.partials.sumber-materi')

    @foreach ($questions as $num => $qData)
    @php
        $qText   = is_array($qData) ? ($qData['soal'] ?? '') : $qData;
        $choices = is_array($qData) ? ($qData['pilihan'] ?? []) : [];
        $poin    = is_array($qData) ? ($qData['poin'] ?? null) : null;
    @endphp
    <div class="exam-q-wrap" data-q="{{ $num }}" style="{{ $num !== $qKeys[0] ? 'display:none' : '' }}">
        <p class="exam-q-num">{{ $isQuiz ? '🧩' : '📝' }} Soal {{ $num }} dari {{ $total }}{{ $poin ? " · {$poin} poin" : '' }}</p>
        <p class="exam-q-text">{{ $qText }}</p>
        @if (!empty($qData['petunjuk']))
            <p class="exam-petunjuk">💡 {{ $qData['petunjuk'] }}</p>
        @endif

        @if ($isQuiz && !empty($choices))
            {{-- MCQ: radio buttons --}}
            <div id="mcq-{{ $num }}" style="display:flex;flex-direction:column;gap:10px;">
                @foreach (['A','B','C','D'] as $ci => $lbl)
                    @if (!empty($choices[$ci]))
                    <label style="display:flex;align-items:center;gap:12px;border:1.5px solid var(--gh-line);border-radius:14px;padding:12px 14px;cursor:pointer;background:#fff;transition:border-color .15s;" class="mcq-opt" data-q="{{ $num }}" data-lbl="{{ $lbl }}">
                        <input type="radio" name="answers[{{ $num }}]" value="{{ $lbl }}" id="ans-{{ $num }}-{{ $lbl }}"
                               onchange="onAnswer({{ $num }}, '{{ $lbl }}')"
                               style="width:18px;height:18px;accent-color:var(--gh-green);flex-shrink:0;">
                        <span style="font-weight:700;color:#64748b;min-width:20px;font-size:13px;">{{ $lbl }}.</span>
                        <span style="font-size:14px;color:#0f172a;">{{ $choices[$ci] }}</span>
                    </label>
                    @endif
                @endforeach
            </div>
        @else
            {{-- Essay: textarea --}}
            <textarea
                class="exam-textarea"
                name="answers[{{ $num }}]"
                id="ans-{{ $num }}"
                placeholder="Tulis jawabanmu di sini..."
                rows="6"
                oninput="onAnswer({{ $num }}, this.value)"
            ></textarea>
        @endif
        <p class="exam-draft-hint" id="hint-{{ $num }}"></p>
    </div>
    @endforeach
</div>

{{-- Bottom nav --}}
<div class="exam-nav">
    <button type="button" id="btn-prev" onclick="navigate(-1)"
        class="gh-pill rounded-full bg-[var(--gh-cream)] px-4 py-2.5 text-sm font-black text-[color:var(--gh-ink)]">
        ← Prev
    </button>

    <div class="exam-nav-dots" id="dots">
        @foreach ($questions as $num => $q)
            <button type="button" class="exam-dot {{ $num === $qKeys[0] ? 'active' : '' }}"
                    id="dot-{{ $num }}" onclick="goTo({{ $num }})"></button>
        @endforeach
    </div>

    <button type="button" id="btn-next" onclick="navigate(1)"
        class="gh-btn-green rounded-full px-4 py-2.5 text-sm">
        Lanjut →
    </button>
    <button type="button" id="btn-submit" onclick="showConfirm()"
        class="gh-btn-green rounded-full px-4 py-2.5 text-sm hidden">
        Kumpulkan ✓
    </button>
</div>

</form>
@endif

<script>
const DRAFT_KEY = 'exam_draft_{{ $assignment->id }}';
const TOTAL     = {{ $total }};
const KEYS      = @json($qKeys);
const EXIT_URL  = @json(route('portal.assignments'));
const KEEPALIVE_URL = @json(route('portal.keepalive'));
const DRAFT_URL   = @json(route('portal.assignments.draft', $assignment));
// Draf yang tersimpan di SERVER. Dipakai kalau localStorage kosong — misalnya
// murid pindah HP, atau membuka dari peramban lain di tengah sesi live.
const DRAFT_SERVER = @json($submission && ! $submission->submitted_at
    ? (json_decode($submission->response, true) ?: [])
    : []);
const CSRF = @json(csrf_token());
const LEAVE_WARNING_TEXT = 'Jawaban yang belum dikumpulkan belum tersimpan sebagai hasil tugas. Kalau keluar sekarang, kamu mungkin perlu mengulang atau mengecek ulang draft lokal.';

let current = KEYS[0];
let answers  = {};
let isSubmitting = false;
let allowLeave = false;
let pendingLeaveUrl = null;

// Load draft
try {
    let saved = JSON.parse(localStorage.getItem(DRAFT_KEY) || '{}');
    // localStorage kosong tetapi server punya draf → pakai punya server,
    // supaya ketikan tidak hilang saat murid berpindah perangkat.
    if (!Object.keys(saved).length && DRAFT_SERVER && Object.keys(DRAFT_SERVER).length) {
        saved = DRAFT_SERVER;
    }
    delete saved._slide;
    answers = saved;
    KEYS.forEach(k => {
        const savedAnswer = saved[k];
        if (!savedAnswer) return;

        const textEl = document.getElementById('ans-' + k);
        if (textEl) {
            textEl.value = savedAnswer;
            markAnswered(k);
            return;
        }

        const radioEl = document.getElementById('ans-' + k + '-' + savedAnswer);
        if (radioEl) {
            radioEl.checked = true;
            markAnswered(k);
        }
    });
} catch(e) {}

let jedaSimpan = null;

function saveDraft() {
    try { localStorage.setItem(DRAFT_KEY, JSON.stringify(answers)); } catch(e) {}
    // Kirim juga ke server, tetapi ditahan 1,5 detik: menulis satu kalimat
    // bisa memicu puluhan ketukan, dan tidak perlu jadi puluhan permintaan.
    clearTimeout(jedaSimpan);
    jedaSimpan = setTimeout(kirimDraftKeServer, 1500);
}

function kirimDraftKeServer() {
    if (isSubmitting) return;
    fetch(DRAFT_URL, {
        method: 'POST',
        credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': CSRF,
                   'X-Requested-With': 'XMLHttpRequest' },
        body: JSON.stringify({ answers: answers, slide: 0 }),
    }).then(function (r) {
        // 409 = sesi live sudah ditutup guru. Halamannya tidak berguna lagi.
        if (r.status === 409) {
            allowLeave = true;
            window.location.href = EXIT_URL;
        }
    }).catch(function () { /* jaringan putus: draf lokal tetap aman */ });
}

// Simpan sekali lagi saat halaman ditinggalkan, supaya ketukan terakhir ikut.
window.addEventListener('pagehide', function () {
    if (isSubmitting) return;
    try {
        navigator.sendBeacon(DRAFT_URL, new Blob(
            [JSON.stringify({ answers: answers, slide: 0, _token: CSRF })],
            { type: 'application/json' }));
    } catch (e) {}
});

function clearDraft() {
    try { localStorage.removeItem(DRAFT_KEY); } catch(e) {}
}

function keepSessionAlive() {
    if (isSubmitting) return;
    fetch(KEEPALIVE_URL, {
        method: 'GET',
        credentials: 'same-origin',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
    }).catch(() => {});
}

function onAnswer(num, val) {
    answers[num] = val;
    saveDraft();
    markAnswered(num);
    const hint = document.getElementById('hint-' + num);
    if (hint) { hint.textContent = 'Draft tersimpan ✓'; hint.style.opacity = '1'; }
}

function markAnswered(num) {
    const dot = document.getElementById('dot-' + num);
    if (!dot) return;
    dot.classList.toggle('answered', isAnswerFilled(answers[num]));
}

function isAnswerFilled(value) {
    return value !== undefined && value !== null && String(value).trim() !== '';
}

function hasDraftAnswers() {
    return KEYS.some(k => isAnswerFilled(answers[k]));
}

function shouldWarnBeforeLeaving() {
    return !isSubmitting && !allowLeave && hasDraftAnswers();
}

function openLeaveModal(url) {
    pendingLeaveUrl = url || EXIT_URL;
    const modal = document.getElementById('leave-modal');
    modal.classList.add('show');
}

function cancelLeave() {
    pendingLeaveUrl = null;
    document.getElementById('leave-modal').classList.remove('show');
}

function confirmLeave() {
    allowLeave = true;
    window.location.href = pendingLeaveUrl || EXIT_URL;
}

function goTo(num) {
    // Hide current
    document.querySelector('[data-q="' + current + '"]').style.display = 'none';
    document.getElementById('dot-' + current)?.classList.remove('active');

    current = num;

    // Show target
    document.querySelector('[data-q="' + num + '"]').style.display = '';
    const dot = document.getElementById('dot-' + num);
    if (dot) { dot.classList.add('active'); }

    // Update counter
    const idx = KEYS.indexOf(num) + 1;
    document.getElementById('q-counter').textContent = 'Soal ' + idx + ' dari ' + TOTAL;

    // Progress bar
    document.getElementById('progress-fill').style.width = (idx / TOTAL * 100) + '%';

    // Prev/Next/Submit buttons
    document.getElementById('btn-prev').disabled = (idx === 1);
    document.getElementById('btn-prev').style.opacity = (idx === 1) ? '.4' : '1';
    const isLast = idx === TOTAL;
    document.getElementById('btn-next').classList.toggle('hidden', isLast);
    document.getElementById('btn-submit').classList.toggle('hidden', !isLast);

    window.scrollTo({ top: 0, behavior: 'smooth' });
}

function navigate(dir) {
    const idx = KEYS.indexOf(current);
    const next = KEYS[idx + dir];
    if (next !== undefined) goTo(next);
}

function showConfirm() {
    const unanswered = KEYS.filter(k => !(answers[k] && answers[k].trim()));
    const hint = document.getElementById('unanswered-hint');
    if (unanswered.length > 0) {
        hint.textContent = unanswered.length + ' soal belum dijawab (soal ' + unanswered.join(', ') + '). Tetap kumpulkan?';
    } else {
        hint.textContent = 'Semua ' + TOTAL + ' soal sudah dijawab. Jawaban tidak bisa diubah setelah dikumpulkan.';
    }
    const modal = document.getElementById('confirm-modal');
    modal.classList.remove('hidden');
    modal.classList.add('flex');
}

function closeConfirm() {
    document.getElementById('confirm-modal').classList.add('hidden');
    document.getElementById('confirm-modal').classList.remove('flex');
}

function doSubmit() {
    // Fill hidden inputs for unanswered questions (send empty string)
    KEYS.forEach(k => {
        const el = document.getElementById('ans-' + k);
        if (el && !el.value) el.value = '';
    });
    isSubmitting = true;
    allowLeave = true;
    document.getElementById('exam-form').submit();
}

// Init state
document.addEventListener('DOMContentLoaded', () => {
    const examForm = document.getElementById('exam-form');
    if (!examForm) {
        clearDraft();
        return;
    }

    goTo(KEYS[0]);
    keepSessionAlive();
    window.setInterval(keepSessionAlive, 10 * 60 * 1000);

    const backBtn = document.getElementById('back-btn');
    if (backBtn) {
        backBtn.addEventListener('click', (event) => {
            if (!shouldWarnBeforeLeaving()) return;
            event.preventDefault();
            openLeaveModal(backBtn.href);
        });
    }

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link || link.id === 'back-btn') return;
        if (link.target === '_blank' || link.hasAttribute('download')) return;
        if (!shouldWarnBeforeLeaving()) return;

        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin) return;

        event.preventDefault();
        openLeaveModal(link.href);
    });

    if (window.history && window.history.pushState) {
        window.history.replaceState({ examBase: true }, '', window.location.href);
        window.history.pushState({ examGuard: true }, '', window.location.href);
        window.addEventListener('popstate', () => {
            if (!shouldWarnBeforeLeaving()) {
                allowLeave = true;
                window.location.href = EXIT_URL;
                return;
            }
            window.history.pushState({ examGuard: true }, '', window.location.href);
            openLeaveModal(EXIT_URL);
        });
    }
});

window.addEventListener('beforeunload', (event) => {
    if (!shouldWarnBeforeLeaving()) return;
    event.preventDefault();
    event.returnValue = LEAVE_WARNING_TEXT;
    return LEAVE_WARNING_TEXT;
});
</script>
</body>
</html>
