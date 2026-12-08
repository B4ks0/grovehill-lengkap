@php
    $parentSections = [
        ['ringkasan', 'Home', 'm3 10 9-7 9 7M5 9v12h5v-7h4v7h5V9'],
        ['parent.bloom', 'Skill', 'M4 20V10m8 10V4m8 16v-7'],
        ['parent.plan', 'Rencana', 'M8 2v4m8-4v4M3 10h18M5 4h14a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2m2 10h3m4 0h3m-10 4h3'],
        ['parent.billing', 'Bayar', 'M3 6h18v12H3V6m0 3h18M7 14h3m7 0h1'],
        ['parent.reports', 'Laporan', 'M9 3H5a2 2 0 0 0-2 2v16h18V5a2 2 0 0 0-2-2h-4M9 2h6v4H9V2m-2 9h10M7 15h10m-10 4h6'],
    ];
@endphp
<nav class="gh-bottom-nav fixed inset-x-0 bottom-0 z-30" aria-label="Menu orang tua / wali" id="gh-parent-nav">
    <div class="grid" style="grid-template-columns:repeat(5,minmax(0,1fr))">
        @foreach($parentSections as [$anchor, $label, $path])
            <a href="{{ str_starts_with($anchor, 'parent.') ? route($anchor) : (request()->routeIs('parent.dashboard') ? '#'.$anchor : route('parent.dashboard').'#'.$anchor) }}" class="gh-nav-item {{ (request()->routeIs($anchor.'*') || ($loop->first && request()->routeIs('parent.dashboard'))) ? 'text-[var(--gh-green-dark)]' : 'text-[var(--gh-muted)]' }}" @if(request()->routeIs($anchor.'*') || ($loop->first && request()->routeIs('parent.dashboard'))) aria-current="location" @endif>
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke-width="1.8" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                <span>{{ $label }}</span><span class="gh-nav-dot" @unless(request()->routeIs($anchor.'*') || ($loop->first && request()->routeIs('parent.dashboard'))) hidden @endunless></span>
            </a>
        @endforeach
    </div>
</nav>
<script>
(() => {
    if (!document.querySelector('.gh-parent-dashboard')) return;
    const links = Array.from(document.querySelectorAll('#gh-parent-nav a'));
    function activate(id) {
        links.forEach(link => {
            const active = link.hash === '#' + id;
            link.classList.toggle('text-[var(--gh-green-dark)]', active);
            link.classList.toggle('text-[var(--gh-muted)]', !active);
            if (active) link.setAttribute('aria-current', 'location');
            else link.removeAttribute('aria-current');
            link.querySelector('.gh-nav-dot').hidden = !active;
        });
    }
    function update() {
        const selected = links.find(link => link.hash === window.location.hash) || links[0];
        if (selected) activate(selected.hash.slice(1));
    }
    window.addEventListener('hashchange', update);
    window.addEventListener('pageshow', update);
    update();
})();
</script>
