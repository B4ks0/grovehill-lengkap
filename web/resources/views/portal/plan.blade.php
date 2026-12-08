<x-layouts.app title="Perencanaan - Grovehill LMS">
    {{-- Fade overlay + squircle --}}
    <style>
        @keyframes _pl-spin  { to { transform:rotate(360deg); } }
        @keyframes _pl-color { 0%,33%{background:#54b948} 34%,66%{background:#29a9df} 67%,100%{background:#f5b61e} }
        #plan-fade { position:fixed;inset:0;z-index:9999;background:#fff;
            display:flex;align-items:center;justify-content:center;
            opacity:1;pointer-events:none;transition:opacity .35s ease; }
        #plan-fade .plsq { width:52px;height:52px;border-radius:16px;background:#54b948;
            animation:_pl-spin .9s linear infinite,_pl-color 1.5s steps(1,end) infinite; }
    </style>
    <div id="plan-fade"><div class="plsq"></div></div>

    @push('scripts')
    <style>
        .plan-content { opacity:1; }
    </style>
    <script>
    (() => {
        const fade = document.getElementById('plan-fade');

        // Halaman baru muncul: fade out overlay (putih → konten)
        window.addEventListener('DOMContentLoaded', () => {
            requestAnimationFrame(() => requestAnimationFrame(() => {
                fade.style.opacity = '0';
            }));
        });

        // Klik ke detail plan: fade in overlay (konten → putih), lalu navigasi
        document.addEventListener('DOMContentLoaded', () => {
            document.querySelectorAll('a[href*="/plans/"][href*="/view"]').forEach(a => {
                a.addEventListener('click', e => {
                    e.preventDefault();
                    const url = a.href;
                    fade.style.opacity = '1';
                    fade.style.pointerEvents = 'auto';
                    setTimeout(() => { window.location.href = url; }, 300);
                });
            });
        });
    })();
    </script>
    @endpush
    @php
        $studentText = fn ($value) => str_ireplace(['database backend', 'backend'], ['sistem Grovehill', 'sistem Grovehill'], (string) $value);
    @endphp

    <section class="plan-content mx-auto max-w-2xl px-3 py-5 sm:px-6 sm:py-8 lg:px-8">


        <div class="space-y-3">
            @forelse ($plans as $plan)
                <a href="{{ route('portal.plan.view', $plan) }}"
                   class="gh-card flex items-center justify-between gap-3 p-4 transition hover:border-[var(--gh-green)]">
                    <div class="min-w-0">
                        <p class="text-xs font-black uppercase text-[color:var(--gh-muted)]">{{ $plan->status === 'active' ? 'Aktif' : ucfirst($plan->status) }}</p>
                        <p class="mt-1 font-black text-[color:var(--gh-ink)]">Level {{ $plan->current_level }} → {{ $plan->target_level }}</p>
                        <p class="mt-1 text-xs text-[color:var(--gh-muted)] line-clamp-1">{{ $studentText($plan->primary_goal) }}</p>
                    </div>
                    <span class="gh-pill shrink-0 bg-[var(--gh-mint)] px-3 py-2 text-xs font-black text-[color:var(--gh-green-dark)]">Buka →</span>
                </a>
            @empty
                <div class="gh-card p-8 text-center">
                    <p class="text-2xl">🗺️</p>
                    <p class="mt-2 font-black text-[color:var(--gh-ink)]">Belum ada rencana belajar</p>
                    <p class="mt-1 text-sm text-[color:var(--gh-muted)]">Rencana akan tampil setelah instruktur menerbitkan rencana belajar.</p>
                </div>
            @endforelse
        </div>
    </section>
</x-layouts.app>
