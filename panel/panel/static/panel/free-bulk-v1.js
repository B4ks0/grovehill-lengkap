/* Filters only hide rows. Checked eligible students still submit across pages/classes. */
(() => {
  const form = document.querySelector('[data-free-bulk]');
  if (!form) return;
  const data = JSON.parse(document.getElementById('free-bulk-data').textContent);
  const program = form.elements.program, group = form.elements.cg;
  const search = form.querySelector('[data-free-search]');
  const monthInputs = [...form.querySelectorAll('[name="months"]')];
  const normalize = value => String(value).normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('id').trim();
  const rows = data.map(row => ({...row, node:form.querySelector('[data-free-row="'+row.id+'"]'),
    check:form.querySelector('[data-free-check][value="'+row.id+'"]'), text:normalize(row.name)}));
  const all = form.querySelector('[data-free-all]'), submit = form.querySelector('[data-free-submit]');
  const details = form.querySelector('[data-free-selected-details]');
  const selection = form.querySelector('[data-free-selection]');
  const warning = form.querySelector('[data-free-warning]');
  let page = 1, matches = [], selectable = [];
  const PAGE_SIZE = 12;
  const selectedMonths = () => monthInputs.filter(input => input.checked).map(input => input.value);
  const monthLabel = value => monthInputs.find(input => input.value === value)?.parentElement.textContent.trim() || value;
  function issues(row, months) {
    if (!row.eligible) return [row.reason];
    const reasons = months.filter(month => row.paid.includes(month)).map(month => monthLabel(month)+': sudah lunas atau menerima pembayaran.');
    if (new Set([...row.free,...months]).size > 2) reasons.push('Maksimal dua bulan gratis sudah terpakai.');
    return reasons;
  }
  function render(resetPage = false) {
    if (resetPage) page = 1;
    const classroom = program.value === 'classroom';
    form.querySelector('[data-free-class-wrap]').hidden = !classroom;
    group.disabled = !classroom;
    search.disabled = !program.value;
    const months = selectedMonths(), term = normalize(search.value);
    for (const row of rows) {
      row.issues = issues(row, months);
      row.check.disabled = !row.eligible || (row.issues.length > 0 && !row.check.checked);
      const reason = row.node.querySelector('[data-free-reason]');
      const already = months.filter(month => row.free.includes(month)).length;
      reason.textContent = row.issues.length ? row.issues.join(' ') : already && already === months.length ? 'Sudah gratis pada bulan pilihan.' : !months.length ? 'Pilih bulan untuk memeriksa ketentuan.' : 'Dapat diterapkan.';
      reason.classList.toggle('text-danger', row.issues.length > 0 && row.eligible);
    }
    matches = rows.filter(row => program.value && row.program === program.value && (!classroom || !group.value || row.group === group.value) && row.text.includes(term));
    selectable = matches.filter(row => !row.issues.length);
    const count = Math.max(1, Math.ceil(matches.length/PAGE_SIZE));page = Math.min(page,count);
    const start = (page-1)*PAGE_SIZE, shown = new Set(matches.slice(start,start+PAGE_SIZE));
    for (const row of rows) row.node.hidden = !shown.has(row);
    const empty = form.querySelector('[data-free-empty]');empty.hidden = matches.length > 0;
    empty.firstElementChild.textContent = program.value ? 'Tidak ada pelajar pada hasil filter ini.' : 'Pilih program untuk melihat pelajar.';
    form.querySelector('[data-free-result]').textContent = matches.length ? (start+1)+'–'+Math.min(start+PAGE_SIZE,matches.length)+' dari '+matches.length+' pelajar · '+selectable.length+' dapat dipilih' : program.value ? '0 pelajar' : 'Pilih program untuk melihat pelajar.';
    form.querySelector('[data-free-pages]').hidden = count <= 1;
    form.querySelector('[data-free-page]').textContent = 'Halaman '+page+' / '+count;
    form.querySelector('[data-free-prev]').disabled = page <= 1;
    form.querySelector('[data-free-next]').disabled = page >= count;
    all.disabled = !selectable.length;
    all.checked = selectable.length > 0 && selectable.every(row => row.check.checked);
    all.indeterminate = selectable.some(row => row.check.checked) && !all.checked;
    const chosen = rows.filter(row => row.check.checked), invalid = chosen.filter(row => row.issues.length);
    form.querySelector('[data-free-count]').textContent = chosen.length+' pelajar dipilih'+(chosen.length ? ' · lihat pilihan' : '');
    selection.replaceChildren();
    for (const row of chosen) {
      const chip = document.createElement('div'), text = document.createElement('span'), remove = document.createElement('button');
      chip.className = 'free-bulk-chip'+(row.issues.length ? ' is-invalid' : '');
      text.textContent = row.name+' · '+(row.program === 'privat' ? 'Privat' : row.group_name)+(row.issues.length ? ' — '+row.issues.join(' ') : '');
      remove.type = 'button';remove.setAttribute('aria-label','Hapus pilihan '+row.name);
      const icon = document.createElement('span');icon.className = 'panel-icon icon-close';icon.setAttribute('aria-hidden','true');remove.append(icon);
      remove.addEventListener('click',()=>{row.check.checked=false;render();});
      chip.append(text,remove);selection.append(chip);
    }
    warning.hidden = invalid.length === 0;
    warning.textContent = invalid.length+' pilihan belum memenuhi ketentuan. Hapus pilihannya atau ubah bulan gratis.';
    if (invalid.length) details.open = true;
    submit.disabled = !program.value || !months.length || !chosen.length || invalid.length > 0;
    submit.textContent = 'Terapkan gratis'+(chosen.length ? ' ('+chosen.length+' pelajar)' : '');
  }
  program.addEventListener('change',()=>{for(const row of rows)row.check.checked=false;group.value='';search.value='';render(true);});
  group.addEventListener('change',()=>render(true));
  search.addEventListener('input',()=>render(true));
  search.addEventListener('keydown',event=>{if(event.key==='Enter')event.preventDefault();});
  for(const input of monthInputs)input.addEventListener('change',()=>render());
  for(const row of rows)row.check.addEventListener('change',()=>render());
  all.addEventListener('change',()=>{const checked=all.checked;for(const row of (checked?selectable:matches))row.check.checked=checked;render();});
  form.querySelector('[data-free-clear]').addEventListener('click',()=>{for(const row of rows)row.check.checked=false;render();});
  form.querySelector('[data-free-prev]').addEventListener('click',()=>{page=Math.max(1,page-1);render();});
  form.querySelector('[data-free-next]').addEventListener('click',()=>{page++;render();});
  form.addEventListener('submit',event=>{render();if(submit.disabled)event.preventDefault();});
  render();
})();
