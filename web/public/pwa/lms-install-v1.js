(() => {
    'use strict';
    if (window.ghLmsInstall) return;
    let pending = null, accepted = false, busy = false, noticeTimer = 0;
    const DISMISSED = 'gh_lms_install_dismissed_v1';
    const SEEN = 'gh_lms_install_seen_v1';
    const WEEK = 7 * 24 * 60 * 60 * 1000;
    const modes = ['standalone', 'fullscreen', 'minimal-ui'].map(mode => matchMedia('(display-mode: ' + mode + ')'));
    const installed = () => accepted || navigator.standalone === true || modes.some(mode => mode.matches);
    const root = () => document.getElementById('gh-install-root');
    const notice = () => document.getElementById('gh-install-notice');
    const help = () => document.getElementById('gh-install-help');
    function read(storage, key) { try { return window[storage].getItem(key); } catch (_) { return null; } }
    function write(storage, key, value) { try { window[storage].setItem(key, value); } catch (_) {} }
    function hideNotice() { if (notice()) notice().hidden = true; clearTimeout(noticeTimer); }
    function closeHelp() { if (help() && help().open) help().close(); }
    function sync() {
        const hidden = installed();
        document.querySelectorAll('[data-gh-install-menu]').forEach(button => { button.hidden = hidden; });
        document.querySelectorAll('[data-gh-install-native]').forEach(button => { button.hidden = !pending || hidden; });
        document.querySelectorAll('[data-gh-install-trigger]').forEach(button => { button.disabled = busy; });
        if (hidden) { hideNotice(); closeHelp(); }
    }
    function dismiss() {
        write('localStorage', DISMISSED, String(Date.now()));
        hideNotice();
    }
    function showHelp() {
        hideNotice();
        const dialog = help();
        if (!dialog || installed()) return;
        const instructions = document.getElementById('gh-install-help-steps');
        if (instructions) {
            instructions.textContent = /Android/i.test(navigator.userAgent)
                ? 'Buka menu browser, lalu pilih Instal aplikasi atau Tambahkan ke layar utama. Jika LMS dibuka dari WhatsApp atau Instagram, buka halaman ini di Chrome terlebih dahulu.'
                : 'Buka menu browser, lalu pilih Instal Grovehill LMS atau Pasang halaman sebagai aplikasi. Pada iPhone/iPad, gunakan Bagikan lalu Tambahkan ke Layar Utama.';
        }
        sync();
        if (!dialog.open) dialog.showModal();
    }
    async function install() {
        if (busy || installed()) return;
        if (typeof window.ghCloseMore === 'function') window.ghCloseMore();
        if (!pending) { showHelp(); return; }
        // prompt() stays inside the originating click's user activation.
        const event = pending;
        pending = null;
        busy = true;
        hideNotice();
        closeHelp();
        sync();
        try {
            const response = await event.prompt();
            const choice = event.userChoice ? await event.userChoice : response;
            if (choice && choice.outcome === 'accepted') {
                accepted = true;
                try { localStorage.removeItem(DISMISSED); } catch (_) {}
            } else {
                dismiss();
            }
        } catch (_) {
            showHelp();
        } finally {
            busy = false;
            sync();
        }
    }
    function offer(attempt = 0) {
        clearTimeout(noticeTimer);
        const host = root();
        if (!pending || installed() || !host || host.dataset.auto !== '1' || document.hidden || !/Android/i.test(navigator.userAgent)) return;
        if (read('sessionStorage', SEEN) === '1' || Date.now() - Number(read('localStorage', DISMISSED) || 0) < WEEK) return;
        const blocked = document.querySelector('#gh-instant-loader.show, #ldr.show, dialog[open], #gh-more-backdrop:not(.hidden), #gh-cookie-notice:not(.hidden)');
        if (blocked) {
            if (attempt < 20) noticeTimer = setTimeout(() => offer(attempt + 1), 300);
            return;
        }
        if (notice()) {
            notice().hidden = false;
            write('sessionStorage', SEEN, '1');
        }
    }
    window.addEventListener('beforeinstallprompt', event => {
        event.preventDefault();
        pending = event;
        sync();
        noticeTimer = setTimeout(() => offer(), 1600);
    });
    window.addEventListener('appinstalled', () => { accepted = true; pending = null; sync(); });
    document.addEventListener('click', event => {
        const target = event.target instanceof Element ? event.target : event.target.parentElement;
        if (target && target.closest('#gh-cookie-acknowledge')) {
            noticeTimer = setTimeout(() => offer(), 700);
            return;
        }
        const button = target && target.closest('[data-gh-install-open], [data-gh-install-trigger], [data-gh-install-dismiss], [data-gh-install-close]');
        if (!button) return;
        event.preventDefault();
        if (button.hasAttribute('data-gh-install-dismiss')) dismiss();
        else if (button.hasAttribute('data-gh-install-close')) closeHelp();
        else install();
    });
    document.addEventListener('click', event => {
        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (link && link.origin === location.origin && link.pathname !== location.pathname && !event.defaultPrevented) hideNotice();
    });
    document.addEventListener('visibilitychange', () => { if (!document.hidden) offer(); });
    window.addEventListener('popstate', hideNotice);
    modes.forEach(mode => mode.addEventListener('change', sync));
    window.addEventListener('pageshow', sync);
    function boot() { sync(); if (pending) noticeTimer = setTimeout(() => offer(), 1600); }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', boot, { once: true });
    else boot();
    window.ghLmsInstall = Object.freeze({ open: install });
})();
