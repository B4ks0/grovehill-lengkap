/* Shared ownership controls for both the panel and native Django Admin. */
(() => {
  function setup() {
    const program = document.querySelector('[name=session_program]');
    if (!program) return;
    const group = document.querySelector('[name=class_group_id]');
    const student = document.querySelector('[name=student]');
    function sync() {
      const classroom = program.value === 'classroom', privat = program.value === 'privat';
      for (const [field, show] of [[group, classroom], [student, privat]]) {
        const row = field?.closest('.mb-3, .form-row');
        if (!field || !row) continue;
        row.hidden = !show;
        row.style.display = show ? '' : 'none';
        field.required = show;
        field.disabled = !show;
      }
    }
    program.addEventListener('change', sync); sync();
  }
  if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', setup);
  else setup();
})();
