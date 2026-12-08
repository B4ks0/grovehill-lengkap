<style>
    #gh-cookie-notice {
        bottom: max(1rem, env(safe-area-inset-bottom, 0px));
    }
    body.student-shell #gh-cookie-notice {
        bottom: calc(84px + env(safe-area-inset-bottom, 0px));
    }
</style>

<aside id="gh-cookie-notice"
       class="fixed inset-x-4 z-[60] hidden mx-auto max-w-3xl rounded-[22px] border border-[var(--gh-line)] bg-white p-4 shadow-2xl sm:p-5"
       role="status"
       aria-label="{{ __('cookie_notice_label') }}">
    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <p class="text-sm leading-6 text-[color:var(--gh-body)]">
            {{ __('cookie_notice_text') }}
            <a class="font-black text-[color:var(--gh-green-dark)] underline underline-offset-2"
               href="{{ gh_url('/kebijakan-privasi') }}">{{ __('cookie_learn_more') }}</a>
        </p>
        <button id="gh-cookie-acknowledge" type="button"
                class="gh-btn-green shrink-0 px-5 py-3 text-sm">
            {{ __('cookie_acknowledge') }}
        </button>
    </div>
</aside>

<script>
(() => {
    const notice = document.getElementById('gh-cookie-notice');
    const button = document.getElementById('gh-cookie-acknowledge');
    if (!notice || !button) return;

    const storageKey = 'gh_cookie_notice_v1';
    try {
        if (localStorage.getItem(storageKey) !== 'acknowledged') {
            notice.classList.remove('hidden');
        }
    } catch (error) {
        notice.classList.remove('hidden');
    }

    button.addEventListener('click', () => {
        try {
            localStorage.setItem(storageKey, 'acknowledged');
        } catch (error) {}
        notice.remove();
    });
})();
</script>
