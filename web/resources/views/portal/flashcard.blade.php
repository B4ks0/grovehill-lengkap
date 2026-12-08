<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $assignment->title }} - Grovehill</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        body { background:#f8fafc; }
        .flash-progress-bar{position:fixed;top:0;left:0;right:0;height:3px;background:#e2e8f0;z-index:100}
        .flash-progress-fill{height:100%;background:var(--gh-green);transition:width .25s ease}
        .flash-topbar{position:sticky;top:3px;z-index:50;background:#fff;border-bottom:1px solid var(--gh-line);padding:12px 16px;display:flex;align-items:center;justify-content:space-between;gap:12px}
        .flash-title{font-size:13px;font-weight:900;color:var(--gh-ink)}
        .flash-meta{font-size:12px;color:var(--gh-muted);font-weight:700}
        .flash-shell{max-width:760px;margin:20px auto 104px;padding:0 14px}
        .flash-card{background:#fff;border:1px solid var(--gh-line);border-radius:20px;padding:16px;box-shadow:0 12px 32px rgba(15,23,42,.06)}
        .flash-page{display:none}
        .flash-page.active{display:block}
        .flash-instruction{font-size:14px;line-height:1.6;color:var(--gh-body);margin:4px 0 16px}
        .flash-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px}
        .flash-col{display:grid;gap:10px}
        .flash-col-title{font-size:11px;font-weight:950;letter-spacing:.5px;text-transform:uppercase;color:var(--gh-muted)}
        .flash-btn{width:100%;min-height:58px;border:1.5px solid var(--gh-line);border-radius:16px;background:#fff;padding:11px 12px;text-align:center;font-size:15px;font-weight:850;color:var(--gh-ink);transition:transform .12s,border-color .4s,background .4s,color .4s}
        .flash-btn:disabled{opacity:1}
        .flash-btn.correct{color:#94a3b8 !important}
        .flash-btn.wrong{color:#94a3b8 !important}
        .flash-btn:active{transform:scale(.98)}
        .flash-left.active{border-color:var(--gh-blue);background:var(--gh-blue-bg)}
        .flash-right.active{border-color:var(--gh-blue);background:var(--gh-blue-bg)}
        .flash-left.answered{border-color:#bfdbfe;background:#eff6ff}
        .flash-left.correct{border-color:#86efac !important;background:#f0fdf4 !important;transition:border-color .2s,background .2s}
        .flash-left.wrong{border-color:#fca5a5;background:#fef2f2}
        .flash-right.used{opacity:.72}
        .flash-right.correct{border-color:#86efac !important;background:#f0fdf4 !important;transition:border-color .2s,background .2s}
        .flash-right.wrong{border-color:#fca5a5;background:#fef2f2}
        @keyframes flash-wrong-shake{0%,100%{transform:translateX(0)}20%,60%{transform:translateX(-5px)}40%,80%{transform:translateX(5px)}}
        .flash-shaking{animation:flash-wrong-shake .35s ease}
        .flash-small{display:block;margin-top:4px;font-size:11px;font-weight:800;color:var(--gh-muted)}
        .flash-nav{position:fixed;bottom:0;left:0;right:0;background:#fff;border-top:1px solid var(--gh-line);padding:12px 16px;display:flex;align-items:center;gap:10px}
        .flash-dots{display:flex;gap:6px;justify-content:center;flex:1}
        .flash-dot{width:10px;height:10px;border-radius:999px;border:0;background:#e2e8f0}
        .flash-dot.active{background:var(--gh-ink);transform:scale(1.25)}
        .flash-dot.done{background:var(--gh-green)}
        .flash-modal{position:fixed;inset:0;z-index:220;display:none;align-items:center;justify-content:center;padding:16px;background:rgba(15,23,42,.54)}
        .flash-modal.show{display:flex}
        .flash-modal-card{width:min(100%,420px);border-radius:22px;background:#fff;border:1px solid var(--gh-line);padding:22px;box-shadow:0 24px 70px rgba(15,23,42,.25)}
        .flash-modal-title{font-size:18px;font-weight:950;color:var(--gh-ink)}
        .flash-modal-copy{margin-top:8px;font-size:14px;line-height:1.65;color:var(--gh-body)}
        .flash-modal-actions{display:flex;gap:10px;margin-top:18px}
        .flash-modal-actions button{flex:1;border-radius:999px;padding:12px 14px;font-size:13px;font-weight:900}
        @media(max-width:560px){.flash-grid{gap:8px}.flash-card{padding:13px}.flash-btn{min-height:54px;font-size:14px}.flash-modal-actions{display:grid}}
    </style>
</head>
<body>
@php
    $submitted = $submission !== null && $submission->submitted_at !== null;   // draf (submitted_at NULL) BUKAN pengumpulan
    $rawBrief = $assignment->brief ?? '';
    $jsonCards = json_decode($rawBrief, true);
    $cards = [];
    $leftOf = function ($item) {
        return (string) ($item['indo'] ?? $item['indonesia'] ?? $item['id'] ?? $item['kata_id'] ?? $item['soal'] ?? '');
    };
    $rightOf = function ($item) {
        return (string) ($item['english'] ?? $item['inggris'] ?? $item['en'] ?? $item['kata_en'] ?? $item['jawaban'] ?? '');
    };
    if (is_array($jsonCards)) {
        foreach ($jsonCards as $index => $item) {
            if (!is_array($item)) continue;
            $no = (int) ($item['no'] ?? $item['number'] ?? ($index + 1));
            $indo = trim($leftOf($item));
            $english = trim($rightOf($item));
            if ($no > 0 && ($indo !== '' || $english !== '')) {
                $cards[$no] = [
                    'no' => $no,
                    'indo' => $indo ?: 'Kata '.$no,
                    'english' => $english ?: '-',
                    'poin' => $item['poin'] ?? 10,
                ];
            }
        }
    }
    if (empty($cards)) {
        $cards = [1 => ['no' => 1, 'indo' => trim($rawBrief) ?: 'apel', 'english' => 'apple', 'poin' => 10]];
    }
    ksort($cards);
    $pages = array_chunk($cards, 5, true);
    $total = count($cards);
    $totalPages = count($pages);
    $savedAnswers = [];
    if ($submitted && $submission->response) {
        $decoded = json_decode($submission->response, true);
        $savedAnswers = is_array($decoded) ? $decoded : [];
    }
    $correctCount = collect($cards)->filter(function ($card, $no) use ($savedAnswers) {
        $given = trim((string) ($savedAnswers[(string) $no] ?? ''));
        return $given !== '' && mb_strtolower($given) === mb_strtolower(trim((string) $card['english']));
    })->count();
@endphp

<div class="flash-progress-bar">
    <div class="flash-progress-fill" id="progress-fill" style="width: {{ $submitted ? '100' : round(100 / max($totalPages, 1)) }}%"></div>
</div>

<div class="flash-topbar">
    <a href="{{ route('portal.assignments') }}" class="flex items-center gap-1.5 text-[color:var(--gh-body)]" id="back-btn">
        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/>
        </svg>
        <span class="text-sm font-bold">Kembali</span>
    </a>
    <div class="text-center">
        <p class="flash-title">{{ $assignment->title }}</p>
        <p class="flash-meta" id="page-counter">{{ $submitted ? 'Sudah dikumpulkan' : 'Halaman 1 dari '.$totalPages }}</p>
    </div>
    <div style="width:72px"></div>
</div>

@if ($submitted)
    <main class="flash-shell">
        <div class="gh-card mb-4 bg-[var(--gh-mint)] p-4 text-center">
            <p class="mt-1 font-black text-[color:var(--gh-green-dark)]">Flashcard sudah dikumpulkan</p>
            <p class="mt-1 text-xs text-[color:var(--gh-green-dark)]">{{ $submission->submitted_at?->locale('id')->translatedFormat('d M Y, H:i') }}</p>
            <div class="mt-3 grid grid-cols-3 gap-2">
                <div class="rounded-[12px] bg-white p-3"><p class="text-lg font-black">{{ $total }}</p><p class="text-[10px] font-black uppercase text-[color:var(--gh-muted)]">Pasangan</p></div>
                <div class="rounded-[12px] bg-white p-3"><p class="text-lg font-black text-green-700">{{ $correctCount }}</p><p class="text-[10px] font-black uppercase text-green-700">Benar</p></div>
                <div class="rounded-[12px] bg-white p-3"><p class="text-lg font-black text-red-700">{{ max($total - $correctCount, 0) }}</p><p class="text-[10px] font-black uppercase text-red-700">Salah/Kosong</p></div>
            </div>
        </div>
        @include('portal.partials.sumber-materi')
        <div class="space-y-3">
            @foreach ($cards as $no => $card)
                @php
                    $given = trim((string) ($savedAnswers[(string) $no] ?? ''));
                    $right = mb_strtolower($given) === mb_strtolower(trim((string) $card['english']));
                @endphp
                <article class="rounded-[18px] border border-[var(--gh-line)] bg-white p-4">
                    <div class="flex items-start justify-between gap-3">
                        <div>
                            <p class="text-[11px] font-black uppercase text-[color:var(--gh-muted)]">Pasangan {{ $no }}</p>
                            <h2 class="mt-1 text-base font-black text-[color:var(--gh-ink)]">{{ $card['indo'] }}</h2>
                        </div>
                        <span class="rounded-full px-3 py-1 text-xs font-black {{ $right ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">{{ $right ? 'Benar' : 'Salah' }}</span>
                    </div>
                    <div class="mt-3 grid gap-3 sm:grid-cols-2">
                        <div class="rounded-[14px] bg-[var(--gh-cream)] p-3">
                            <p class="text-[11px] font-black uppercase text-[color:var(--gh-muted)]">Jawabanmu</p>
                            <p class="mt-1 text-sm font-black">{{ $given ?: 'Belum dipasangkan' }}</p>
                        </div>
                        <div class="rounded-[14px] bg-green-50 p-3">
                            <p class="text-[11px] font-black uppercase text-green-700">Kunci English</p>
                            <p class="mt-1 text-sm font-black text-green-800">{{ $card['english'] }}</p>
                        </div>
                    </div>
                </article>
            @endforeach
        </div>
    </main>
@else
    <div id="confirm-modal" class="flash-modal">
        <div class="flash-modal-card">
            <p class="flash-modal-title">Kumpulkan flashcard?</p>
            <p class="flash-modal-copy" id="unanswered-hint"></p>
            <div class="flash-modal-actions">
                <button type="button" onclick="closeConfirm()" class="border border-[var(--gh-line)] bg-white text-[color:var(--gh-ink)]">Cek dulu</button>
                <button type="button" onclick="doSubmit()" class="border border-[var(--gh-green)] bg-[var(--gh-green)] text-white">Ya, kumpulkan</button>
            </div>
        </div>
    </div>

    <div id="leave-modal" class="flash-modal">
        <div class="flash-modal-card">
            <p class="flash-modal-title">Yakin mau keluar?</p>
            <p class="flash-modal-copy">Pasangan yang belum dikumpulkan belum tersimpan sebagai hasil tugas. Kalau keluar sekarang, jawaban akan hilang dan kamu perlu mengulang dari awal.</p>
            <div class="flash-modal-actions">
                <button type="button" onclick="cancelLeave()" class="border border-[var(--gh-line)] bg-white text-[color:var(--gh-ink)]">Tetap kerjakan</button>
                <button type="button" onclick="confirmLeave()" class="border border-red-200 bg-red-100 text-red-800">Keluar</button>
            </div>
        </div>
    </div>

    <form id="flash-form" method="POST" action="{{ route('submissions.store') }}">
        @csrf
        <input type="hidden" name="assignment_id" value="{{ $assignment->id }}">
        @foreach ($cards as $no => $card)
            <input type="hidden" name="answers[{{ $no }}]" id="ans-{{ $no }}">
        @endforeach

        <main class="flash-shell">
            <div class="mb-3">
                @include('portal.partials.assignment-rules', ['type' => 'flashcard'])
            </div>

            @include('portal.partials.sumber-materi')

            @foreach ($pages as $pageIndex => $pageCards)
                @php
                    $rightCards = array_values($pageCards);
                    shuffle($rightCards);
                @endphp
                <section class="flash-page {{ $pageIndex === 0 ? 'active' : '' }}" data-page="{{ $pageIndex }}">
                    <div class="flash-card">
                        <div class="flash-grid">
                            <div class="flash-col">
                                @foreach ($pageCards as $card)
                                    <button type="button" class="flash-btn flash-left" data-no="{{ $card['no'] }}" onclick="selectLeft({{ $card['no'] }})">
                                        {{ $card['indo'] }}
                                        <span class="flash-small" id="left-note-{{ $card['no'] }}"></span>
                                    </button>
                                @endforeach
                            </div>
                            <div class="flash-col">
                                @foreach ($rightCards as $card)
                                    <button type="button" class="flash-btn flash-right" data-value="{{ $card['english'] }}" onclick="selectRight(@js($card['english']))">
                                        {{ $card['english'] }}
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </section>
            @endforeach
        </main>

        <div class="flash-nav">
            <button type="button" id="btn-prev" onclick="navigatePage(-1)" class="gh-pill rounded-full bg-[var(--gh-cream)] px-4 py-2.5 text-sm font-black text-[color:var(--gh-ink)]">Prev</button>
            <div class="flash-dots" id="dots">
                @foreach ($pages as $pageIndex => $pageCards)
                    <button type="button" class="flash-dot {{ $pageIndex === 0 ? 'active' : '' }}" id="dot-{{ $pageIndex }}" onclick="goToPage({{ $pageIndex }})"></button>
                @endforeach
            </div>
            <button type="button" id="btn-next" onclick="navigatePage(1)" class="gh-btn-green rounded-full px-4 py-2.5 text-sm">Lanjut</button>
            <button type="button" id="btn-submit" onclick="showConfirm()" class="hidden rounded-full px-4 py-2.5 text-sm font-black" disabled
                    style="background:#e2e8f0;color:#94a3b8;cursor:not-allowed;transition:background .3s,color .3s">Kumpulkan</button>
        </div>
    </form>

    <script>
    const DRAFT_KEY = 'flashcard_draft_{{ $assignment->id }}';
    const EXIT_URL = @json(route('portal.assignments'));
    const PAGES = {{ $totalPages }};
    const KEYS = @json(array_map('strval', array_keys($cards)));
    const CORRECT = @json(collect($cards)->mapWithKeys(fn ($card, $no) => [(string) $no => $card['english']])->all());
    let currentPage = 0;
    let activeNo    = null;  // Indonesia card selected
    let activeValue = null;  // English card selected (klik kanan duluan)
    let answers = {};
    let isSubmitting = false;
    let allowLeave = false;
    let pendingLeaveUrl = null;

    function norm(value) {
        return String(value || '').trim().toLowerCase().replace(/\s+/g, ' ');
    }

    function saveDraft() {
        try { localStorage.setItem(DRAFT_KEY, JSON.stringify(answers)); } catch(e) {}
    }

    function hasDraftAnswers() {
        return KEYS.some(key => String(answers[key] || '').trim() !== '');
    }

    function shouldWarnBeforeLeaving() {
        return !isSubmitting && !allowLeave && hasDraftAnswers();
    }

    function clearValueFromOtherCards(value, keepNo) {
        Object.keys(answers).forEach(key => {
            if (key !== String(keepNo) && answers[key] === value) {
                answers[key] = '';
            }
        });
    }

    function selectLeft(no) {
        no = String(no);
        const btn = document.querySelector('.flash-left[data-no="' + no + '"]');
        if (btn?.disabled) return; // sudah benar, skip
        if (activeValue !== null) {
            pairCards(no, activeValue);
        } else {
            activeNo = (activeNo === no) ? null : no;
            renderState();
        }
    }

    function speakEnglish(word) {
        if (!window.speechSynthesis || !word) return;
        window.speechSynthesis.cancel();
        // Chrome bug: perlu sedikit delay setelah cancel()
        setTimeout(() => {
            const utter  = new SpeechSynthesisUtterance(word);
            utter.lang   = 'en-US';
            utter.rate   = 0.9;
            utter.volume = 1;
            // Chrome kadang pause sendiri — resume dulu
            window.speechSynthesis.resume();
            window.speechSynthesis.speak(utter);
        }, 50);
    }

    function selectRight(value) {
        const btn = document.querySelector('.flash-right[data-value="' + CSS.escape(value) + '"]');
        if (btn?.disabled) return; // sudah benar, skip
        speakEnglish(value);
        if (activeNo !== null) {
            pairCards(activeNo, value);
        } else {
            activeValue = (activeValue === value) ? null : value;
            renderState();
        }
    }

    function pairCards(no, value) {
        const isRight = norm(value) === norm(CORRECT[no]);

        clearValueFromOtherCards(value, no);
        answers[no]  = value;
        activeNo     = null;
        activeValue  = null;

        const leftBtn  = document.querySelector('.flash-left[data-no="' + no + '"]');
        const rightBtn = document.querySelector('.flash-right[data-value="' + CSS.escape(value) + '"]');

        if (isRight) {
            // ── BENAR: simpan jawaban, hijau permanen, nonaktifkan card ──
            document.getElementById('ans-' + no).value = value;
            saveDraft();
            renderState();
            updateSubmitBtn();
            speakEnglish(value);
            checkAutoAdvance();
            // Nonaktifkan kedua card agar tidak bisa dipilih lagi
            if (leftBtn)  { leftBtn.disabled  = true; leftBtn.style.cursor  = 'default'; }
            if (rightBtn) { rightBtn.disabled = true; rightBtn.style.cursor = 'default'; }
        } else {
            // ── SALAH: tampil merah sebentar, lalu reset total ──
            renderState(); // render dulu biar class wrong muncul

            // Shake
            [leftBtn, rightBtn].forEach(el => {
                if (!el) return;
                el.classList.add('flash-shaking');
                el.addEventListener('animationend', () => el.classList.remove('flash-shaking'), { once: true });
            });

            // Setelah 750ms: hapus merah + hapus jawaban → kartu kembali blank
            setTimeout(() => {
                answers[no] = '';
                const hidden = document.getElementById('ans-' + no);
                if (hidden) hidden.value = '';
                saveDraft();
                renderState();
            }, 750);
        }
    }

    function renderState() {
        KEYS.forEach(no => {
            const value = answers[no] || '';
            const left = document.querySelector('.flash-left[data-no="' + no + '"]');
            const hidden = document.getElementById('ans-' + no);
            const note = document.getElementById('left-note-' + no);
            if (hidden) hidden.value = value;
            if (!left) return;
            const filled = String(value).trim() !== '';
            const right = filled && norm(value) === norm(CORRECT[no]);
            left.classList.toggle('active', activeNo === no);
            left.classList.toggle('answered', filled);
            left.classList.toggle('correct', filled && right);
            left.classList.toggle('wrong', filled && !right);
            if (note) note.textContent = '';
        });

        document.querySelectorAll('.flash-right').forEach(btn => {
            const value = btn.dataset.value || '';
            const owner = Object.keys(answers).find(no => answers[no] === value);
            const right = owner && norm(value) === norm(CORRECT[owner]);
            btn.classList.toggle('active', activeValue === value);
            btn.classList.toggle('used', !!owner);
            btn.classList.toggle('correct', !!owner && right);
            btn.classList.toggle('wrong', !!owner && !right);
        });

        for (let page = 0; page < PAGES; page++) {
            const section = document.querySelector('[data-page="' + page + '"]');
            const pageKeys = Array.from(section.querySelectorAll('.flash-left')).map(btn => btn.dataset.no);
            const done = pageKeys.every(no => String(answers[no] || '').trim() !== '');
            document.getElementById('dot-' + page)?.classList.toggle('done', done);
        }
    }

    function goToPage(page) {
        if (page < 0 || page >= PAGES) return;
        activeNo = null; activeValue = null; // reset pilihan saat ganti halaman
        document.querySelector('[data-page="' + currentPage + '"]')?.classList.remove('active');
        document.getElementById('dot-' + currentPage)?.classList.remove('active');
        currentPage = page;
        document.querySelector('[data-page="' + currentPage + '"]')?.classList.add('active');
        document.getElementById('dot-' + currentPage)?.classList.add('active');
        document.getElementById('page-counter').textContent = 'Halaman ' + (currentPage + 1) + ' dari ' + PAGES;
        document.getElementById('progress-fill').style.width = ((currentPage + 1) / Math.max(PAGES, 1) * 100) + '%';
        document.getElementById('btn-prev').disabled = currentPage === 0;
        document.getElementById('btn-prev').style.opacity = currentPage === 0 ? '.45' : '1';
        const isLast = currentPage === PAGES - 1;
        document.getElementById('btn-next').classList.toggle('hidden', isLast);
        document.getElementById('btn-submit').classList.toggle('hidden', !isLast);
        window.scrollTo({ top: 0, behavior: 'smooth' });
    }

    function navigatePage(dir) {
        goToPage(currentPage + dir);
    }

    function allCorrect() {
        return KEYS.every(no => norm(answers[no] || '') === norm(CORRECT[no]));
    }

    function checkAutoAdvance() {
        // Cek apakah semua kartu di halaman SEKARANG sudah benar
        const section  = document.querySelector('[data-page="' + currentPage + '"]');
        if (!section) return;
        const pageKeys = Array.from(section.querySelectorAll('.flash-left')).map(btn => btn.dataset.no);
        const allDone  = pageKeys.every(no => norm(answers[no] || '') === norm(CORRECT[no]));

        if (allDone && currentPage < PAGES - 1) {
            // Delay kecil supaya animasi hijau sempat terlihat, lalu pindah halaman
            setTimeout(() => navigatePage(1), 600);
        }
    }

    function updateSubmitBtn() {
        const btn = document.getElementById('btn-submit');
        if (!btn) return;
        const done = allCorrect();
        btn.disabled = !done;
        btn.style.background = done ? '' : '#e2e8f0';
        btn.style.color      = done ? '' : '#94a3b8';
        btn.style.cursor     = done ? 'pointer' : 'not-allowed';
        if (done) {
            btn.classList.add('gh-btn-green');
        } else {
            btn.classList.remove('gh-btn-green');
        }
    }

    function showConfirm() {
        const unanswered = KEYS.filter(no => !String(answers[no] || '').trim());
        document.getElementById('unanswered-hint').textContent = unanswered.length
            ? unanswered.length + ' pasangan belum dipilih. Tetap kumpulkan?'
            : 'Semua pasangan sudah dipilih. Jawaban tidak bisa diubah setelah dikumpulkan.';
        document.getElementById('confirm-modal').classList.add('show');
    }

    function closeConfirm() {
        document.getElementById('confirm-modal').classList.remove('show');
    }

    function doSubmit() {
        KEYS.forEach(no => {
            document.getElementById('ans-' + no).value = answers[no] || '';
        });
        try { localStorage.removeItem(DRAFT_KEY); } catch(e) {}
        isSubmitting = true;
        allowLeave = true;
        document.getElementById('flash-form').submit();
    }

    function openLeaveModal(url) {
        pendingLeaveUrl = url || EXIT_URL;
        document.getElementById('leave-modal').classList.add('show');
    }

    function cancelLeave() {
        pendingLeaveUrl = null;
        document.getElementById('leave-modal').classList.remove('show');
    }

    function confirmLeave() {
        allowLeave = true;
        window.location.href = pendingLeaveUrl || EXIT_URL;
    }

    // Hapus draft lama saat halaman keluar — selalu mulai bersih
    window.addEventListener('pagehide', () => {
        try { localStorage.removeItem(DRAFT_KEY); } catch(e) {}
    });

    document.addEventListener('DOMContentLoaded', () => {
        // Selalu mulai bersih — tidak load draft dari sesi sebelumnya
        try { localStorage.removeItem(DRAFT_KEY); } catch(e) {}
        answers = {};
        renderState();
        goToPage(0);

        const backBtn = document.getElementById('back-btn');
        backBtn?.addEventListener('click', event => {
            if (!shouldWarnBeforeLeaving()) return;
            event.preventDefault();
            openLeaveModal(backBtn.href);
        });

        if (window.history && window.history.pushState) {
            window.history.replaceState({ flashBase: true }, '', window.location.href);
            window.history.pushState({ flashGuard: true }, '', window.location.href);
            window.addEventListener('popstate', () => {
                if (!shouldWarnBeforeLeaving()) {
                    allowLeave = true;
                    window.location.href = EXIT_URL;
                    return;
                }
                window.history.pushState({ flashGuard: true }, '', window.location.href);
                openLeaveModal(EXIT_URL);
            });
        }
    });

    window.addEventListener('beforeunload', event => {
        if (!shouldWarnBeforeLeaving()) return;
        event.preventDefault();
        event.returnValue = 'Pasangan flashcard belum dikumpulkan.';
        return event.returnValue;
    });
    </script>
@endif
</body>
</html>
