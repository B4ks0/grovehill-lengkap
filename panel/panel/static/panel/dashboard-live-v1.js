/* Perbarui angka dari Hostinger tanpa reload, kedipan, atau menggeser posisi baca. */
(() => {
  'use strict';
  const root = document.getElementById('dashboard-live');
  if (!root) return;
  window.__dashboardFinanceLive = true;
  const content = document.getElementById('dashboard-content');
  const status = document.getElementById('dashboard-live-status');
  const clock = document.getElementById('dashboard-live-time');
  const refresh = document.getElementById('dashboard-refresh');
  const interval = Number(root.dataset.interval) || 15000;
  let timer, busy = false, version = '', failures = 0, expired = false, leaving = false, financeQueued = false;
  const key = node => node.nodeType === 1 ? (node.id || node.getAttribute('data-dashboard-key') || node.getAttribute('data-bulan') || node.getAttribute('data-label')) : null;
  const compatible = (a, b) => a && a.nodeType === b.nodeType && a.nodeName === b.nodeName && key(a) === key(b);

  // Pertahankan simpul yang sama: fokus, details terbuka, dan scroll tabel tidak hilang.
  function patch(current, next) {
    if (current.nodeType !== 1) {
      if (current.nodeValue !== next.nodeValue) current.nodeValue = next.nodeValue;
      return;
    }
    const preserve = name => current.tagName === 'DETAILS' && name === 'open';
    for (const attr of [...current.attributes]) {
      if (!preserve(attr.name) && !next.hasAttribute(attr.name)) current.removeAttribute(attr.name);
    }
    for (const attr of [...next.attributes]) {
      if (!preserve(attr.name) && current.getAttribute(attr.name) !== attr.value) current.setAttribute(attr.name, attr.value);
    }
    const keyed = new Map([...current.childNodes].filter(n => key(n)).map(n => [key(n), n]));
    let cursor = current.firstChild;
    for (const wanted of [...next.childNodes]) {
      let match = key(wanted) ? keyed.get(key(wanted)) : cursor;
      if (!compatible(match, wanted)) match = null;
      if (!match) {
        current.insertBefore(wanted.cloneNode(true), cursor);
      } else {
        if (match !== cursor) current.insertBefore(match, cursor);
        patch(match, wanted);
        cursor = match.nextSibling;
      }
    }
    while (cursor) { const remove = cursor; cursor = cursor.nextSibling; remove.remove(); }
  }

  let calendarMonth;
  function selectCalendarMonth(month) {
    const months = [...content.querySelectorAll('[data-calendar-month]')];
    const index = months.findIndex(panel => panel.dataset.calendarMonth === month);
    if (index < 0) return;
    calendarMonth = month;
    months.forEach((panel, position) => { panel.hidden = position !== index; });
    content.querySelector('[data-calendar-title]').textContent = months[index].dataset.calendarLabel;
    content.querySelector('[data-calendar-step="-1"]').disabled = index === 0;
    content.querySelector('[data-calendar-step="1"]').disabled = index === months.length - 1;
  }

  function selectMonth(month, scroll = false, updateHash = false) {
    const selected = [...content.querySelectorAll('.bulan-btn')].find(b => b.dataset.bulan === month);
    if (!selected) return;
    content.querySelectorAll('.bulan-btn').forEach(b => {
      const active = b === selected;
      b.classList.toggle('is-picked', active);
      b.setAttribute('aria-pressed', String(active));
    });
    content.querySelectorAll('[data-label]').forEach(label => label.classList.toggle('picked', label.dataset.label === month));
    content.querySelectorAll('.detail-bulan').forEach(detail => { detail.hidden = detail.id !== 'detail-' + month; });
    if (updateHash || !calendarMonth) selectCalendarMonth(month);
    if (updateHash) history.replaceState(history.state, '', '#bulan-' + month);
    if (scroll && window.innerWidth < 1200) document.getElementById('detail-bulan')?.scrollIntoView({behavior: 'smooth', block: 'start'});
  }
  function fromHash(scroll = false) {
    const match = location.hash.match(/^#bulan-(\d{4}-\d{2})$/);
    if (match) selectMonth(match[1], scroll);
  }
  function apply(html) {
    const fragment = document.createElement('div'); fragment.id = content.id; fragment.innerHTML = html;
    const month = content.querySelector('.bulan-btn.is-picked')?.dataset.bulan;
    const scrolls = [...document.querySelectorAll('.layout > main, #dashboard-content .scroll-y, #dashboard-content .table-wrap')].map(node => [node, node.scrollTop, node.scrollLeft]);
    const x = window.scrollX, y = window.scrollY;
    patch(content, fragment);
    selectMonth(month || content.querySelector('.bulan-btn.is-picked')?.dataset.bulan);
    fromHash();
    selectCalendarMonth(calendarMonth);
    content.querySelectorAll('#dashboard-finance-filter input[type="checkbox"]').forEach(input => { input.checked = input.defaultChecked; });
    syncFinanceChecklist();
    content.querySelectorAll('#dashboard-growth-filter input[type="checkbox"]').forEach(input => { input.checked = input.defaultChecked; });
    syncGrowthChecklist();
    for (const [node, top, left] of scrolls) { if (node.isConnected) { node.scrollTop = top; node.scrollLeft = left; } }
    if (window.scrollX !== x || window.scrollY !== y) window.scrollTo(x, y);
    syncGrowthPoint();
  }
  function schedule(delay = interval) {
    clearTimeout(timer);
    if (!expired && !leaving && !document.hidden) timer = setTimeout(update, delay);
  }
  function show(message) { if (status.textContent !== message) status.textContent = message; }
  function registrationBadge(count) {
    const link = document.querySelector('.sidebar a[href="/pendaftaran/"]');
    if (!link || !Number.isInteger(count)) return;
    let badge = link.querySelector('.panel-nav-badge');
    if (!count) { badge?.remove(); return; }
    if (!badge) { badge = document.createElement('span'); badge.className = 'panel-nav-badge'; link.append(badge); }
    badge.textContent = String(count); badge.setAttribute('aria-label', count + ' pendaftar baru');
  }
  async function update(manual = false) {
    clearTimeout(timer);
    if (busy) { if (manual) financeQueued = true; return; }
    if (expired || leaving || document.hidden) return;
    busy = true; refresh.disabled = true; refresh.setAttribute('aria-busy', 'true');
    if (manual) show('Memperbarui data…');
    const requestedSearch = location.search;
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 45000);
    try {
      const url = new URL(root.dataset.endpoint, location.origin);
      url.search = requestedSearch;
      if (version) url.searchParams.set('version', version);
      const response = await fetch(url, {credentials: 'same-origin', cache: 'no-store', signal: controller.signal, headers: {'Accept': 'application/json'}});
      if (response.redirected || response.status === 401 || response.status === 403) {
        expired = true; show('Sesi berakhir · tekan Masuk kembali'); refresh.textContent = 'Masuk kembali'; return;
      }
      if (!response.ok || !(response.headers.get('Content-Type') || '').includes('application/json')) throw new Error('Data belum tersedia');
      const result = await response.json();
      if (!result.ok || typeof result.version !== 'string') throw new Error('Data belum lengkap');
      if (requestedSearch !== location.search) { financeQueued = true; return; }
      if (typeof result.html === 'string' && result.version !== version) apply(result.html);
      version = result.version; failures = 0;
      document.getElementById('dashboard-date').textContent = 'Gambaran seluruh panel per ' + result.date_label;
      registrationBadge(result.pendaftar_baru);
      const time = new Date(result.checked_at);
      if (Number.isFinite(time.getTime())) clock.textContent = ' · Dicek ' + time.toLocaleTimeString('id-ID', {hour: '2-digit', minute: '2-digit', second: '2-digit', timeZone: 'Asia/Makassar'}) + ' WITA';
      show('Pembaruan otomatis setiap 15 detik');
    } catch (_) {
      failures += 1;
      show('Koneksi terganggu · data terakhir tetap tampil, mencoba kembali');
    } finally {
      clearTimeout(timeout); busy = false; refresh.disabled = false; refresh.removeAttribute('aria-busy');
      if (financeQueued) { financeQueued = false; schedule(0); }
      else schedule(Math.min(interval * 2 ** Math.min(failures, 2), 60000));
    }
  }
  function syncFinanceChecklist() {
    const form = content.querySelector('#dashboard-finance-filter');
    if (!form) return;
    const options = [...form.querySelectorAll('[name="keuangan_kelas"]')];
    const master = form.querySelector('[data-finance-all]');
    master.checked = options.every(input => input.checked);
    master.indeterminate = !master.checked && options.some(input => input.checked);
  }
  // Body-level tooltip stays anchored to the chosen SVG point during live updates.
  let growthSelected = null;
  const growthTooltip = document.createElement('div');
  growthTooltip.id = 'growth-point-tooltip';
  growthTooltip.className = 'growth-point-tooltip';
  growthTooltip.hidden = true;
  growthTooltip.setAttribute('role', 'status');
  growthTooltip.setAttribute('aria-live', 'polite');
  document.body.append(growthTooltip);
  function hideGrowthPoint() {
    growthSelected = null; growthTooltip.hidden = true;
    content.querySelectorAll('.growth-point').forEach(point => {
      point.setAttribute('aria-pressed', 'false'); point.removeAttribute('aria-describedby');
    });
  }
  function syncGrowthPoint() {
    if (!growthSelected) return;
    const point = [...content.querySelectorAll('.growth-point')].find(p => p.dataset.growthKey === growthSelected);
    if (!point) { hideGrowthPoint(); return; }
    content.querySelectorAll('.growth-point').forEach(p => {
      p.setAttribute('aria-pressed', String(p === point));
      if (p !== point) p.removeAttribute('aria-describedby');
    });
    const memberData = document.getElementById(point.dataset.growthMembers)?.textContent || '[]';
    const signature = JSON.stringify([point.dataset.growthLabel, point.dataset.growthAdded, point.dataset.growthTotal, memberData]);
    // Preserve list scroll position and avoid repeated screen-reader announcements.
    if (growthTooltip.dataset.contentVersion !== signature) {
      const label = document.createElement('strong'); label.textContent = point.dataset.growthLabel;
      const added = document.createElement('span'); added.className = 'growth-point-new';
      added.textContent = '+' + point.dataset.growthAdded + ' murid baru';
      const total = document.createElement('span'); total.textContent = 'Total kumulatif: ' + point.dataset.growthTotal;
      growthTooltip.replaceChildren(label, added, total);
      let members;
      try { members = JSON.parse(memberData); } catch (_) { members = null; }
      if (Array.isArray(members) && members.length) {
        const list = document.createElement('ul'); list.className = 'growth-point-members';
        list.setAttribute('aria-label', 'Murid baru dan kelas saat ini');
        for (const member of members) {
          const item = document.createElement('li');
          const name = document.createElement('span'); name.className = 'growth-member-name';
          name.textContent = member.name;
          const group = document.createElement('small');
          group.textContent = member.class_label + (member.active ? '' : ' · nonaktif');
          item.append(name, group); list.append(item);
        }
        growthTooltip.append(list);
      } else {
        const empty = document.createElement('span'); empty.className = 'growth-point-empty';
        empty.textContent = point.dataset.growthAdded === '0' ? 'Tidak ada murid baru pada periode ini.' : 'Daftar nama belum tersedia.';
        growthTooltip.append(empty);
      }
      growthTooltip.dataset.contentVersion = signature;
    }
    point.setAttribute('aria-describedby', growthTooltip.id);
    const marker = point.querySelector('.growth-dot').getBoundingClientRect();
    if (marker.bottom < 0 || marker.top > innerHeight) { growthTooltip.hidden = true; return; }
    growthTooltip.hidden = false;
    const box = growthTooltip.getBoundingClientRect();
    const x = Math.min(Math.max(8, marker.left + marker.width / 2 - box.width / 2), innerWidth - box.width - 8);
    let y = marker.top - box.height - 12;
    if (y < 8) y = marker.bottom + 12;
    growthTooltip.style.left = Math.round(x) + 'px';
    growthTooltip.style.top = Math.max(8, Math.min(y, innerHeight - box.height - 8)) + 'px';
  }
  function selectGrowthPoint(point) { growthSelected = point.dataset.growthKey; syncGrowthPoint(); }
  content.addEventListener('click', event => {
    const chart = event.target.closest('.growth-chart');
    if (!chart) return;
    let point = event.target.closest('.growth-point');
    // Pick the nearest centre so overlapping touch hit areas cannot select a neighbouring day.
    if (event.detail) {
      let distance = 28; point = null;
      for (const candidate of chart.querySelectorAll('.growth-point')) {
        const r = candidate.querySelector('.growth-dot').getBoundingClientRect();
        const d = Math.hypot(event.clientX - r.left - r.width / 2, event.clientY - r.top - r.height / 2);
        if (d < distance) { distance = d; point = candidate; }
      }
    }
    if (point) selectGrowthPoint(point);
  });
  content.addEventListener('keydown', event => {
    const point = event.target.closest('.growth-point'); if (!point) return;
    if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); selectGrowthPoint(point); }
    if (event.key === 'ArrowLeft' || event.key === 'ArrowRight') {
      event.preventDefault();
      const points = [...point.closest('.growth-chart').querySelectorAll('.growth-point')];
      const next = points[points.indexOf(point) + (event.key === 'ArrowRight' ? 1 : -1)];
      if (next) { next.focus({preventScroll: true}); selectGrowthPoint(next); }
    }
  });
  document.addEventListener('click', event => { if (!event.target.closest('.growth-chart, #growth-point-tooltip')) hideGrowthPoint(); });
  document.addEventListener('keydown', event => { if (event.key === 'Escape') hideGrowthPoint(); });
  document.addEventListener('scroll', syncGrowthPoint, {capture: true, passive: true});
  window.addEventListener('resize', syncGrowthPoint, {passive: true});
  function syncGrowthChecklist() {
    const form = content.querySelector('#dashboard-growth-filter');
    if (!form) return;
    const options = [...form.querySelectorAll('[name="growth_class"]')];
    const master = form.querySelector('[data-growth-all]');
    master.checked = options.every(input => input.checked);
    master.indeterminate = !master.checked && options.some(input => input.checked);
  }
  content.addEventListener('submit', event => {
    const form = event.target.closest('#dashboard-growth-filter');
    if (!form) return;
    event.preventDefault();
    const url = new URL(location.href);
    for (const key of [...url.searchParams.keys()]) if (key.startsWith('growth_')) url.searchParams.delete(key);
    for (const [key, value] of new FormData(form)) if (key.startsWith('growth_')) url.searchParams.append(key, value);
    history.replaceState(history.state, '', url);
    version = '';
    update(true);
  });
  content.addEventListener('change', event => {
    const form = event.target.closest('#dashboard-growth-filter');
    if (!form) return;
    if (event.target.matches('[data-growth-all]')) form.querySelectorAll('[name="growth_class"]').forEach(input => { input.checked = event.target.checked; });
    syncGrowthChecklist();
    const custom = form.querySelector('[data-growth-dates]');
    custom.hidden = form.elements.growth_period.value !== 'custom';
    if (event.target.type === 'checkbox' || (event.target.name === 'growth_period' && custom.hidden)) form.requestSubmit();
  });
  content.querySelectorAll('#dashboard-growth-filter input[type="checkbox"]').forEach(input => { input.checked = input.defaultChecked; });
  syncGrowthChecklist();
  // Browser dapat memulihkan status checkbox lama setelah halaman dibuka kembali.
  // Pilihan awal harus sama dengan data keuangan yang dirender server.
  content.querySelectorAll('#dashboard-finance-filter input[type="checkbox"]').forEach(input => { input.checked = input.defaultChecked; });
  content.addEventListener('change', event => {
    const form = event.target.closest('#dashboard-finance-filter');
    if (!form) return;
    if (event.target.matches('[data-finance-all]')) form.querySelectorAll('[name="keuangan_kelas"]').forEach(input => { input.checked = event.target.checked; });
    syncFinanceChecklist();
    const url = new URL(location.href);
    for (const name of ['filter_keuangan', 'keuangan_kelas', 'filtered', 'program', 'kelas', 'status', 'q', 'nonaktif', 'halaman']) url.searchParams.delete(name);
    for (const [name, value] of new FormData(form)) if (!name.startsWith('growth_')) url.searchParams.append(name, value);
    history.replaceState(history.state, '', url);
    version = '';
    update(true);
  });
  syncFinanceChecklist();
  content.addEventListener('click', event => {
    const step = event.target.closest('[data-calendar-step]');
    if (step) {
      const months = [...content.querySelectorAll('[data-calendar-month]')];
      const index = months.findIndex(panel => !panel.hidden);
      const target = months[index + Number(step.dataset.calendarStep)];
      if (target) selectCalendarMonth(target.dataset.calendarMonth);
      return;
    }
    const button = event.target.closest('.bulan-btn');
    if (button && content.contains(button)) selectMonth(button.dataset.bulan, true, true);
  });
  refresh.addEventListener('click', () => {
    if (expired) { location.assign('/accounts/login/?next=/'); return; }
    update(true);
  });
  window.addEventListener('hashchange', () => fromHash(true));
  window.addEventListener('online', () => schedule(250));
  // Status online browser dapat keliru di Termux/PWA; hasil fetch menjadi acuan.
  window.addEventListener('offline', () => { show('Memeriksa koneksi · data terakhir tetap ditampilkan'); schedule(); });
  window.addEventListener('focus', () => schedule(250));
  document.addEventListener('visibilitychange', () => { if (document.hidden) clearTimeout(timer); else schedule(250); });
  window.addEventListener('pagehide', () => { leaving = true; clearTimeout(timer); });
  window.addEventListener('pageshow', event => { leaving = false; if (event.persisted) schedule(250); });
  fromHash();
  selectCalendarMonth(content.querySelector('.bulan-btn.is-picked')?.dataset.bulan);
  schedule();
})();
