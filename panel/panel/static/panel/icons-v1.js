/* Shared CSS icons for controls created by existing panel editors. */
(() => {
  const allowed = new Set(["grid", "users", "user", "user-plus", "calendar", "book", "folder", "layers", "file", "check", "chart", "credit", "lock", "globe", "image", "play", "menu", "logout", "brand", "edit", "warning", "plus", "close", "save", "phone", "pin", "key", "home", "laptop", "link", "message", "lightbulb", "flag", "box", "eye", "stop", "live", "settings", "refresh", "inbox", "delete", "bolt", "clock", "headphones", "camera", "help", "compass", "quote", "chevron", "square", "star", "star-filled", "artikel", "video", "audio", "pdf", "success", "error", "danger", "warning", "info"]);
  function create(name) {
    const icon = document.createElement('span');
    icon.className = 'panel-icon icon-' + (allowed.has(name) ? name : 'file');
    icon.setAttribute('aria-hidden', 'true');
    return icon;
  }
  function label(element, name, text) {
    element.replaceChildren(create(name), document.createTextNode(text ? ' ' + text : ''));
  }
  function rating(value) {
    const count = Math.max(0, Math.min(5, Math.round(Number(value) || 0)));
    const row = document.createElement('span'); row.className = 'panel-rating';
    row.setAttribute('role', 'img'); row.setAttribute('aria-label', count + ' of 5 stars');
    for (let n=1; n<=5; n++) { const icon = create(n<=count ? 'star-filled' : 'star'); if(n>count)icon.classList.add('is-empty');row.append(icon); }
    return row;
  }
  window.PanelIcons = Object.freeze({create, label, rating, html: name => create(name).outerHTML});
})();
