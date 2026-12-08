<x-layouts.app title="{{ $assignment->title }} - Grovehill LMS">
    <style>
        .pkt { max-width: 40rem; margin-inline: auto; }
        .pkt-top { display: flex; align-items: center; justify-content: space-between; gap: .5rem; padding: .75rem 0; }
        .pkt-bar { height: 6px; background: var(--gh-line); border-radius: 999px; overflow: hidden; }
        .pkt-bar-fill { height: 100%; background: var(--gh-green); transition: width .25s ease; }
        .pkt-badge { display: inline-flex; padding: .2rem .6rem; border-radius: 999px; font-size: 11px; font-weight: 800; }
        .pkt-card { border: 1px solid var(--gh-line); border-radius: 18px; background: #fff; padding: 1.1rem; margin-top: 1rem; }
        .pkt-q { font-size: 1.15rem; font-weight: 900; color: var(--gh-ink); line-height: 1.4; }
        .pkt-opt { display: flex; align-items: center; gap: .6rem; border: 2px solid var(--gh-line); border-radius: 14px;
                   padding: .7rem .9rem; margin-top: .6rem; cursor: pointer; transition: all .12s; font-weight: 700; color: var(--gh-body); }
        .pkt-opt:hover { border-color: var(--gh-green); }
        .pkt-opt input { accent-color: var(--gh-green); width: 18px; height: 18px; }
        .pkt-opt.sel { border-color: var(--gh-green); background: var(--gh-mint); color: var(--gh-green-dark); }
        .pkt-optletter { font-weight: 900; }
        .pkt-input { width: 100%; border: 2px solid var(--gh-line); border-radius: 14px; padding: .8rem 1rem; font-size: 1rem;
                     font-weight: 700; color: var(--gh-ink); }
        .pkt-input:focus { outline: none; border-color: var(--gh-green); }
        .pkt-match { display: grid; grid-template-columns: 1fr 1fr; gap: .6rem; margin-top: 1rem; }
        .pkt-mcol { display: flex; flex-direction: column; gap: .55rem; }
        .pkt-mbtn { border: 2px solid var(--gh-line); border-radius: 14px; padding: .85rem .6rem; font-weight: 800;
                    color: var(--gh-ink); background: #fff; cursor: pointer; font-size: .98rem; text-align: center;
                    transition: background .35s ease, border-color .35s ease, color .35s ease, opacity .35s ease; }
        /* terpilih → latar hijau muda saja, TANPA garis border hijau */
        .pkt-mbtn.sel { background: var(--gh-mint); color: var(--gh-green-dark); }
        /* benar & selesai → fade ke abu samar, terkunci */
        .pkt-mbtn.matched { border-color: transparent; background: var(--gh-cream); color: var(--gh-muted); opacity: .45; pointer-events: none; }
        /* salah → fade merah sebentar lalu balik polos */
        .pkt-mbtn.wrong { border-color: #ef4444; background: #fee2e2; color: #b91c1c; }
        .pkt-match-done { display: none; margin-top: .9rem; padding: .75rem 1rem; border-radius: 14px;
                          background: var(--gh-mint); color: var(--gh-green-dark); font-weight: 800; font-size: .9rem; text-align: center; }
        .pkt-nav { display: flex; gap: .6rem; margin-top: 1.2rem; }
        .pkt-btn { flex: 1; border-radius: 999px; padding: .8rem; font-weight: 900; font-size: .9rem; text-align: center; border: none; cursor: pointer; }
        .pkt-btn-prev { background: var(--gh-cream); color: var(--gh-ink); }
        .pkt-btn-next { background: var(--gh-green); color: #fff; }
        .pkt-btn:disabled { opacity: .4; cursor: default; }
        .pkt-review-item { border: 1px solid var(--gh-line); border-radius: 16px; padding: .9rem 1rem; margin-top: .8rem; background: #fff; }
        .pkt-tag-ok { background: var(--gh-mint); color: var(--gh-green-dark); }
        .pkt-tag-no { background: #fee2e2; color: #991b1b; }
        .pkt-tag-manual { background: var(--gh-yellow-bg); color: var(--gh-yellow-dark); }
    </style>

    @php
        // Draft (submitted_at NULL) ≠ sudah dikumpulkan. $saved dipakai utk review DAN prefill draft.
        $submitted = $submission !== null && $submission->submitted_at !== null;
        $saved = [];
        if ($submission && $submission->response) {
            $d = json_decode($submission->response, true);
            $saved = is_array($d) ? $d : [];
        }
        $draftSlide = (int) ($saved['_slide'] ?? 0);
        $total = count($pages);
        $letters = ['A', 'B', 'C', 'D', 'E', 'F'];
        // Jumlah slide di mode mengerjakan: quiz/essay masing-masing 1, semua flashcard jadi 1 slide
        $fcCount = 0; $nonFc = 0;
        foreach ($pages as $p) { (($p['type'] ?? '') === 'flashcard') ? $fcCount++ : $nonFc++; }
        $slideCount = max(1, $nonFc + ($fcCount > 0 ? 1 : 0));

        // Skor (hanya quiz & flashcard yang dinilai otomatis)
        $earned = 0; $maxScore = 0; $autoCount = 0;
        foreach ($pages as $i => $p) {
            $t = $p['type'] ?? '';
            if (! in_array($t, ['quiz', 'flashcard'])) continue;
            $autoCount++;
            $poin = (int) ($p['poin'] ?? 0);
            $maxScore += $poin;
            $ans = trim((string) ($saved[$i + 1] ?? ''));
            if ($t === 'quiz') {
                if (strtoupper($ans) === strtoupper((string) ($p['jawaban'] ?? ''))) $earned += $poin;
            } else { // flashcard
                $norm = fn ($s) => trim(preg_replace('/\s+/', ' ', mb_strtolower((string) $s)));
                if ($ans !== '' && $norm($ans) === $norm($p['english'] ?? '')) $earned += $poin;
            }
        }
    @endphp

    <section class="pkt px-4 py-4 sm:px-6">
        @if (! $submitted)
            {{-- ================= MODE MENGERJAKAN ================= --}}
            <div class="pkt-top">
                <a href="{{ route('portal.assignments') }}" class="text-sm font-black text-[color:var(--gh-green-dark)]">← Kembali</a>
                <span style="display:flex;gap:.4rem;align-items:center">
                    <button type="button" id="pkt-reset" class="pkt-badge" style="background:#fee2e2;color:#b91c1c;border:none;cursor:pointer">🔄 Mulai ulang</button>
                    <span class="pkt-badge" style="background:var(--gh-cream);color:var(--gh-muted)">📦 Paket Tugas</span>
                </span>
            </div>
            <div class="pkt-bar"><div class="pkt-bar-fill" id="pkt-fill" style="width: {{ round(100 / $slideCount) }}%"></div></div>
            <h1 class="mt-3 text-lg font-black text-[color:var(--gh-ink)]">{{ $assignment->title }}</h1>
            <p class="mt-1 text-xs font-black uppercase text-[color:var(--gh-muted)]" id="pkt-counter">Halaman 1 dari {{ $slideCount }}</p>
            <p class="mt-1 text-xs font-bold" id="pkt-saved-ind" style="opacity:.5;color:var(--gh-green-dark);transition:opacity .3s">💾 Progres tersimpan otomatis di perangkat ini — boleh lanjut kapan saja</p>

            <form method="POST" action="{{ route('submissions.store') }}" id="pkt-form">
                @csrf
                <input type="hidden" name="assignment_id" value="{{ $assignment->id }}">

                @php
                    // Susun slide: quiz/essay masing-masing 1 slide; SEMUA flashcard digabung jadi 1 slide pencocokan.
                    $slides = []; $fcCards = []; $fcSlot = null;
                    foreach ($pages as $i => $p) {
                        $no = $i + 1;
                        if (($p['type'] ?? '') === 'flashcard') {
                            $fcCards[] = ['no' => $no, 'indo' => $p['indo'] ?? '', 'english' => $p['english'] ?? ''];
                            if ($fcSlot === null) { $slides[] = ['kind' => 'match']; $fcSlot = count($slides) - 1; }
                        } else {
                            $slides[] = ['kind' => 'single', 'p' => $p, 'no' => $no];
                        }
                    }
                    if ($fcSlot !== null) {
                        $rightCards = $fcCards; shuffle($rightCards);
                        $slides[$fcSlot]['cards'] = $fcCards;
                        $slides[$fcSlot]['right'] = $rightCards;
                    }
                @endphp

                @foreach ($slides as $si => $slide)
                    <div class="pkt-page" data-page="{{ $si }}" style="{{ $si === 0 ? '' : 'display:none' }}">
                        <div class="pkt-card">
                            @if ($slide['kind'] === 'single')
                                @php $p = $slide['p']; $n = $slide['no']; $t = $p['type'] ?? 'essay'; @endphp
                                <span class="pkt-badge mb-2" style="background:var(--gh-cream);color:var(--gh-muted)">
                                    @if ($t === 'quiz') 🧩 Soal @else 📝 Menulis @endif
                                </span>
                                @if ($t === 'quiz')
                                    <p class="pkt-q mt-2">{{ $p['soal'] ?? '' }}</p>
                                    @if (! empty($p['gambar']))<img src="{{ $p['gambar'] }}" alt="Gambar soal" loading="lazy" style="max-width:100%;height:auto;border-radius:14px;margin:.75rem 0;display:block">@endif
                                    @foreach (($p['pilihan'] ?? []) as $oi => $opt)
                                        @php $L = $letters[$oi] ?? '?'; $pre = ((string) ($saved[$n] ?? '') === (string) $L); @endphp
                                        <label class="pkt-opt {{ $pre ? 'sel' : '' }}" data-opt>
                                            <input type="radio" name="answers[{{ $n }}]" value="{{ $L }}" @checked($pre)>
                                            <span class="pkt-optletter">{{ $L }}</span>
                                            <span>{{ $opt }}</span>
                                        </label>
                                    @endforeach
                                @else
                                    <p class="pkt-q mt-2">{{ $p['perintah'] ?? 'Tulis jawabanmu.' }}</p>
                                    @if (! empty($p['gambar']))<img src="{{ $p['gambar'] }}" alt="Gambar tugas" loading="lazy" style="max-width:100%;height:auto;border-radius:14px;margin:.75rem 0;display:block">@endif
                                    <textarea class="pkt-input mt-2" name="answers[{{ $n }}]" rows="6"
                                              placeholder="Tulis jawabanmu di sini…">{{ $saved[$n] ?? '' }}</textarea>
                                @endif
                            @else
                                {{-- Slide pencocokan flashcard (ala Duolingo) --}}
                                @php
                                    $correctMap = collect($slide['cards'])->mapWithKeys(fn ($c) => [(string) $c['no'] => $c['english']])->all();
                                    // Prefill dari draft: pasangan yang sudah dicocokkan
                                    $savedEngs = [];
                                    foreach ($slide['cards'] as $cc) { if (($saved[$cc['no']] ?? '') !== '') $savedEngs[] = $saved[$cc['no']]; }
                                    $allMatched = count($slide['cards']) > 0 && count($savedEngs) === count($slide['cards']);
                                @endphp
                                <span class="pkt-badge mb-2" style="background:var(--gh-blue-bg);color:var(--gh-blue-dark)">🃏 Cocokkan Kosakata</span>
                                <p class="mt-2 text-sm text-[color:var(--gh-body)]">Ketuk <strong>dua kartu yang cocok</strong> — kata Indonesia dengan artinya dalam bahasa Inggris.</p>
                                <div class="pkt-match" data-correct='@json($correctMap)'>
                                    <div class="pkt-mcol">
                                        @foreach ($slide['cards'] as $c)
                                            <button type="button" class="pkt-mbtn pkt-mleft {{ ($saved[$c['no']] ?? '') !== '' ? 'matched' : '' }}" data-no="{{ $c['no'] }}">{{ $c['indo'] }}</button>
                                        @endforeach
                                    </div>
                                    <div class="pkt-mcol">
                                        @foreach ($slide['right'] as $c)
                                            <button type="button" class="pkt-mbtn pkt-mright {{ in_array($c['english'], $savedEngs) ? 'matched' : '' }}" data-eng="{{ $c['english'] }}">{{ $c['english'] }}</button>
                                        @endforeach
                                    </div>
                                </div>
                                <p class="pkt-match-done" id="pkt-match-done" style="{{ $allMatched ? 'display:block' : '' }}">✅ Semua kosakata sudah cocok — bagian ini selesai! Lanjut ke bagian berikutnya.</p>
                                @foreach ($slide['cards'] as $c)
                                    <input type="hidden" name="answers[{{ $c['no'] }}]" id="pkt-m-{{ $c['no'] }}" value="{{ $saved[$c['no']] ?? '' }}">
                                @endforeach
                            @endif
                        </div>
                    </div>
                @endforeach

                <div class="pkt-nav">
                    <button type="button" class="pkt-btn pkt-btn-prev" id="pkt-prev" disabled>← Sebelumnya</button>
                    <button type="button" class="pkt-btn pkt-btn-next" id="pkt-next">Lanjut →</button>
                    <button type="button" class="pkt-btn pkt-btn-next" id="pkt-submit" style="display:none">Kumpulkan ✓</button>
                </div>
            </form>

            {{-- Popup konfirmasi sebelum submit --}}
            <div id="pkt-confirm" style="display:none;position:fixed;inset:0;z-index:100;background:rgba(0,0,0,.5);align-items:center;justify-content:center;padding:1rem;">
                <div style="background:#fff;border-radius:24px;padding:1.5rem;max-width:23rem;width:100%;box-shadow:0 24px 70px rgba(15,23,42,.3);">
                    <p style="font-size:1.15rem;font-weight:900;color:var(--gh-ink)">Kumpulkan paket tugas?</p>
                    <p style="margin-top:.5rem;font-size:.9rem;line-height:1.6;color:var(--gh-body)">
                        Kamu sudah mengisi <strong id="pkt-answered">0/0</strong> bagian.
                        Pastikan semua jawaban sudah benar — <strong>jawaban tidak bisa diubah</strong> setelah dikumpulkan.
                    </p>
                    <p id="pkt-warn" style="display:none;margin-top:.5rem;font-size:.85rem;font-weight:800;color:#b45309;">
                        ⚠️ Masih ada halaman yang belum diisi. Yakin tetap kumpulkan?
                    </p>
                    <div style="margin-top:1.3rem;display:flex;gap:.6rem;">
                        <button type="button" class="pkt-btn pkt-btn-prev" id="pkt-cancel">Batal, cek lagi</button>
                        <button type="button" class="pkt-btn pkt-btn-next" id="pkt-confirm-yes">Ya, kumpulkan ✓</button>
                    </div>
                </div>
            </div>

            <script>
                (function () {
                    const pages = [...document.querySelectorAll('.pkt-page')];
                    const total = pages.length;
                    let cur = 0;
                    const fill = document.getElementById('pkt-fill');
                    const counter = document.getElementById('pkt-counter');
                    const prev = document.getElementById('pkt-prev');
                    const next = document.getElementById('pkt-next');
                    const submit = document.getElementById('pkt-submit');
                    const form = document.getElementById('pkt-form');

                    // ── Checkpoint: localStorage (instan) + SERVER (lintas-perangkat) ──
                    const STORE_KEY = 'gh-paket-{{ $assignment->id }}-{{ $student->id }}';
                    const DRAFT_URL = '{{ route('portal.assignments.draft', $assignment) }}';
                    const RESET_URL = '{{ route('portal.assignments.draftReset', $assignment) }}';
                    const SERVER_SLIDE = {{ $draftSlide }};
                    const CSRF = (form.querySelector('input[name=_token]') || {}).value || '';
                    const saveInd = document.getElementById('pkt-saved-ind');
                    let srvTimer = null;

                    function collect() {
                        const byName = {}, byNo = {};
                        const put = (nm, v) => { byName[nm] = v; const m = nm.match(/answers\[(\d+)\]/); if (m) byNo[m[1]] = v; };
                        form.querySelectorAll('input[type=radio]:checked').forEach(r => put(r.name, r.value));
                        form.querySelectorAll('textarea').forEach(t => { if (t.value.trim() !== '') put(t.name, t.value); });
                        form.querySelectorAll('input[type=hidden][id^="pkt-m-"]').forEach(h => { if (h.value.trim() !== '') put(h.name, h.value); });
                        return { byName, byNo };
                    }
                    function draftBody() {
                        const { byNo } = collect();
                        const body = new URLSearchParams();
                        body.append('_token', CSRF); body.append('slide', cur);
                        Object.entries(byNo).forEach(([n, v]) => body.append('answers[' + n + ']', v));
                        return body;
                    }
                    function serverSave() {
                        fetch(DRAFT_URL, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body: draftBody() })
                            .then(r => { if (r.ok && saveInd) saveInd.textContent = '☁️ Tersimpan ke server ✓'; }).catch(() => {});
                    }
                    function scheduleServerSave() { clearTimeout(srvTimer); srvTimer = setTimeout(serverSave, 1200); }

                    function saveState() {
                        const { byName } = collect();
                        try { localStorage.setItem(STORE_KEY, JSON.stringify({ slide: cur, answers: byName, ts: Date.now() })); } catch (e) {}
                        if (saveInd) { saveInd.textContent = '💾 Menyimpan…'; saveInd.style.opacity = '1';
                            clearTimeout(saveInd._t); saveInd._t = setTimeout(() => { saveInd.style.opacity = '.6'; }, 2000); }
                        scheduleServerSave();
                    }
                    function applyAnswers(ans) {
                        Object.entries(ans).forEach(([name, val]) => {
                            const radio = form.querySelector('input[type=radio][name="' + CSS.escape(name) + '"][value="' + CSS.escape(val) + '"]');
                            if (radio) { radio.checked = true; const opt = radio.closest('.pkt-opt');
                                if (opt) { opt.parentElement.querySelectorAll('.pkt-opt').forEach(o => o.classList.remove('sel')); opt.classList.add('sel'); } }
                            const ta = form.querySelector('textarea[name="' + CSS.escape(name) + '"]');
                            if (ta) ta.value = val;
                            const hid = form.querySelector('input[type=hidden][name="' + CSS.escape(name) + '"][id^="pkt-m-"]');
                            if (hid) { hid.value = val;
                                const no = hid.id.replace('pkt-m-', '');
                                const l = form.querySelector('.pkt-mleft[data-no="' + CSS.escape(no) + '"]');
                                const r = form.querySelector('.pkt-mright[data-eng="' + CSS.escape(val) + '"]');
                                if (l) l.classList.add('matched'); if (r) r.classList.add('matched'); }
                        });
                        const dm = document.getElementById('pkt-match-done');
                        const mcards = [...form.querySelectorAll('.pkt-mbtn')];
                        if (dm && mcards.length && mcards.every(c => c.classList.contains('matched'))) dm.style.display = 'block';
                    }
                    function restoreState() {
                        let data = null;
                        try { data = JSON.parse(localStorage.getItem(STORE_KEY) || 'null'); } catch (e) {}
                        if (!data || !data.answers) return -1;   // tak ada draft lokal → pakai prefill+slide server
                        applyAnswers(data.answers);
                        return Math.min(parseInt(data.slide) || 0, total - 1);
                    }

                    function show(i) {
                        pages.forEach((p, idx) => p.style.display = idx === i ? '' : 'none');
                        cur = i;
                        fill.style.width = Math.round(((i + 1) / total) * 100) + '%';
                        counter.textContent = 'Halaman ' + (i + 1) + ' dari ' + total;
                        prev.disabled = i === 0;
                        const last = i === total - 1;
                        next.style.display = last ? 'none' : '';
                        submit.style.display = last ? '' : 'none';
                        saveState();
                        window.scrollTo({ top: 0, behavior: 'smooth' });
                    }
                    prev.onclick = () => { if (cur > 0) show(cur - 1); };
                    next.onclick = () => { if (cur < total - 1) show(cur + 1); };

                    // ── Konfirmasi submit ──
                    const modal = document.getElementById('pkt-confirm');
                    // Hitung terisi per PERTANYAAN (quiz, essay, tiap kartu flashcard)
                    function answeredInfo() {
                        let total = 0, done = 0;
                        const seen = new Set();
                        form.querySelectorAll('input[type=radio]').forEach(r => {
                            if (seen.has(r.name)) return; seen.add(r.name);
                            total++;
                            if (form.querySelector('input[name="' + CSS.escape(r.name) + '"]:checked')) done++;
                        });
                        form.querySelectorAll('textarea').forEach(t => { total++; if (t.value.trim() !== '') done++; });
                        form.querySelectorAll('input[type=hidden][id^="pkt-m-"]').forEach(h => { total++; if (h.value.trim() !== '') done++; });
                        return { done, total };
                    }
                    submit.onclick = () => {
                        const info = answeredInfo();
                        document.getElementById('pkt-answered').textContent = info.done + '/' + info.total;
                        document.getElementById('pkt-warn').style.display = info.done < info.total ? '' : 'none';
                        modal.style.display = 'flex';
                    };
                    document.getElementById('pkt-cancel').onclick = () => { modal.style.display = 'none'; };
                    modal.addEventListener('click', e => { if (e.target === modal) modal.style.display = 'none'; });
                    document.getElementById('pkt-confirm-yes').onclick = (e) => {
                        e.target.disabled = true; e.target.textContent = 'Mengirim…';
                        try { localStorage.removeItem(STORE_KEY); } catch (err) {}
                        form.submit();
                    };

                    // highlight pilihan quiz terpilih
                    document.querySelectorAll('.pkt-opt input').forEach(inp => {
                        inp.addEventListener('change', () => {
                            const grp = inp.closest('.pkt-page');
                            grp.querySelectorAll('.pkt-opt').forEach(o => o.classList.remove('sel'));
                            inp.closest('.pkt-opt').classList.add('sel');
                            saveState();
                        });
                    });
                    form.querySelectorAll('textarea').forEach(t => t.addEventListener('input', saveState));

                    // ── Pencocokan flashcard ala Duolingo (cek langsung) ──
                    (function initMatch() {
                        const matchEl = document.querySelector('.pkt-match');
                        if (!matchEl) return;
                        let CORRECT = {};
                        try { CORRECT = JSON.parse(matchEl.dataset.correct || '{}'); } catch (e) {}
                        const cards = [...matchEl.querySelectorAll('.pkt-mbtn')];
                        const doneMsg = document.getElementById('pkt-match-done');
                        let pick = null;   // kartu yang sedang dipilih
                        let busy = false;  // saat animasi salah berlangsung

                        const isLeft = c => !!c.dataset.no;                 // kartu Indonesia = kolom kiri
                        const sameCol = (a, b) => isLeft(a) === isLeft(b);  // kedua kartu di kolom yang sama?
                        function isCorrect(a, b) {
                            const l = isLeft(a) ? a : b;
                            const r = isLeft(a) ? b : a;
                            return CORRECT[l.dataset.no] === r.dataset.eng;
                        }
                        function checkComplete() {
                            if (doneMsg && cards.every(c => c.classList.contains('matched'))) {
                                doneMsg.style.display = 'block';
                            }
                        }
                        cards.forEach(card => card.addEventListener('click', () => {
                            if (busy || card.classList.contains('matched')) return;
                            if (!pick) { pick = card; card.classList.add('sel'); return; }
                            if (pick === card) { card.classList.remove('sel'); pick = null; return; } // batal
                            // klik kartu lain di KOLOM SAMA → seleksi cuma pindah (bukan pencocokan)
                            if (sameCol(pick, card)) {
                                pick.classList.remove('sel');
                                card.classList.add('sel');
                                pick = card;
                                return;
                            }
                            // kolom berlawanan → cek cocok
                            const a = pick, b = card;
                            b.classList.add('sel');
                            if (isCorrect(a, b)) {
                                // benar → simpan jawaban, fade hijau ke abu (terkunci)
                                const l = isLeft(a) ? a : b;
                                const r = isLeft(a) ? b : a;
                                const inp = document.getElementById('pkt-m-' + l.dataset.no);
                                if (inp) inp.value = r.dataset.eng;
                                saveState();
                                setTimeout(() => {
                                    [a, b].forEach(c => { c.classList.remove('sel'); c.classList.add('matched'); });
                                    checkComplete();
                                }, 260);
                                pick = null;
                            } else {
                                // salah → fade merah lalu balik polos
                                busy = true;
                                [a, b].forEach(c => { c.classList.remove('sel'); c.classList.add('wrong'); });
                                setTimeout(() => {
                                    [a, b].forEach(c => c.classList.remove('wrong'));
                                    busy = false;
                                }, 750);
                                pick = null;
                            }
                        }));
                    })();

                    const _ls = restoreState();
                    show(_ls >= 0 ? _ls : Math.min(SERVER_SLIDE, total - 1));

                    // Tombol "Mulai ulang": hapus progres (localStorage + server), muat ulang fresh.
                    const rst = document.getElementById('pkt-reset');
                    if (rst) rst.onclick = () => {
                        if (!confirm('Mulai ulang dari awal? Semua jawaban yang BELUM dikumpulkan akan dihapus.')) return;
                        rst.disabled = true; rst.textContent = 'Mereset…';
                        clearTimeout(srvTimer);                     // batalkan auto-save yang tertunda
                        try { localStorage.removeItem(STORE_KEY); } catch (e) {}
                        const body = new URLSearchParams(); body.append('_token', CSRF);
                        fetch(RESET_URL, { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest' }, body })
                            .then(() => location.reload()).catch(() => location.reload());
                    };

                    // Simpan progres ke server saat halaman ditutup/ditinggalkan (lintas-perangkat).
                    window.addEventListener('pagehide', () => {
                        try { navigator.sendBeacon(DRAFT_URL, draftBody()); } catch (e) {}
                    });
                })();
            </script>
        @else
            {{-- ================= MODE REVIEW (sudah dikumpulkan) ================= --}}
            <div class="pkt-top">
                <a href="{{ route('portal.assignments') }}" class="text-sm font-black text-[color:var(--gh-green-dark)]">← Kembali</a>
                <span class="pkt-badge pkt-tag-ok">✓ Sudah dikumpulkan</span>
            </div>
            <h1 class="mt-2 text-lg font-black text-[color:var(--gh-ink)]">{{ $assignment->title }}</h1>

            @if ($autoCount > 0)
                <div class="pkt-card text-center">
                    <p class="text-xs font-black uppercase text-[color:var(--gh-muted)]">Skor otomatis (quiz & kosakata)</p>
                    <p class="mt-1 text-3xl font-black text-[color:var(--gh-green-dark)]">{{ $earned }} / {{ $maxScore }}</p>
                    <p class="mt-1 text-xs text-[color:var(--gh-muted)]">Bagian menulis dinilai manual oleh guru.</p>
                </div>
            @endif

            @foreach ($pages as $i => $p)
                @php
                    $n = $i + 1; $t = $p['type'] ?? 'essay';
                    $ans = trim((string) ($saved[$n] ?? ''));
                    $norm = fn ($s) => trim(preg_replace('/\s+/', ' ', mb_strtolower((string) $s)));
                    $isCorrect = null;
                    if ($t === 'quiz') $isCorrect = strtoupper($ans) === strtoupper((string) ($p['jawaban'] ?? ''));
                    elseif ($t === 'flashcard') $isCorrect = $ans !== '' && $norm($ans) === $norm($p['english'] ?? '');
                @endphp
                <div class="pkt-review-item">
                    <div class="flex items-center justify-between gap-2">
                        <span class="pkt-badge" style="background:var(--gh-cream);color:var(--gh-muted)">
                            @if ($t === 'quiz') 🧩 Soal {{ $n }} @elseif ($t === 'flashcard') 🃏 Kosakata {{ $n }} @else 📝 Menulis {{ $n }} @endif
                        </span>
                        @if ($isCorrect === true)<span class="pkt-badge pkt-tag-ok">Benar +{{ (int)($p['poin'] ?? 0) }}</span>
                        @elseif ($isCorrect === false)<span class="pkt-badge pkt-tag-no">Kurang tepat</span>
                        @else<span class="pkt-badge pkt-tag-manual">Dinilai guru</span>@endif
                    </div>
                    <p class="mt-2 font-black text-[color:var(--gh-ink)]">
                        @if ($t === 'quiz'){{ $p['soal'] ?? '' }}@elseif ($t === 'flashcard'){{ $p['indo'] ?? '' }}@else{{ $p['perintah'] ?? '' }}@endif
                    </p>
                    @if (($t === 'quiz' || $t === 'essay') && ! empty($p['gambar']))<img src="{{ $p['gambar'] }}" alt="Gambar" loading="lazy" style="max-width:100%;height:auto;border-radius:12px;margin:.5rem 0;display:block">@endif
                    <p class="mt-1 text-sm text-[color:var(--gh-body)]"><span class="text-[color:var(--gh-muted)]">Jawabanmu:</span>
                        {{ $ans !== '' ? $ans : '—' }}</p>
                    @if ($t === 'quiz' && $isCorrect === false)
                        <p class="mt-1 text-sm text-[color:var(--gh-green-dark)]">Kunci: {{ $p['jawaban'] ?? '' }}</p>
                    @elseif ($t === 'flashcard' && $isCorrect === false)
                        <p class="mt-1 text-sm text-[color:var(--gh-green-dark)]">Jawaban: {{ $p['english'] ?? '' }}</p>
                    @endif
                </div>
            @endforeach
        @endif
    </section>
</x-layouts.app>
