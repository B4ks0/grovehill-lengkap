(() => {
  const form = document.querySelector('[data-panel-login]');
  if (!form) return;
  const button = form.querySelector('button[type="submit"]');
  const error = document.getElementById('login-connection-error');
  let busy = false;
  const reset = () => { busy = false; button.disabled = false; button.textContent = 'Login'; };
  window.addEventListener('pageshow', reset);
  form.addEventListener('submit', async event => {
    event.preventDefault();
    if (busy) return;
    busy = true; button.disabled = true; button.textContent = 'Memproses…'; error.hidden = true;
    const controller = new AbortController();
    const timeout = setTimeout(() => controller.abort(), 12000);
    try {
      const response = await fetch(form.dataset.tokenUrl, {
        credentials: 'same-origin', cache: 'no-store', signal: controller.signal,
        headers: {'Accept': 'application/json'}
      });
      if (!response.ok) throw new Error('Token unavailable');
      const data = await response.json();
      if (typeof data.token !== 'string' || !/^[a-zA-Z0-9]{64}$/.test(data.token)) throw new Error('Invalid token');
      form.querySelector('[name="csrfmiddlewaretoken"]').value = data.token;
      // Native submission avoids a second submit event. The busy flag remains set until navigation.
      HTMLFormElement.prototype.submit.call(form);
    } catch (_) {
      error.hidden = false; reset();
    } finally { clearTimeout(timeout); }
  });
})();
