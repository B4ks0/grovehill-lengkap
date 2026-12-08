<x-layouts.app :title="__('reg_done_title')">
    <section style="min-height:calc(100svh - 67px);background:var(--gh-blue-bg);">
        <div style="max-width:34rem;margin:0 auto;padding:3rem 1rem;">
            <div class="gh-card" style="padding:2rem 1.5rem;text-align:center;">
                <div style="width:4rem;height:4rem;margin:0 auto 1.25rem;border-radius:9999px;background:var(--gh-mint);display:flex;align-items:center;justify-content:center;">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" style="width:2.1rem;height:2.1rem;color:var(--gh-green-dark);" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
                    </svg>
                </div>

                <p class="gh-kicker" style="color:var(--gh-green-dark);">Grovehill and Co</p>
                <h1 style="margin-top:.5rem;font-size:1.6rem;line-height:1.2;">{{ __('reg_done_heading') }}</h1>
                @if ($name)
                    <p style="margin-top:.4rem;font-weight:800;color:var(--gh-ink);">{{ $name }}</p>
                @endif
                <p style="margin-top:.75rem;font-size:.9rem;line-height:1.5rem;color:var(--gh-body);">{{ __('reg_done_message') }}</p>

                <a href="{{ $waUrl }}" target="_blank" rel="noopener"
                   style="margin-top:1.5rem;display:flex;align-items:center;justify-content:center;gap:.55rem;width:100%;padding:.95rem 1.25rem;border-radius:12px;background:#25D366;color:#fff;font-weight:900;font-size:.95rem;text-decoration:none;box-shadow:0 6px 16px rgba(37,211,102,.35);">
                    <svg viewBox="0 0 24 24" fill="currentColor" style="width:1.3rem;height:1.3rem;" aria-hidden="true">
                        <path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2 22l5.25-1.38c1.45.79 3.08 1.21 4.79 1.21h.01c5.46 0 9.91-4.45 9.91-9.91 0-2.65-1.03-5.14-2.9-7.01A9.82 9.82 0 0 0 12.04 2Zm0 18.15h-.01a8.2 8.2 0 0 1-4.18-1.15l-.3-.18-3.11.82.83-3.04-.2-.31a8.23 8.23 0 0 1-1.26-4.38c0-4.54 3.7-8.24 8.24-8.24 2.2 0 4.27.86 5.83 2.42a8.2 8.2 0 0 1 2.41 5.83c0 4.54-3.7 8.23-8.24 8.23Zm4.52-6.16c-.25-.12-1.47-.72-1.69-.81-.23-.08-.39-.12-.56.13-.16.25-.64.81-.78.97-.14.17-.29.19-.54.06-.25-.12-1.05-.39-1.99-1.23-.74-.66-1.23-1.47-1.38-1.72-.14-.25-.02-.38.11-.5.11-.11.25-.29.37-.43.12-.14.16-.25.25-.42.08-.17.04-.31-.02-.43-.06-.12-.56-1.34-.76-1.84-.2-.48-.4-.41-.56-.42-.14-.01-.31-.01-.48-.01-.17 0-.43.06-.66.31-.23.25-.87.85-.87 2.07 0 1.22.89 2.4 1.01 2.57.12.17 1.75 2.67 4.23 3.74.59.26 1.05.41 1.41.52.59.19 1.13.16 1.56.1.48-.07 1.47-.6 1.68-1.18.21-.58.21-1.07.14-1.18-.06-.11-.22-.17-.47-.29Z" />
                    </svg>
                    {{ __('reg_wa_button') }}
                </a>
                <p style="margin-top:.6rem;font-size:.75rem;line-height:1.1rem;color:var(--gh-muted);">{{ __('reg_wa_hint') }}</p>

                <a href="{{ route('home') }}" style="margin-top:1.25rem;display:inline-block;font-size:.78rem;font-weight:900;color:var(--gh-blue-dark);text-decoration:none;">&larr; {{ __('reg_back_home') }}</a>
            </div>
        </div>
    </section>
</x-layouts.app>
