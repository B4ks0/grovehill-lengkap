/* Filter existing checkbox inputs without changing the server's session-material format. */
(() => {
  const normalize = value => String(value || '').normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('id').trim();
  function initialize() {
    document.querySelectorAll('[data-library-picker]').forEach((root, index) => {
      if (root.dataset.libraryPickerReady) return;
      root.dataset.libraryPickerReady = 'true';
      const dialog = root.querySelector('[data-library-dialog]');
      const open = root.querySelector('[data-library-open]');
      const summary = root.querySelector('[data-library-selected]');
      if (!dialog) { open.hidden = true; return; }
      dialog.id = 'session-library-dialog-' + index;
      open.setAttribute('aria-controls', dialog.id);
      const search = root.querySelector('[data-library-search]');
      const category = root.querySelector('[data-library-category]');
      const kind = root.querySelector('[data-library-kind]');
      const level = root.querySelector('[data-library-level]');
      const count = root.querySelector('[data-library-count]');
      const choiceCount = root.querySelector('[data-library-choice-count]');
      const empty = root.querySelector('[data-library-empty]');
      const scroll = root.querySelector('[data-library-scroll]');
      const pagination = root.querySelector('[data-library-pagination]');
      const pageLabel = root.querySelector('[data-library-page]');
      const prev = root.querySelector('[data-library-prev]'), next = root.querySelector('[data-library-next]');
      const PAGE_SIZE = 12; let page = 1;
      const rows = [...root.querySelectorAll('[data-library-row]')].map(row => {
        const check = row.querySelector('[data-library-check]');
        check.id = 'session-library-check-' + index + '-' + check.value;
        row.querySelector('[data-library-title]').htmlFor = check.id;
        return {row, check, text: normalize(row.dataset.search)};
      });
      let snapshot = new Set(), focusBeforeOpen = null;
      function choices() { return rows.filter(item => item.check.checked); }
      function updateChoiceCount() { choiceCount.textContent = choices().length + ' materi dipilih'; }
      function updateSummary() {
        const selected = choices(); summary.replaceChildren();
        open.textContent = selected.length ? 'Ubah materi (' + selected.length + ')' : 'Pilih materi';
        if (!selected.length) {
          const note = document.createElement('p'); note.className = 'slp-empty-selection'; note.textContent = 'Belum ada materi dipilih.'; summary.append(note); return;
        }
        const list = document.createElement('ul');
        for (const item of selected) {
          const row = document.createElement('li'), title = document.createElement('span'), remove = document.createElement('button');
          title.textContent = item.check.dataset.title;
          remove.type = 'button'; remove.setAttribute('aria-label', 'Hapus pilihan ' + title.textContent);
          remove.title = 'Hapus dari sesi';
          const icon = document.createElement('span'); icon.className = 'panel-icon icon-close'; icon.setAttribute('aria-hidden', 'true'); remove.append(icon);
          remove.addEventListener('click', () => { item.check.checked = false; updateSummary(); updateChoiceCount(); });
          row.append(title, remove); list.append(row);
        }
        summary.append(list);
      }
      for (const [select, name] of [[category, 'category'], [level, 'level']]) {
        const values = [...new Set(rows.map(item => item.row.dataset[name]).filter(Boolean))].sort((a,b) => a.localeCompare(b, 'id'));
        for (const value of values) { const option = document.createElement('option'); option.value = value; option.textContent = value; select.append(option); }
      }
      function filter(resetPage = true) {
        if (resetPage) page = 1;
        const terms = normalize(search.value).split(/\s+/).filter(Boolean);
        const matches = rows.filter(item => terms.every(term => item.text.includes(term)) && (!category.value || item.row.dataset.category === category.value) && (!kind.value || item.row.dataset.kind === kind.value) && (!level.value || item.row.dataset.level === level.value));
        const pageCount = Math.max(1, Math.ceil(matches.length / PAGE_SIZE));
        page = Math.min(page, pageCount);
        const start = (page - 1) * PAGE_SIZE;
        const visible = new Set(matches.slice(start, start + PAGE_SIZE));
        for (const item of rows) item.row.hidden = !visible.has(item);
        empty.hidden = matches.length !== 0;
        count.textContent = matches.length ? (start + 1) + '–' + Math.min(start + PAGE_SIZE, matches.length) + ' dari ' + matches.length + ' materi' : '0 materi';
        pageLabel.textContent = 'Halaman ' + page + ' / ' + pageCount;
        pagination.hidden = matches.length <= PAGE_SIZE;
        prev.disabled = page <= 1; next.disabled = page >= pageCount;
        scroll.scrollTop = 0;
      }
      function close(cancel = false) {
        if (cancel) { for (const item of rows) item.check.checked = snapshot.has(item.check.value); }
        dialog.close(); updateSummary(); updateChoiceCount();
        if (focusBeforeOpen?.isConnected) focusBeforeOpen.focus();
      }
      open.addEventListener('click', () => {
        snapshot = new Set(choices().map(item => item.check.value)); focusBeforeOpen = document.activeElement;
        filter(false); updateChoiceCount(); dialog.showModal(); search.focus();
      });
      root.querySelectorAll('[data-library-cancel]').forEach(button => button.addEventListener('click', () => close(true)));
      root.querySelector('[data-library-apply]').addEventListener('click', () => close());
      dialog.addEventListener('cancel', event => { event.preventDefault(); close(true); });
      dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const rect = dialog.getBoundingClientRect();
        if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) close(true);
      });
      search.addEventListener('input', () => filter());
      dialog.addEventListener('keydown', event => {
        if (event.key === 'Escape') { event.preventDefault(); event.stopPropagation(); close(true); }
        else if (event.key === 'Enter' && event.target.matches('[data-library-search], [data-library-category], [data-library-kind], [data-library-level]')) event.preventDefault();
      });
      for (const select of [category, kind, level]) select.addEventListener('change', () => filter());
      prev.addEventListener('click', () => { if (page > 1) { page--; filter(false); } });
      next.addEventListener('click', () => { page++; filter(false); });
      rows.forEach(item => item.check.addEventListener('change', updateChoiceCount));
      root.querySelector('[data-library-reset]').addEventListener('click', () => { search.value = ''; category.value = ''; kind.value = ''; level.value = ''; filter(); search.focus(); });
      filter(); updateSummary(); updateChoiceCount();
    });
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initialize);
  else initialize();
})();
