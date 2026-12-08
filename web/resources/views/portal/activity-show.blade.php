<x-layouts.app title="{{ $activity->title }} - Grovehill LMS">
    @include('portal._activity-style')
    @php
        $questions = $activity->questions ?? [];
        $total = max(count($questions), 1);
        $typeLabels = ['multiple_choice' => ['🧩', 'Quiz'], 'true_false' => ['✓', 'Benar atau salah'], 'matching' => ['🃏', 'Pencocokan'], 'essay' => ['📝', 'Menulis']];
    @endphp
    <style>
        .practice-exit-dialog { width:min( calc(100% - 2rem), 25rem); margin:auto; padding:1.5rem; border:1px solid var(--gh-line); border-radius:1.5rem; background:#fff; color:var(--gh-ink); box-shadow:0 20px 60px #0003; }
        .practice-exit-dialog::backdrop { background:rgba(19,24,38,.5); }
        .practice-exit-dialog h2 { font-size:1.25rem; line-height:1.4; }
        .practice-exit-dialog p { margin:.65rem 0 1.25rem; font-size:.9rem; line-height:1.6; color:var(--gh-muted); }
        .practice-exit-actions { display:flex; flex-wrap:wrap; gap:.65rem; }
        .practice-exit-actions button { flex:1; min-height:44px; padding:.65rem; border:0; border-radius:999px; font-weight:800; cursor:pointer; }
        #practiceStay { background:var(--gh-green); color:#fff; }
        #practiceLeave { background:var(--gh-cream); color:var(--gh-ink); }

        .pkt-match { display: grid; grid-template-columns: 1fr 1fr; gap: .6rem; margin-top: 1rem; }
        .pkt-mcol { display: flex; flex-direction: column; gap: .55rem; }
        .pkt-mbtn { border: 2px solid var(--gh-line); border-radius: 14px; padding: .85rem .6rem; font-weight: 800;
                    color: var(--gh-ink); background: #fff; cursor: pointer; font-size: .98rem; text-align: center;
                    transition: background .12s ease, border-color .12s ease, color .12s ease, opacity .12s ease; }
        /* terpilih → latar hijau muda saja, TANPA garis border hijau */
        .pkt-mbtn.sel { background: var(--gh-mint); color: var(--gh-green-dark); }
        /* benar & selesai → fade ke abu samar, terkunci */
        .pkt-mbtn.matched { border-color: transparent; background: var(--gh-cream); color: var(--gh-muted); opacity: .45; pointer-events: none; }
        .pkt-mbtn.wrong { border-color:#ef4444; background:#fee2e2; color:#b91c1c; animation:practice-match-shake .24s ease; }
        @keyframes practice-match-shake {
            0%,100% { transform:translateX(0); }
            20%,60% { transform:translateX(-4px); }
            40%,80% { transform:translateX(4px); }
        }
        @media (prefers-reduced-motion:reduce) { .pkt-mbtn.wrong { animation:none; } }


        body.focused-practice-shell { overflow:hidden; }
        .practice-header-content { display:grid; width:100%; grid-template-columns:auto minmax(0,1fr) auto; align-items:center; gap:.65rem; }
        .practice-header-title { margin:0; font-size:.9rem; line-height:1.3; font-weight:900; color:var(--gh-ink); overflow-wrap:anywhere; }
        .practice-controls.hidden { display:none; }
        .practice-help { font-size:.75rem; line-height:1.5; color:var(--gh-muted); margin-top:.65rem; }
        .practice-help summary { cursor:pointer; width:fit-content; }
        .practice-help p { margin-top:.4rem; }
        .practice-choice { min-height:44px; }
        @media (max-height:740px) {
            .practice-card h2 { margin-top:.65rem; font-size:1rem; line-height:1.4; }
            .practice-match-word { padding:.6rem; }
        }
        .practice-main { height:calc(var(--practice-viewport-height, 100svh) - var(--practice-header-height, 62px)); display:flex; align-items:center; justify-content:center; overflow:hidden; padding:.75rem; }
        .practice-workspace { display:flex; width:100%; max-width:42rem; max-height:100%; min-height:0; flex-direction:column; gap:.75rem; }
        #practiceForm { min-height:0; }
        .practice-card { max-height:calc(var(--practice-viewport-height, 100svh) - var(--practice-header-height, 62px) - 6rem); overflow-y:auto; overscroll-behavior:contain; border:1px solid var(--gh-line); border-radius:1.2rem; background:#fff; padding:1rem; scrollbar-width:thin; }
        .practice-label { display:inline-flex; align-items:center; gap:.3rem; border-radius:999px; background:var(--gh-cream); padding:.35rem .65rem; font-size:.68rem; font-weight:900; color:var(--gh-muted); }
        .practice-choice { display:flex; align-items:flex-start; gap:.7rem; width:100%; border:1.5px solid var(--gh-line); border-radius:.9rem; background:#fff; padding:.75rem; cursor:pointer; text-align:left; transition:.15s; }
        .practice-choice:has(input:checked):not(.is-correct):not(.is-wrong) { border-color:var(--gh-blue); background:var(--gh-blue-bg); }
        .practice-choice.is-correct { border-color:#22c55e; background:#dcfce7; }
        .practice-choice.is-wrong { border-color:#ef4444; background:#fee2e2; }
        .practice-choice input { margin-top:.12rem; accent-color:var(--gh-green); }
        .practice-letter { display:flex; width:1.45rem; height:1.45rem; flex:0 0 auto; align-items:center; justify-content:center; border-radius:.45rem; background:var(--gh-cream); color:var(--gh-muted); font-size:.68rem; font-weight:900; }
        .practice-textarea { width:100%; min-height:180px; border:1.5px solid var(--gh-line); border-radius:1rem; padding:.85rem; font-size:.88rem; line-height:1.65; resize:vertical; }
        .practice-textarea:focus { outline:none; border-color:var(--gh-green); }
        .practice-match-word { border-radius:1rem; background:var(--gh-cream); padding:1rem; text-align:center; font-family:'Fredoka',sans-serif; font-size:1.35rem; font-weight:900; color:var(--gh-ink); }
        .practice-match-option { align-items:center; color:var(--gh-ink); font-family:inherit; }
        .practice-feedback { display:none; margin-top:.85rem; border-radius:.85rem; background:var(--gh-mint); padding:.8rem; font-size:.77rem; line-height:1.55; color:var(--gh-body); }
        .practice-feedback.show { display:block; }
        .practice-feedback.is-wrong { background:#fee2e2; color:#991b1b; }
        .practice-feedback.is-correct { background:#dcfce7; color:#166534; }
        .practice-controls { display:flex; flex:0 0 auto; align-items:center; justify-content:center; gap:.65rem; }
        .practice-nav-btn { min-height:40px; border-radius:999px; padding:.55rem .85rem; font-size:.76rem; font-weight:900; white-space:nowrap; }
        .practice-nav-btn:disabled { opacity:.4; }
        @media (min-width:640px) { .practice-main { padding:1rem; } .practice-card { padding:1.35rem; } }
    </style>

    <section class="practice-main" id="practiceMain">
      <div class="practice-workspace">
        <form id="practiceForm" onsubmit="return false">
            @foreach ($questions as $index => $question)
                @php
                    $type = $question['type'] ?? 'essay';
                    [$typeIcon, $typeName] = $typeLabels[$type] ?? ['🎯', 'Latihan'];
                    $questionId = $question['id'] ?? 'q_'.($index + 1);
                    $answerValue = $question['answer'] ?? '';
                    $answerLabel = ($question['choices'] ?? [])[$answerValue] ?? $answerValue;
                @endphp
                <article class="practice-slide practice-card" data-index="{{ $index }}" data-type="{{ $type }}" data-answer="{{ $answerValue }}" data-answer-label="{{ $answerLabel }}" data-explanation="{{ $question['explanation'] ?? '' }}" style="{{ $index === 0 ? '' : 'display:none' }}">
                    <div class="flex items-center justify-between gap-3">
                        <span class="practice-label">{{ $typeIcon }} {{ $typeName }}</span>
                        <span class="text-[10px] font-black text-[color:var(--gh-muted)]">{{ $index + 1 }}/{{ $total }}</span>
                    </div>
                    @if ($index === 0 && $activity->instructions)
                        <details class="practice-help"><summary>Petunjuk latihan</summary><p>{{ $activity->instructions }}</p></details>
                    @endif
                    <h2 class="mt-4 text-lg leading-7">{{ $question['prompt'] }}</h2>

                    @if ($type === 'matching')
                        @php
                            $pairs = $question['pairs'] ?? [];
                            $rightWords = array_values($pairs);
                            shuffle($rightWords);
                        @endphp
                        <p class="mt-2 text-sm text-[color:var(--gh-body)]">Ketuk <strong>dua kartu yang cocok</strong> — kata Indonesia dengan artinya dalam bahasa Inggris.</p>
                        <div class="pkt-match" data-match data-correct='@json($pairs)'>
                            <div class="pkt-mcol">
                                @foreach ($pairs as $left => $right)
                                    <button type="button" class="pkt-mbtn pkt-mleft" data-no="{{ $left }}">{{ $left }}</button>
                                @endforeach
                            </div>
                            <div class="pkt-mcol">
                                @foreach ($rightWords as $right)
                                    <button type="button" class="pkt-mbtn pkt-mright" data-eng="{{ $right }}">{{ $right }}</button>
                                @endforeach
                            </div>
                        </div>
                    @elseif (in_array($type, ['multiple_choice', 'true_false']))
                        <div class="mt-4 space-y-2">
                            @foreach (($question['choices'] ?? []) as $choiceValue => $choiceLabel)
                                @php $value = is_int($choiceValue) ? $choiceLabel : $choiceValue; @endphp
                                <label class="practice-choice">
                                    <input type="radio" name="answer_{{ $index }}" value="{{ $value }}">
                                    <span class="practice-letter">{{ chr(64 + $loop->iteration) }}</span>
                                    <span class="text-sm leading-5">{{ $choiceLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    @else
                        @if (! empty($question['hint']))
                            <p class="mt-3 rounded-xl bg-[color:var(--gh-cream)] p-3 text-xs leading-5 text-[color:var(--gh-muted)]">💡 {{ $question['hint'] }}</p>
                        @endif
                        <textarea class="practice-textarea mt-4" name="answer_{{ $index }}" maxlength="5000" placeholder="Tulis jawabanmu di sini…"></textarea>
                    @endif

                    @if (! in_array($type, ['essay', 'matching']))
                        <div class="practice-feedback" data-feedback role="status" aria-live="polite">
                            <strong data-feedback-title></strong>
                            <span class="mt-1 block" data-feedback-body></span>
                        </div>
                    @endif
                </article>
            @endforeach
        </form>

        <article id="practiceSummary" class="practice-card hidden text-center">
            <span class="text-4xl">🌱</span>
            <p class="gh-kicker mt-3">Ringkasan latihan</p>
            <h2 class="mt-1 text-2xl">Sudah sampai bagian akhir</h2>
            <p id="practiceSummaryText" class="mt-2 text-sm leading-6 text-[color:var(--gh-body)]"></p>
            <p class="mt-2 text-xs leading-5 text-[color:var(--gh-muted)]">Ringkasan ini hanya tampil di perangkatmu saat ini dan tidak menjadi nilai atau kewajiban.</p>
            <div class="mt-4 flex flex-wrap justify-center gap-2">
                <button type="button" data-practice-restart class="rounded-full border border-[color:var(--gh-line)] bg-white px-5 py-2.5 text-sm font-black text-[color:var(--gh-green-dark)]">↻ Ulangi latihan</button>
                @if ($nextActivity)
                    <a href="{{ route('portal.activities.show', $nextActivity) }}" onclick="return ghNavigateWithLoader(event, '{{ route('portal.activities.show', $nextActivity) }}', true)" class="rounded-full bg-[color:var(--gh-green)] px-5 py-2.5 text-sm font-black text-white">Latihan berikutnya →</a>
                @else
                    <a href="{{ route('portal.activities.index', $activity->level) }}" class="rounded-full bg-[color:var(--gh-green)] px-5 py-2.5 text-sm font-black text-white">Kembali ke koleksi →</a>
                @endif
            </div>
        </article>
        <div class="practice-controls" id="practiceControls">
            <button type="button" class="practice-nav-btn bg-[color:var(--gh-cream)] text-[color:var(--gh-ink)]" id="practicePrev" disabled>Sebelumnya</button>
            <button type="button" class="practice-nav-btn bg-[color:var(--gh-green)] text-white" id="practiceNext">Lanjut</button>
        </div>
      </div>
    </section>

    <dialog id="practiceExitDialog" class="practice-exit-dialog" aria-labelledby="practiceExitTitle" aria-describedby="practiceExitDescription">
        <h2 id="practiceExitTitle">Yakin mau keluar dari latihan?</h2>
        <p id="practiceExitDescription">Progres latihan ini tidak disimpan. Kamu bisa lanjut mengerjakan sebelum keluar.</p>
        <div class="practice-exit-actions">
            <button type="button" id="practiceStay" autofocus>Lanjut latihan</button>
            <button type="button" id="practiceLeave">Ya, keluar</button>
        </div>
    </dialog>

    <script>
        (function () {
            const slides = Array.from(document.querySelectorAll('.practice-slide'));
            const prev = document.getElementById('practicePrev');
            const next = document.getElementById('practiceNext');
            const counter = document.getElementById('practiceCounter');
            const summary = document.getElementById('practiceSummary');
            const summaryText = document.getElementById('practiceSummaryText');
            const controls = document.getElementById('practiceControls');
            const header = document.querySelector('.practice-header');
            let current = 0;
            let practiceFinished = false;
            const exitDialog = document.getElementById('practiceExitDialog');
            let exitTarget = null;
            document.querySelectorAll('[data-practice-exit]').forEach(link => {
                link.addEventListener('click', event => {
                    event.preventDefault();
                    if (practiceFinished) { window.location.assign(link.href); return; }
                    exitTarget = link.href;
                    exitDialog.showModal();
                });
            });
            document.getElementById('practiceStay').addEventListener('click', () => exitDialog.close());
            document.getElementById('practiceLeave').addEventListener('click', () => {
                if (exitTarget) window.location.assign(exitTarget);
            });

            function sizeMainView() {
                document.documentElement.style.setProperty('--practice-header-height', (header ? header.offsetHeight : 62) + 'px');
                document.documentElement.style.setProperty('--practice-viewport-height', (window.visualViewport ? window.visualViewport.height : window.innerHeight) + 'px');
            }

            function norm(value) { return String(value || '').trim().toLocaleLowerCase('id'); }
            function answered(slide) {
                if (slide.dataset.type === 'essay') return !!slide.querySelector('textarea').value.trim();
                return slide.dataset.completed === '1';
            }
            function feedback(slide, correct, title, body) {
                const box = slide.querySelector('[data-feedback]');
                if (!box) return;
                box.classList.remove('is-correct', 'is-wrong');
                box.classList.add('show', correct ? 'is-correct' : 'is-wrong');
                box.querySelector('[data-feedback-title]').textContent = title;
                box.querySelector('[data-feedback-body]').textContent = body;
            }
            function clearFeedback(slide) {
                const box = slide.querySelector('[data-feedback]');
                if (box) box.classList.remove('show', 'is-correct', 'is-wrong');
            }
            function advanceAfterCorrect(slide, index, delay = 850) {
                window.setTimeout(() => {
                    if (current !== index || slide.dataset.completed !== '1') return;
                    index === slides.length - 1 ? finish() : show(index + 1);
                }, delay);
            }
            function show(index) {
                current = Math.max(0, Math.min(index, slides.length - 1));
                slides.forEach((slide, i) => slide.style.display = i === current ? '' : 'none');
                prev.disabled = current === 0;
                next.textContent = current === slides.length - 1 ? 'Ringkasan' : 'Lanjut';
                counter.textContent = 'Bagian ' + (current + 1) + ' dari ' + slides.length;
                slides[current].scrollTop = 0;
            }
            function finish() {
                practiceFinished = true;
                let answeredCount = 0, correct = 0, objective = 0;
                slides.forEach((slide) => {
                    if (answered(slide)) answeredCount++;
                    if (slide.dataset.type === 'essay') return;
                    objective++;
                    if (answered(slide)) correct++;
                });
                document.getElementById('practiceForm').classList.add('hidden');
                summary.classList.remove('hidden');
                summaryText.textContent = 'Kamu mengisi ' + answeredCount + ' dari ' + slides.length + ' bagian. Jawaban objektif benar: ' + correct + ' dari ' + objective + '.';
                controls.classList.add('hidden');
                counter.textContent = 'Ringkasan';
            }

            slides.forEach((slide, index) => {
                slide.querySelectorAll('input[type="radio"]').forEach((input) => {
                    input.addEventListener('change', function () {
                        if (slide.dataset.completed === '1') return;
                        const selected = input;
                        const isCorrect = norm(selected.value) === norm(slide.dataset.answer);
                        const explanation = slide.dataset.explanation || '';
                        const answer = slide.dataset.answerLabel || slide.dataset.answer;

                        slide.querySelectorAll('.practice-choice').forEach((choice) => choice.classList.remove('is-correct', 'is-wrong'));
                        const selectedChoice = selected.closest('.practice-choice');
                        selectedChoice.classList.add(isCorrect ? 'is-correct' : 'is-wrong');

                        if (isCorrect) {
                            slide.dataset.completed = '1';
                            slide.querySelectorAll('input[type="radio"]').forEach((field) => field.disabled = true);
                            feedback(slide, true, '✓ Benar', explanation || 'Jawabanmu tepat.');
                            // Biarkan penjelasan terbaca; pengguna melanjutkan lewat tombol Lanjut.
                        } else {
                            feedback(slide, false, 'Belum tepat', 'Jawaban yang benar: ' + answer + '. ' + explanation);
                        }
                    });
                });

                // Format pencocokan lama dari portal/paket: pilih dua kartu antarkolom.
                const match = slide.querySelector('[data-match]');
                if (match) {
                    const CORRECT = JSON.parse(match.dataset.correct || '{}');
                    const cards = [...match.querySelectorAll('.pkt-mbtn')];
                    let pick = null;
                    let busy = false;
                    const isLeft = card => card.hasAttribute('data-no');
                    cards.forEach(card => card.addEventListener('click', () => {
                        if (busy || card.disabled) return;
                        if (!pick) { pick = card; card.classList.add('sel'); return; }
                        if (pick === card) { card.classList.remove('sel'); pick = null; return; }
                        if (isLeft(pick) === isLeft(card)) {
                            pick.classList.remove('sel');
                            card.classList.add('sel');
                            pick = card;
                            return;
                        }
                        const a = pick, b = card;
                        const left = isLeft(a) ? a : b;
                        const right = isLeft(a) ? b : a;
                        b.classList.add('sel');
                        pick = null;
                        if (CORRECT[left.dataset.no] === right.dataset.eng) {
                            a.disabled = b.disabled = true;
                            setTimeout(() => {
                                [a, b].forEach(c => { c.classList.remove('sel'); c.classList.add('matched'); });
                                if (cards.every(c => c.classList.contains('matched'))) {
                                    slide.dataset.completed = '1';
                                    advanceAfterCorrect(slide, index, 180);
                                }
                            }, 100);
                        } else {
                            busy = true;
                            [a, b].forEach(c => { c.classList.remove('sel'); c.classList.add('wrong'); });
                            setTimeout(() => {
                                [a, b].forEach(c => c.classList.remove('wrong'));
                                busy = false;
                            }, 240);
                        }
                    }));
                }
            });

            prev.addEventListener('click', () => show(current - 1));
            next.addEventListener('click', () => current === slides.length - 1 ? finish() : show(current + 1));
            document.querySelectorAll('[data-practice-restart]').forEach((button) => {
                button.addEventListener('click', () => window.location.reload());
            });
            sizeMainView();
            window.addEventListener('resize', sizeMainView, {passive:true});
            if (window.visualViewport) window.visualViewport.addEventListener('resize', sizeMainView, {passive:true});
            if (header && window.ResizeObserver) new ResizeObserver(sizeMainView).observe(header);
        })();
    </script>
</x-layouts.app>
