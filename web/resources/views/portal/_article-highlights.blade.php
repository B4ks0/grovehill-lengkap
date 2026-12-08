<style>
.gh-highlight-hint{display:flex;align-items:center;flex-wrap:wrap;gap:6px 12px;margin:16px 0 -8px;font-size:11px;line-height:1.6;color:var(--gh-muted,#69758a)}
.gh-highlight-hint>span:first-child{display:inline-flex;align-items:center;gap:5px}.gh-highlight-hint svg{width:15px;height:15px;flex:none}
#gh-highlight-status{font-size:10px}#gh-highlight-status.gh-highlight-error{color:#95631a}
#gh-highlight-retry{font:inherit;font-weight:700;color:var(--gh-green-dark,#398f31);text-decoration:underline;background:none;border:0;padding:2px;cursor:pointer}
#gh-highlight-toolbar{position:fixed;left:0;top:0;z-index:65;display:flex;align-items:center;gap:7px;max-width:calc(100vw - 16px);padding:8px;border:1px solid var(--gh-line,#e1e5e9);border-radius:32px;background:var(--gh-paper,#fff);box-shadow:0 6px 24px rgba(22,36,50,.17);touch-action:manipulation}
#gh-highlight-toolbar[hidden],#gh-highlight-toolbar [hidden],#gh-highlight-retry[hidden]{display:none!important}
#gh-highlight-toolbar button{display:inline-flex;align-items:center;justify-content:center;flex:none;position:relative;width:36px;height:36px;padding:0;border:1px solid rgba(0,0,0,.08);border-radius:50%;cursor:pointer;background:var(--mark-color,#f2f4f5);color:#263141;transition:transform .12s ease}
#gh-highlight-toolbar button:active{transform:scale(.92)}#gh-highlight-toolbar button:focus-visible{outline:2px solid var(--gh-green-dark,#398f31);outline-offset:3px}
#gh-highlight-toolbar button[aria-pressed=true]:after{content:'';width:7px;height:12px;border-right:2px solid currentColor;border-bottom:2px solid currentColor;transform:translateY(-2px) rotate(45deg)}
#gh-highlight-toolbar #gh-highlight-erase{margin-left:3px;border:0;border-left:1px solid var(--gh-line,#ddd);border-radius:0;padding-left:7px;width:38px;background:transparent}#gh-highlight-erase svg{width:21px;height:21px}
::highlight(gh-article-yellow){background:#ffe483;color:#263141}::highlight(gh-article-green){background:#b7e5ba;color:#263141}::highlight(gh-article-blue){background:#b8dcf8;color:#263141}::highlight(gh-article-pink){background:#f7c3d8;color:#263141}::highlight(gh-article-purple){background:#dcc7f5;color:#263141}
mark[data-gh-highlight]{color:inherit;border-radius:2px;padding:0}mark[data-gh-highlight][data-color=yellow]{background:#ffe483}mark[data-gh-highlight][data-color=green]{background:#b7e5ba}mark[data-gh-highlight][data-color=blue]{background:#b8dcf8}mark[data-gh-highlight][data-color=pink]{background:#f7c3d8}mark[data-gh-highlight][data-color=purple]{background:#dcc7f5}
@media print{.gh-highlight-hint,#gh-highlight-toolbar{display:none!important}mark[data-gh-highlight]{background:transparent!important}::highlight(gh-article-yellow){background:transparent}::highlight(gh-article-green){background:transparent}::highlight(gh-article-blue){background:transparent}::highlight(gh-article-pink){background:transparent}::highlight(gh-article-purple){background:transparent}}
@media(prefers-reduced-motion:reduce){#gh-highlight-toolbar button{transition:none}}
</style>
<div id="gh-highlight-toolbar" role="toolbar" aria-label="Warna sorotan teks" hidden>
<button type="button" data-highlight-color="yellow" aria-label="Sorot kuning" title="Kuning" aria-pressed="false" style="--mark-color:#ffe483"></button>
<button type="button" data-highlight-color="green" aria-label="Sorot hijau" title="Hijau" aria-pressed="false" style="--mark-color:#b7e5ba"></button>
<button type="button" data-highlight-color="blue" aria-label="Sorot biru" title="Biru" aria-pressed="false" style="--mark-color:#b8dcf8"></button>
<button type="button" data-highlight-color="pink" aria-label="Sorot merah muda" title="Merah muda" aria-pressed="false" style="--mark-color:#f7c3d8"></button>
<button type="button" data-highlight-color="purple" aria-label="Sorot ungu" title="Ungu" aria-pressed="false" style="--mark-color:#dcc7f5"></button>
<button type="button" id="gh-highlight-erase" aria-label="Hapus sorotan" title="Hapus sorotan" hidden><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m15 4 5 5a2 2 0 0 1 0 3l-8 8H7l-4-4a2 2 0 0 1 0-3l9-9a2 2 0 0 1 3 0Z"/><path d="m8 9 8 8M12 20h9"/></svg></button></div>
<script id="gh-highlight-config" type="application/json">{!! json_encode(['user'=>(int)$student->id,'item'=>(int)$item->id,'language'=>$ghBhs,'url'=>route('portal.library.highlights.index',$item->id),'csrf'=>csrf_token()], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_THROW_ON_ERROR) !!}</script>
<script>
(() => {
    'use strict';
    const article = document.getElementById('gh-highlight-article');
    const bar = document.getElementById('gh-highlight-toolbar');
    if (!article || !bar) return;
    if (window.ghDestroyArticleHighlights) window.ghDestroyArticleHighlights();
    const config = JSON.parse(document.getElementById('gh-highlight-config').textContent);
    const status = document.getElementById('gh-highlight-status');
    const retry = document.getElementById('gh-highlight-retry');
    const erase = document.getElementById('gh-highlight-erase');
    const colors = ['yellow', 'green', 'blue', 'pink', 'purple'];
    const key = 'ghArticleHighlights:v1:' + config.user + ':' + config.item + ':' + config.language;
    const events = new AbortController();
    const native = !!(window.Highlight && window.CSS && CSS.highlights);
    let localStored = true;
    let alive = true, selectionTimer = 0, retryTimer = 0, saving = false, loaded = false;
    let loading = null, base = {version: 0, highlights: []}, pending = [], selected = null, activeId = null;
    let rendered = [], text = '', textNodes = [];
    try {
        const cache = JSON.parse(localStorage.getItem(key) || 'null');
        if (cache && cache.base && Array.isArray(cache.base.highlights) && Array.isArray(cache.pending)) {
            base = cache.base;
            pending = cache.pending;
        }
    } catch (_) {}
    function on(target, name, fn, options = {}) { target.addEventListener(name, fn, {...options, signal: events.signal}); }
    function uuid() {
        if (crypto.randomUUID) return crypto.randomUUID();
        const data = crypto.getRandomValues(new Uint8Array(16)); data[6] = (data[6] & 15) | 64; data[8] = (data[8] & 63) | 128;
        const h = Array.from(data, x => x.toString(16).padStart(2, '0')).join('');
        return h.slice(0, 8) + '-' + h.slice(8, 12) + '-' + h.slice(12, 16) + '-' + h.slice(16, 20) + '-' + h.slice(20);
    }
    function splitId(value) {
        let h = 2166136261, out = '';
        for (let round = 0; round < 4; round++) {
            for (let i = 0; i < value.length; i++) h = Math.imul(h ^ value.charCodeAt(i), 16777619);
            h = Math.imul(h ^ round, 16777619); out += (h >>> 0).toString(16).padStart(8, '0');
        }
        return out.slice(0, 8) + '-' + out.slice(8, 12) + '-4' + out.slice(13, 16) + '-8' + out.slice(17, 20) + '-' + out.slice(20);
    }
    function remember() {
        try { localStorage.setItem(key, JSON.stringify({base, pending})); localStored = true; } catch (_) { localStored = false; }
    }
    function message(value, error = false) {
        if (!alive) return;
        status.textContent = value;
        status.classList.toggle('gh-highlight-error', error);
        retry.hidden = !error;
    }
    function indexText() {
        text = ''; textNodes = [];
        const walker = document.createTreeWalker(article, NodeFilter.SHOW_TEXT, {acceptNode(node) {
            return node.parentElement.closest('script,style,[data-no-highlight]') ? NodeFilter.FILTER_REJECT : NodeFilter.FILTER_ACCEPT;
        }});
        let node;
        while ((node = walker.nextNode())) { textNodes.push({node, start: text.length, end: text.length + node.length}); text += node.data; }
    }
    function markData(start, end, color, id = uuid()) {
        return {id, start, end, color, quote: text.slice(start, end),
            prefix: Array.from(text.slice(0, start)).slice(-48).join(''),
            suffix: Array.from(text.slice(end)).slice(0, 48).join('')};
    }
    function locate(mark) {
        if (!mark || !colors.includes(mark.color) || typeof mark.quote !== 'string' || !mark.quote.trim()) return null;
        if (text.slice(mark.start, mark.end) === mark.quote) return {...mark};
        // Jika materi direvisi, cari teks dan konteksnya. Teks ambigu tidak dipindahkan sembarangan.
        let at = text.indexOf(mark.quote), best = null, bestScore = -1, tied = false, count = 0;
        while (at !== -1 && count++ < 1000) {
            let score = 0;
            if (mark.prefix && text.slice(Math.max(0, at - mark.prefix.length), at) === mark.prefix) score += 1;
            if (mark.suffix && text.slice(at + mark.quote.length, at + mark.quote.length + mark.suffix.length) === mark.suffix) score += 1;
            if (score > bestScore) { best = at; bestScore = score; tied = false; }
            else if (score === bestScore) tied = true;
            at = text.indexOf(mark.quote, at + 1);
        }
        return best === null || tied ? null : {...mark, start: best, end: best + mark.quote.length};
    }
    function applyActions() {
        let marks = base.highlights.map(mark => locate(mark) || mark);
        for (const action of pending) {
            if (action.type === 'erase') { marks = marks.filter(m => m.id !== action.target); continue; }
            const paint = locate(action.mark);
            if (!paint) { if (!marks.some(m => m.id === action.mark.id)) marks.push(action.mark); continue; }
            const next = [];
            for (const old of marks) {
                const m = locate(old);
                if (!m || m.end <= paint.start || m.start >= paint.end) { next.push(old); continue; }
                if (m.start < paint.start) {
                    const part = markData(m.start, paint.start, m.color, splitId(m.id + action.id + 'left'));
                    if (part.quote.trim()) next.push(part);
                }
                if (m.end > paint.end) {
                    const part = markData(paint.end, m.end, m.color, splitId(m.id + action.id + 'right'));
                    if (part.quote.trim()) next.push(part);
                }
            }
            next.push(paint); marks = next;
        }
        return marks;
    }
    function rangeFor(start, end) {
        const first = textNodes.find(n => n.end > start && n.start <= start);
        const last = textNodes.find(n => n.end >= end && n.start < end);
        if (!first || !last) return null;
        const range = document.createRange(); range.setStart(first.node, start - first.start); range.setEnd(last.node, end - last.start); return range;
    }
    function clearPainting() {
        if (native) colors.forEach(c => CSS.highlights.delete('gh-article-' + c));
        else {
            article.querySelectorAll('mark[data-gh-highlight]').forEach(mark => mark.replaceWith(...mark.childNodes));
            article.normalize();
        }
    }
    function render() {
        if (!alive || !article.isConnected) return;
        const keepSelection = native ? null : selectedOffsets();
        clearPainting(); indexText();
        rendered = applyActions().map(locate).filter(Boolean);
        if (native) {
            for (const color of colors) {
                const ranges = rendered.filter(m => m.color === color).map(m => rangeFor(m.start, m.end)).filter(Boolean);
                if (ranges.length) CSS.highlights.set('gh-article-' + color, new Highlight(...ranges));
            }
        } else {
            // Pembungkus hanya pada simpul teks: tautan, rumus, dan struktur artikel tetap utuh.
            for (const row of [...textNodes].reverse()) {
                const matches = rendered.filter(m => m.start < row.end && m.end > row.start).sort((a,b) => b.start - a.start);
                for (const m of matches) {
                    const start = Math.max(0, m.start - row.start), end = Math.min(row.end, m.end) - row.start;
                    if (end <= start) continue;
                    const target = row.node.splitText(start); target.splitText(end - start);
                    const el = document.createElement('mark'); el.dataset.ghHighlight = m.id; el.dataset.color = m.color;
                    target.replaceWith(el); el.appendChild(target);
                }
            }
            indexText();
            if (keepSelection) {
                const restored = rangeFor(keepSelection.start, keepSelection.end);
                if (restored) { getSelection().removeAllRanges(); getSelection().addRange(restored); }
            }
        }
    }
    function close() { bar.hidden = true; selected = null; activeId = null; }
    function position() {
        if (bar.hidden || !selected) return;
        const range = rangeFor(selected.start, selected.end);
        if (!range) return close();
        const rect = range.getBoundingClientRect(), vv = window.visualViewport;
        const top = vv ? vv.offsetTop : 0, height = vv ? vv.height : innerHeight;
        const width = vv ? vv.width : innerWidth;
        const box = bar.getBoundingClientRect();
        const x = Math.max(8, Math.min(width - box.width - 8, rect.left + rect.width / 2 - box.width / 2));
        let y = rect.bottom + 12;
        if (y + box.height > top + height - 80) y = rect.top - box.height - 12;
        y = Math.max(top + 8, Math.min(y, top + height - box.height - 8));
        bar.style.transform = 'translate(' + Math.round(x) + 'px,' + Math.round(y) + 'px)';
    }
    function showSelection(start, end, mark = null) {
        selected = {start, end}; activeId = mark ? mark.id : null;
        erase.hidden = !mark;
        bar.querySelectorAll('[data-highlight-color]').forEach(b => b.setAttribute('aria-pressed', String(!!mark && b.dataset.highlightColor === mark.color)));
        bar.hidden = false; position();
    }
    function selectedOffsets() {
        const selection = getSelection();
        if (!selection || selection.isCollapsed || !selection.rangeCount) return null;
        const range = selection.getRangeAt(0);
        if (!article.contains(range.startContainer) || !article.contains(range.endContainer)) return null;
        const before = document.createRange(); before.selectNodeContents(article); before.setEnd(range.startContainer, range.startOffset);
        const start = before.toString().length;
        const end = start + range.toString().length;
        if (!text.slice(start, end).trim()) return null;
        return {start, end};
    }
    function readSelection() {
        if (!alive || !article.isConnected || bar.contains(document.activeElement)) return;
        const offsets = selectedOffsets();
        if (!offsets) { if (!activeId) close(); return; }
        if (offsets.end - offsets.start > 5000) { close(); message('Pilih maksimal 5.000 karakter untuk satu sorotan.', true); return; }
        const same = rendered.find(m => m.start === offsets.start && m.end === offsets.end);
        showSelection(offsets.start, offsets.end, same || null);
    }
    function queue(action) {
        const old = pending; pending = [...pending, action];
        if (applyActions().length > 500) { pending = old; message('Sorotan artikel sudah penuh. Hapus beberapa sorotan untuk menambah yang baru.', true); return; }
        close(); getSelection()?.removeAllRanges(); render(); remember(); message('Menyimpan sorotan…'); flush();
    }
    async function load() {
        if (loaded) return true;
        if (loading) return loading;
        loading = (async () => {
            const controller = new AbortController();
            const timer = setTimeout(() => controller.abort(), 20000);
            try {
                const response = await fetch(config.url + '?language=' + config.language, {credentials: 'same-origin', cache: 'no-store', signal: controller.signal, headers: {'Accept': 'application/json'}});
                if (!response.ok) throw new Error('load');
                const data = await response.json();
                if (!alive) return false;
                base = data.state; loaded = true; render(); remember();
                if (!pending.length) message(base.highlights.length ? 'Sorotan tersimpan di akun' : '');
                return true;
            } catch (_) {
                if (alive) message(pending.length ? (localStored ? 'Belum tersinkron. Sorotan disimpan di perangkat ini.' : 'Belum tersinkron. Jangan tutup halaman; coba lagi saat tersambung.') : 'Sorotan akun belum dapat dimuat. Coba lagi saat tersambung.', true);
                return false;
            } finally { clearTimeout(timer); loading = null; }
        })();
        return loading;
    }
    async function flush() {
        if (saving || !alive || !pending.length) return;
        saving = true; let again = false;
        try {
            if (!await load()) throw new Error('offline');
            while (alive && pending.length) {
                const sent = [...pending], marks = applyActions();
                const controller = new AbortController();
                const timer = setTimeout(() => controller.abort(), 20000);
                let response;
                try {
                    response = await fetch(config.url, {method: 'PUT', credentials: 'same-origin', cache: 'no-store', signal: controller.signal,
                        headers: {'Accept': 'application/json', 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || config.csrf},
                        body: JSON.stringify({language: config.language, version: base.version, highlights: marks})});
                } finally { clearTimeout(timer); }
                const data = await response.json();
                if (!alive) return;
                if (response.status === 409 && data.state) { base = data.state; render(); remember(); again = true; break; }
                if (!response.ok) {
                    if (response.status === 419 || response.status === 401) throw new Error('login');
                    if (response.status === 422) throw new Error('invalid');
                    throw new Error('save');
                }
                base = data.state;
                const ids = new Set(sent.map(a => a.id)); pending = pending.filter(a => !ids.has(a.id));
                render(); remember(); message(pending.length ? 'Menyimpan sorotan…' : 'Sorotan tersimpan di akun');
            }
        } catch (error) {
            if (alive) {
                message(error.message === 'login' ? 'Sesi masuk berakhir. Masuk kembali agar sorotan tersinkron.' : error.message === 'invalid' ? 'Sorotan belum tersinkron. Pilih ulang teks jika masalah berlanjut.' : (localStored ? 'Belum tersinkron. Sorotan disimpan di perangkat ini.' : 'Belum tersinkron. Jangan tutup halaman; coba lagi saat tersambung.'), true);
                clearTimeout(retryTimer); retryTimer = setTimeout(() => { loaded = false; flush(); }, 15000);
            }
        } finally {
            saving = false;
            if (again && alive) { clearTimeout(retryTimer); retryTimer = setTimeout(flush, 250); }
        }
    }
    on(document, 'selectionchange', () => { clearTimeout(selectionTimer); selectionTimer = setTimeout(readSelection, 180); });
    on(document, 'pointerup', () => { clearTimeout(selectionTimer); selectionTimer = setTimeout(readSelection, 60); });
    on(bar, 'pointerdown', event => { if (event.target.closest('button')) event.preventDefault(); });
    on(bar, 'click', event => {
        const button = event.target.closest('button'); if (!button || !selected) return;
        if (button === erase && activeId) queue({id: uuid(), type: 'erase', target: activeId});
        else if (colors.includes(button.dataset.highlightColor)) queue({id: uuid(), type: 'paint', mark: markData(selected.start, selected.end, button.dataset.highlightColor, activeId || uuid())});
    });
    on(article, 'click', event => {
        if (event.target.closest('a,button,input,textarea') || !getSelection()?.isCollapsed) return;
        const direct = event.target.closest('mark[data-gh-highlight]');
        let mark = direct ? rendered.find(m => m.id === direct.dataset.ghHighlight) : null;
        if (!mark) {
            const caret = document.caretPositionFromPoint ? document.caretPositionFromPoint(event.clientX, event.clientY) : document.caretRangeFromPoint?.(event.clientX, event.clientY);
            const node = caret?.offsetNode || caret?.startContainer, offset = caret?.offset ?? caret?.startOffset;
            const row = textNodes.find(n => n.node === node);
            if (row) {
                const point = row.start + offset;
                mark = [...rendered].reverse().find(m => point >= m.start && point < m.end);
                if (mark) {
                    const rects = rangeFor(mark.start, mark.end)?.getClientRects() || [];
                    if (!Array.from(rects).some(r => event.clientX >= r.left - 2 && event.clientX <= r.right + 2 && event.clientY >= r.top - 2 && event.clientY <= r.bottom + 2)) mark = null;
                }
            }
        }
        if (mark) showSelection(mark.start, mark.end, mark); else close();
    });
    on(document, 'pointerdown', event => { if (!bar.contains(event.target) && !article.contains(event.target)) close(); });
    on(document, 'keydown', event => { if (event.key === 'Escape') close(); });
    on(window, 'scroll', () => { if (!bar.hidden) position(); }, {passive: true});
    on(window, 'resize', position, {passive: true});
    if (window.visualViewport) { on(visualViewport, 'resize', position); on(visualViewport, 'scroll', position); }
    on(window, 'online', () => { loaded = false; load().then(() => flush()); });
    on(window, 'storage', event => { if (event.key === key && !saving && !pending.length) { loaded = false; load(); } });
    on(retry, 'click', () => { loaded = false; load().then(() => flush()); });
    on(window, 'pageshow', event => { if (event.persisted) { loaded = false; load().then(() => flush()); } });
    window.ghDestroyArticleHighlights = () => {
        alive = false; events.abort(); clearTimeout(selectionTimer); clearTimeout(retryTimer); clearPainting();
    };
    indexText(); render();
    if (pending.length) message('Sorotan menunggu sinkronisasi…');
    load().then(() => flush());
})();

</script>
