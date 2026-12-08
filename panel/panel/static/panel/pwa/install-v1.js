/* Installation is a browser-controlled action and starts only after an explicit tap. */
(() => {
  const dialog = document.getElementById('panel-install-dialog');
  if (!dialog) return;
  const triggers = [...document.querySelectorAll('[data-panel-install]')];
  const confirm = dialog.querySelector('[data-panel-install-confirm]');
  const dismiss = dialog.querySelector('[data-panel-install-dismiss]');
  const guide = document.getElementById('panel-install-guide');
  const status = document.getElementById('panel-install-status');
  const mode = matchMedia('(display-mode: standalone)');
  const DISMISS_KEY = 'grovehill-panel-install-dismissed-until';
  let deferredPrompt = null, previousFocus = null, justInstalled = false;
  const standalone = () => mode.matches || navigator.standalone === true || justInstalled;
  function suppressed() { try { return Number(localStorage.getItem(DISMISS_KEY) || 0) > Date.now(); } catch (_) { return false; } }
  function rememberDismissal() { try { localStorage.setItem(DISMISS_KEY, String(Date.now() + 7 * 86400000)); } catch (_) {} }
  function update() {
    triggers.forEach(button => { button.hidden = standalone(); });
    confirm.hidden = !deferredPrompt || standalone();
    if (deferredPrompt) { guide.hidden = true; dismiss.textContent = 'Nanti saja'; }
  }
  function close() {
    if (dialog.open) dialog.close();
    if (previousFocus && previousFocus.isConnected) previousFocus.focus();
  }
  function manualGuide() {
    const ios = /iPad|iPhone|iPod/.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    if (!window.isSecureContext) {
      guide.textContent = 'Buka panel lewat http://127.0.0.1:8001 di perangkat ini, atau alamat HTTPS. Setelah itu pilih pemasangan aplikasi dari menu browser.';
    } else if (ios) {
      guide.textContent = 'Di Safari, buka menu Bagikan, lalu pilih Tambahkan ke Layar Utama.';
    } else {
      guide.textContent = 'Buka menu browser, lalu pilih Instal aplikasi atau Tambahkan ke layar utama. Jika pilihannya belum tersedia, coba muat ulang panel di Chrome.';
    }
    guide.hidden = false;
    dismiss.textContent = 'Mengerti';
  }
  function open(automatic = false) {
    if (standalone() || dialog.open || (automatic && suppressed())) return;
    previousFocus = document.activeElement;
    status.textContent = '';
    update();
    if (!deferredPrompt) manualGuide();
    dialog.showModal();
  }
  triggers.forEach(button => button.addEventListener('click', () => open()));
  dismiss.addEventListener('click', () => { rememberDismissal(); close(); });
  dialog.addEventListener('cancel', event => { event.preventDefault(); rememberDismissal(); close(); });
  dialog.addEventListener('click', event => {
    if (event.target !== dialog) return;
    const rect = dialog.getBoundingClientRect();
    if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) { rememberDismissal(); close(); }
  });
  window.addEventListener('beforeinstallprompt', event => {
    event.preventDefault(); deferredPrompt = event; update(); open(true);
  });
  window.addEventListener('appinstalled', () => {
    justInstalled = true; deferredPrompt = null; update(); close();
    try { localStorage.removeItem(DISMISS_KEY); } catch (_) {}
  });
  mode.addEventListener('change', () => { update(); if (standalone()) close(); });
  confirm.addEventListener('click', async () => {
    const prompt = deferredPrompt;
    if (!prompt) return;
    confirm.disabled = true;
    try {
      await prompt.prompt();
      const choice = await prompt.userChoice;
      deferredPrompt = null;
      if (choice.outcome === 'accepted') { rememberDismissal(); close(); }
      else { rememberDismissal(); close(); }
    } catch (_) {
      deferredPrompt = null;
      status.textContent = 'Pemasangan belum berhasil. Coba melalui menu browser.';
      manualGuide();
    } finally { confirm.disabled = false; update(); }
  });
  update();
  if ('serviceWorker' in navigator && window.isSecureContext) {
    navigator.serviceWorker.register('/panel-sw.js', {scope: '/', updateViaCache: 'none'}).catch(() => {
      // The normal panel remains usable; the install entry still provides manual guidance.
    });
  }
})();
