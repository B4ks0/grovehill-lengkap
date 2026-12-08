/* Keep scroll limits inside the visible browser/PWA area, including the keyboard. */
(() => {
  const root = document.documentElement;
  const viewport = window.visualViewport;
  function update() {
    // Pinch zoom should pan the page instead of rebuilding its layout.
    const normalScale = !viewport || Math.abs(viewport.scale - 1) < 0.01;
    const height = normalScale && viewport ? Math.min(window.innerHeight, viewport.height) : window.innerHeight;
    const obscured = normalScale && viewport ? Math.max(0, window.innerHeight - viewport.height - viewport.offsetTop) : 0;
    root.style.setProperty('--panel-viewport-height', Math.max(1, height) + 'px');
    root.style.setProperty('--panel-obscured-bottom', obscured + 'px');
  }
  update();
  window.addEventListener('resize', update, {passive: true});
  window.addEventListener('pageshow', update, {passive: true});
  viewport?.addEventListener('resize', update, {passive: true});
  viewport?.addEventListener('scroll', update, {passive: true});
})();
