(function(){
 if(window.ghSessionPrintPickerBound)return;window.ghSessionPrintPickerBound=true;
 const dialog=()=>document.querySelector('[data-session-print-dialog]');
 function sync(d){const chosen=d.querySelector('[name=print_scope]:checked')?.value==='selected';d.querySelector('[data-session-print-options]').hidden=!chosen;d.querySelectorAll('[data-print-session]').forEach(el=>el.disabled=!chosen||el.hasAttribute('data-unavailable'));d.querySelector('[data-print-picker-error]').hidden=true;}
 document.addEventListener('click',event=>{
  if(event.target.closest('[data-session-print-open]')){const d=dialog();if(d){sync(d);d.showModal();}return;}
  if(event.target.closest('[data-session-print-close]'))dialog()?.close();
  const d=dialog();if(d&&event.target===d){const r=d.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)d.close();}
 });
 document.addEventListener('change',event=>{if(event.target.matches('[name=print_scope]'))sync(dialog());if(event.target.matches('[data-print-session]'))dialog().querySelector('[data-print-picker-error]').hidden=true;});
 document.addEventListener('submit',event=>{
  if(!event.target.matches('[data-session-print-form]'))return;
  const d=dialog(),chosen=d.querySelector('[name=print_scope]:checked')?.value==='selected';
  if(chosen&&!d.querySelector('[data-print-session]:checked:not(:disabled)')){event.preventDefault();d.querySelector('[data-print-picker-error]').hidden=false;return;}
  // The browser opens one standalone print preview; the LMS remains at the selected month.
  setTimeout(()=>d.close(),0);
 });
})();
