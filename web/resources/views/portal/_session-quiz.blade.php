{{--
    Kuis interaktif di halaman sesi. Dipanggil dari portal/session-show untuk blok
    materi bertipe "quiz":
    {"type":"quiz","title":"…","text":"pengantar","items":[{"q":"…","options":["…","…"],"answer":0,"explain":"…"}]}
    Semua teks dirender lewat textContent di JS (tidak ada HTML mentah dari data).
    Skor terbaik disimpan di localStorage per murid + per sesi + per kuis.
--}}
@php
    $quizItems = collect($quiz['items'] ?? [])
        ->filter(fn ($it) => is_array($it) && ! empty($it['q']) && is_array($it['options'] ?? null) && count($it['options']) >= 2)
        ->map(fn ($it) => [
            'q' => (string) $it['q'],
            'options' => array_values(array_map('strval', $it['options'])),
            'answer' => (int) ($it['answer'] ?? 0),
            'explain' => (string) ($it['explain'] ?? ''),
        ])
        ->values()
        ->all();
    // Hasil yang sudah tercatat di server (defensif: tabel bisa belum ada).
    $quizSaved = null;
    try {
        if (isset($quizSessionId, $quizIndex) && \Illuminate\Support\Facades\Schema::hasTable('report_card_app_quizresult')) {
            $quizSaved = \Illuminate\Support\Facades\DB::table('report_card_app_quizresult')
                ->where('user_id', auth()->id())->where('session_id', $quizSessionId)->where('quiz_index', $quizIndex)->first();
        }
    } catch (\Throwable $e) {
        $quizSaved = null;
    }
@endphp
@if (count($quizItems))
@once
<style>
    .ghq { margin-top: 2rem; border: 2px solid var(--gh-green); border-radius: 1.25rem; background: #fff;
        overflow: hidden; box-shadow: 0 10px 30px rgba(26, 92, 62, .08); }
    .ghq-top { padding: 1.1rem 1.2rem; background: var(--gh-green-dark); color: #fff; }
    .ghq-kicker { font-size: .68rem; font-weight: 900; letter-spacing: .09em; text-transform: uppercase; opacity: .85; }
    .ghq-title { margin-top: .25rem; font-size: 1.15rem; font-weight: 900; line-height: 1.3; }
    .ghq-intro { margin-top: .4rem; font-size: .86rem; line-height: 1.55; opacity: .92; }
    .ghq-bar { height: 6px; background: rgba(255, 255, 255, .25); border-radius: 99px; margin-top: .85rem; overflow: hidden; }
    .ghq-bar > span { display: block; height: 100%; width: 0; background: #ffd65a; border-radius: 99px; transition: width .3s ease; }
    .ghq-body { padding: 1.2rem; }
    .ghq-count { font-size: .7rem; font-weight: 900; color: var(--gh-muted); letter-spacing: .06em; text-transform: uppercase;
        display: flex; justify-content: space-between; }
    .ghq-q { margin-top: .5rem; font-size: 1.12rem; font-weight: 800; line-height: 1.45; color: var(--gh-ink); }
    .ghq-opts { margin-top: 1rem; display: grid; gap: .6rem; }
    .ghq-opt { display: flex; align-items: center; gap: .7rem; width: 100%; text-align: left; padding: .8rem .95rem;
        border: 2px solid var(--gh-line); border-radius: .9rem; background: #fff; font-size: .98rem; font-weight: 700;
        color: var(--gh-ink); cursor: pointer; transition: border-color .15s ease, background-color .15s ease, transform .1s ease; }
    .ghq-opt:hover:not(:disabled) { border-color: var(--gh-green); transform: translateY(-1px); }
    .ghq-opt:disabled { cursor: default; }
    .ghq-letter { display: inline-flex; flex: 0 0 auto; width: 1.8rem; height: 1.8rem; align-items: center; justify-content: center;
        border-radius: .55rem; background: var(--gh-cream); font-size: .8rem; font-weight: 900; }
    .ghq-opt.is-right { border-color: #1f9d55; background: #e9f8ef; }
    .ghq-opt.is-right .ghq-letter { background: #1f9d55; color: #fff; }
    .ghq-opt.is-wrong { border-color: #d64545; background: #fdeeee; }
    .ghq-opt.is-wrong .ghq-letter { background: #d64545; color: #fff; }
    .ghq-feedback { margin-top: .9rem; padding: .8rem .95rem; border-radius: .85rem; font-size: .9rem; line-height: 1.55; }
    .ghq-feedback.ok { background: #e9f8ef; color: #14532d; }
    .ghq-feedback.no { background: #fdeeee; color: #7f1d1d; }
    .ghq-feedback b { display: block; margin-bottom: .15rem; }
    .ghq-actions { margin-top: 1rem; display: flex; justify-content: flex-end; gap: .5rem; }
    .ghq-btn { display: inline-flex; align-items: center; gap: .35rem; padding: .65rem 1.15rem; border: 0; border-radius: 99px;
        background: var(--gh-green); color: #fff; font-size: .85rem; font-weight: 900; cursor: pointer; }
    .ghq-btn.alt { background: var(--gh-cream); color: var(--gh-ink); }
    .ghq-result { text-align: center; padding: .5rem 0 .25rem; }
    .ghq-score { font-size: 2.6rem; font-weight: 900; color: var(--gh-green-dark); line-height: 1; }
    .ghq-msg { margin-top: .5rem; font-size: .95rem; font-weight: 700; color: var(--gh-ink); }
    .ghq-best { margin-top: .35rem; font-size: .75rem; font-weight: 800; color: var(--gh-muted); }
    .ghq-review { margin-top: 1.1rem; text-align: left; display: grid; gap: .5rem; }
    .ghq-review div { padding: .6rem .8rem; border-radius: .75rem; font-size: .85rem; line-height: 1.5; background: #fdeeee; color: #7f1d1d; }
    .ghq-review div b { color: #14532d; }
    .ghq-sent { margin-top: .75rem; padding: .6rem .8rem; border-radius: .75rem; font-size: .82rem; font-weight: 800; }
    .ghq-sent.ok { background: #e9f8ef; color: #14532d; }
    .ghq-sent.wait { background: var(--gh-cream); color: var(--gh-muted); }
    .ghq-sent.no { background: #fdeeee; color: #7f1d1d; }
    @media (prefers-reduced-motion: reduce) { .ghq-opt, .ghq-bar > span { transition: none; } }
</style>
@endonce
<section class="ghq" data-ghq data-ghq-key="gh-quiz-{{ $quizKey }}"
    @isset($quizSubmitUrl) data-ghq-url="{{ $quizSubmitUrl }}" data-ghq-index="{{ (int) $quizIndex }}" data-ghq-token="{{ csrf_token() }}" @endisset
    @if ($quizSaved) data-ghq-saved="{{ (int) $quizSaved->best_score }}" @endif>
    <div class="ghq-top">
        <div class="ghq-kicker">⚡ Live Quiz · {{ count($quizItems) }} soal</div>
        <div class="ghq-title">{{ $quiz['title'] ?? 'Kuis' }}</div>
        @if (! empty($quiz['text']))<div class="ghq-intro">{{ $quiz['text'] }}</div>@endif
        <div class="ghq-bar"><span></span></div>
    </div>
    <div class="ghq-body" aria-live="polite"></div>
    <script type="application/json" data-ghq-data>@json($quizItems)</script>
</section>
@once
<script>
(function () {
    function el(tag, cls, text) {
        var n = document.createElement(tag);
        if (cls) n.className = cls;
        if (text !== undefined) n.textContent = text;
        return n;
    }
    function store(key, val) {
        try { if (val === undefined) return JSON.parse(localStorage.getItem(key) || 'null'); localStorage.setItem(key, JSON.stringify(val)); }
        catch (e) { return null; }
    }
    function initQuiz(root) {
        var items = JSON.parse(root.querySelector('[data-ghq-data]').textContent || '[]');
        var body = root.querySelector('.ghq-body');
        var bar = root.querySelector('.ghq-bar > span');
        var key = root.getAttribute('data-ghq-key');
        var i = 0, score = 0, wrong = [], picks = [];
        var url = root.getAttribute('data-ghq-url'), token = root.getAttribute('data-ghq-token');
        var saved = root.getAttribute('data-ghq-saved');
        var letters = 'ABCDEFGH';

        function setBar(n) { bar.style.width = Math.round(n / items.length * 100) + '%'; }

        function start() {
            i = 0; score = 0; wrong = []; picks = []; setBar(0); show();
        }

        function show() {
            var it = items[i];
            body.innerHTML = '';
            var cnt = el('div', 'ghq-count');
            cnt.appendChild(el('span', '', 'Soal ' + (i + 1) + ' / ' + items.length));
            cnt.appendChild(el('span', '', '✅ ' + score));
            body.appendChild(cnt);
            body.appendChild(el('div', 'ghq-q', it.q));
            var opts = el('div', 'ghq-opts');
            var buttons = [];
            it.options.forEach(function (o, k) {
                var b = el('button', 'ghq-opt');
                b.type = 'button';
                b.appendChild(el('span', 'ghq-letter', letters[k]));
                b.appendChild(el('span', '', o));
                b.addEventListener('click', function () { pick(k, buttons); });
                buttons.push(b);
                opts.appendChild(b);
            });
            body.appendChild(opts);
        }

        function pick(k, buttons) {
            var it = items[i];
            picks[i] = k;
            var ok = k === it.answer;
            buttons.forEach(function (b, n) {
                b.disabled = true;
                if (n === it.answer) b.classList.add('is-right');
                else if (n === k) b.classList.add('is-wrong');
            });
            if (ok) score++; else wrong.push({ q: it.q, a: it.options[it.answer] });
            var fb = el('div', 'ghq-feedback ' + (ok ? 'ok' : 'no'));
            fb.appendChild(el('b', '', ok ? '🎉 Benar!' : '❌ Belum tepat. Jawabannya: ' + it.options[it.answer]));
            if (it.explain) fb.appendChild(el('span', '', it.explain));
            body.appendChild(fb);
            setBar(i + 1);
            var act = el('div', 'ghq-actions');
            var next = el('button', 'ghq-btn', i + 1 < items.length ? 'Lanjut →' : 'Lihat skor 🏁');
            next.type = 'button';
            next.addEventListener('click', function () { i++; if (i < items.length) show(); else finish(); });
            act.appendChild(next);
            body.appendChild(act);
            next.focus({ preventScroll: true });
        }

        function finish() {
            var pct = Math.round(score / items.length * 100);
            var best = store(key) || 0;
            if (score > best) { best = score; store(key, best); }
            body.innerHTML = '';
            var r = el('div', 'ghq-result');
            r.appendChild(el('div', 'ghq-score', score + ' / ' + items.length));
            r.appendChild(el('div', 'ghq-msg', pct === 100 ? '🏆 Sempurna! Kamu sudah menguasai materi ini.'
                : pct >= 80 ? '🌟 Hebat! Tinggal sedikit lagi.'
                : pct >= 60 ? '👍 Lumayan! Ulangi sekali lagi supaya makin mantap.'
                : '💪 Tidak apa-apa. Baca lagi materinya, lalu coba ulang.'));
            r.appendChild(el('div', 'ghq-best', 'Skor terbaikmu: ' + best + ' / ' + items.length));
            body.appendChild(r);
            if (wrong.length) {
                var rv = el('div', 'ghq-review');
                wrong.forEach(function (w) {
                    var d = el('div');
                    d.appendChild(document.createTextNode(w.q + ' → '));
                    d.appendChild(el('b', '', w.a));
                    rv.appendChild(d);
                });
                body.appendChild(rv);
            }
            if (url) send(r);
            var act = el('div', 'ghq-actions');
            act.style.justifyContent = 'center';
            var again = el('button', 'ghq-btn', '🔄 Ulangi kuis');
            again.type = 'button';
            again.addEventListener('click', start);
            act.appendChild(again);
            body.appendChild(act);
        }

        function send(box) {
            var st = el('div', 'ghq-sent wait', '📨 Mengirim hasil ke gurumu…');
            box.appendChild(st);
            var tries = 0;
            (function go() {
                tries++;
                fetch(url, {
                    method: 'POST', credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ quiz_index: parseInt(root.getAttribute('data-ghq-index') || '0', 10), answers: picks })
                }).then(function (res) {
                    if (!res.ok) throw new Error(res.status);
                    return res.json();
                }).then(function (d) {
                    st.className = 'ghq-sent ok';
                    st.textContent = '✅ Hasil terkirim & tercatat: ' + d.score + ' / ' + d.total + ' (percobaan ke-' + d.attempts + ', skor terbaik ' + d.best + ').';
                    saved = d.best;
                }).catch(function () {
                    if (tries < 3) { setTimeout(go, 1500 * tries); return; }
                    st.className = 'ghq-sent no';
                    st.textContent = '⚠️ Hasil belum terkirim (koneksi?). Coba ulangi kuis saat internet stabil.';
                });
            })();
        }

        function intro() {
            body.innerHTML = '';
            var best = store(key);
            var r = el('div', 'ghq-result');
            r.appendChild(el('div', 'ghq-msg', 'Jawab satu per satu. Setiap jawaban langsung dinilai.'));
            if (saved !== null) r.appendChild(el('div', 'ghq-sent ok', '✅ Kamu sudah ikut kuis ini. Skor terbaik tercatat: ' + saved + ' / ' + items.length + '. Boleh diulang untuk memperbaiki skor.'));
            else if (best !== null) r.appendChild(el('div', 'ghq-best', 'Skor terbaikmu: ' + best + ' / ' + items.length));
            body.appendChild(r);
            var act = el('div', 'ghq-actions');
            act.style.justifyContent = 'center';
            var go = el('button', 'ghq-btn', '▶ Mulai kuis');
            go.type = 'button';
            go.addEventListener('click', start);
            act.appendChild(go);
            body.appendChild(act);
        }
        intro();
    }
    function boot() { document.querySelectorAll('[data-ghq]').forEach(initQuiz); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot); else boot();
})();
</script>
@endonce
@endif
