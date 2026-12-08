@php
 $bt = fn($text) => \App\Support\BloomLanguage::text($text,$bloomLanguage ?? 'en');
@endphp
<x-layouts.app title="Bloom Skills Map - Grovehill LMS" :parent-dashboard="request()->routeIs('parent.bloom*')" :page-title="request()->routeIs('parent.bloom*') ? 'Skill' : null">
    @php
        $total = $skills->count();
        $assessedCount = $assessed->count();
        $achievedCount = $assessed->filter(fn ($skill) => $skill['score'] >= 75)->count();
        $mean = $assessedCount ? round($assessed->avg('score') / 20, 1) : null;
    @endphp
    <style>
        .bloom-wrap{max-width:920px;margin:auto;padding:22px 14px 110px;color:var(--gh-ink)}
        .bloom-hero{border-radius:27px;padding:clamp(22px,4vw,36px);background:var(--gh-blue-bg)}
        .bloom-hero h1{font:600 clamp(29px,4vw,43px)/1.12 Fredoka,sans-serif;margin:7px 0 9px}
        .bloom-hero p{color:var(--gh-body);font-size:13px;line-height:1.6;max-width:680px}
        .bloom-cefr{display:flex;gap:8px;overflow-x:auto;padding:15px 1px 8px}.bloom-cefr a{flex:none;border:1px solid var(--gh-line);border-radius:13px;background:#fff;padding:9px 12px;font-weight:900;font-size:12px;color:var(--gh-body);text-decoration:none}.bloom-cefr a[aria-current=page]{background:var(--gh-green);border-color:var(--gh-green);color:#fff}.bloom-cefr small{display:block;font-size:10px;font-weight:700;opacity:.8}
        .bloom-summary{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:9px;margin:12px 0 18px}.bloom-summary article{border:1px solid var(--gh-line);border-radius:18px;background:#fff;padding:15px}.bloom-summary strong{display:block;font:600 clamp(25px,4vw,37px) Fredoka,sans-serif;color:var(--gh-green-dark)}.bloom-summary span{font-size:11px;color:var(--gh-body)}.bloom-summary strong .bloom-star{font-size:1em;line-height:1;color:#f5b61e;vertical-align:-.04em}
        .bloom-filters{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:9px;margin:19px 0 13px}.bloom-filters label{display:grid;gap:5px;font-size:11px;font-weight:900;color:var(--gh-body)}.bloom-filters label:first-of-type{grid-column:span 2}.bloom-filters input,.bloom-filters select{width:100%;min-width:0;min-height:42px;border:1px solid var(--gh-line);border-radius:12px;background:#fff;color:var(--gh-ink);padding:8px 10px;font:700 12px Nunito,sans-serif}.bloom-filters button{grid-column:1/-1;justify-self:end;align-self:end;width:auto;min-width:88px;min-height:36px;border:0;border-radius:999px;background:var(--gh-green);color:#fff;padding:7px 13px;font:900 12px Nunito,sans-serif;cursor:pointer}
        .bloom-list{border:1px solid var(--gh-line);border-radius:20px;background:#fff;overflow:hidden}.bloom-list a{display:flex;gap:16px;align-items:center;justify-content:space-between;padding:15px 18px;border-bottom:1px solid var(--gh-line);text-decoration:none;color:var(--gh-ink);font:600 16px/1.35 Fredoka,sans-serif}.bloom-list a:last-child{border-bottom:0}.bloom-list a:hover,.bloom-list a:focus-visible{background:var(--gh-mint);color:var(--gh-green-dark)}.bloom-list .arrow{flex:none;color:var(--gh-green-dark);font:900 20px Nunito,sans-serif}
        .bloom-list .title{display:block}.bloom-topics{display:flex;flex-wrap:wrap;gap:5px;margin-top:7px}.bloom-topics small{display:inline-block;border-radius:99px;background:var(--gh-blue-bg);color:var(--gh-blue-dark);padding:4px 8px;font:800 10px Nunito,sans-serif}
        .bloom-pages{display:flex;flex-wrap:wrap;align-items:center;justify-content:center;gap:6px;margin:18px 0}.bloom-pages a,.bloom-pages span{min-width:37px;min-height:37px;display:grid;place-items:center;border:1px solid var(--gh-line);border-radius:11px;background:#fff;text-decoration:none;color:var(--gh-green-dark);font-size:12px;font-weight:900;padding:6px 10px}.bloom-pages span[aria-current=page]{background:var(--gh-green);color:#fff;border-color:var(--gh-green)}
        .bloom-note{border-radius:15px;background:var(--gh-mint);padding:14px 16px;font-size:12px;line-height:1.6;color:var(--gh-green-dark);margin-top:18px}
        @media(max-width:700px){.bloom-filters{grid-template-columns:1fr 1fr}.bloom-filters label:first-of-type{grid-column:1/-1}.bloom-summary article{padding:11px}.bloom-summary strong{font-size:24px}.bloom-summary span{font-size:10px}.bloom-list a{font-size:15px;padding:14px}}
    </style>
    <main class="bloom-wrap">
        <nav class="bloom-cefr" aria-label="{{ $bt('CEFR level') }}">@foreach(\App\Support\BloomCurriculum::CEFR as $level)<a href="{{ route($bloomRoute ?? 'portal.bloom',['cefr'=>$level] + (request()->routeIs('parent.bloom*') ? ['lang'=>$bloomLanguage] : [])) }}" @if($cefr===$level) aria-current="page" @endif>{{ $level }}<small>{{ $counts->get($level,0) }} {{ $bt('skills') }}</small></a>@endforeach</nav>
        <section class="bloom-summary" aria-label="{{ $cefr }} {{ $bt('summary') }}">
            <article><strong>{{ $assessedCount }}/{{ $total }}</strong><span>{{ $bt('rated at') }} {{ $cefr }}</span></article>
            <article><strong>{{ $achievedCount }}</strong><span>{{ $bt('achieved or mastered') }}</span></article>
            <article><strong>@if($mean === null)—@else{{ number_format($mean, 1, '.', '') }} <span class="bloom-star" aria-hidden="true">★</span>@endif</strong><span>{{ $bt('average stars') }}</span></article>
        </section>
        <h2 class="text-xl font-black" style="font-family:Fredoka">{{ $cefr }} {{ $bt('skills') }}</h2>
        <form data-preserve-filter-scroll class="bloom-filters" method="GET" action="{{ route($bloomRoute ?? 'portal.bloom') }}">
            @if(request()->routeIs('parent.bloom*'))<input type="hidden" name="lang" value="{{ $bloomLanguage }}">@endif
            <input type="hidden" name="cefr" value="{{ $cefr }}">
            <label>{{ $bt('Search') }}<input name="q" type="search" value="{{ $filters['q'] }}" maxlength="80" placeholder="{{ $bt('Search skills…') }}"></label>
            <label>{{ $bt('Bloom process') }}<select name="bloom"><option value="">{{ $bt('All processes') }}</option>@foreach(\App\Support\BloomCatalog::LEVELS as $key=>$meta)<option value="{{ $key }}" @selected($filters['bloom']===$key)>{{ $bt($meta['label']==='Apply' ? 'Applying' : $meta['label']) }}</option>@endforeach</select></label>
            <label>{{ $bt('Language area') }}<select name="area"><option value="">{{ $bt('All areas') }}</option>@foreach(\App\Support\BloomCatalog::AREAS as $key=>$label)<option value="{{ $key }}" @selected($filters['area']===$key)>{{ $bt($label) }}</option>@endforeach</select></label>
            <label>{{ $bt('Topic') }}<select name="topic"><option value="">{{ $bt('All topics') }}</option>@foreach($availableTopics as $topic)<option value="{{ $topic }}" @selected($filters['topic']===$topic)>{{ $topic }}</option>@endforeach</select></label>
            <label>{{ $bt('Status') }}<select name="status"><option value="">{{ $bt('All statuses') }}</option><option value="none" @selected($filters['status']==='none')>{{ $bt('Not rated yet') }}</option><option value="progress" @selected($filters['status']==='progress')>{{ $bt('In progress') }}</option><option value="achieved" @selected($filters['status']==='achieved')>{{ $bt('Achieved') }}</option></select></label>
            <button type="submit">{{ $bt('Apply') }}</button>
        </form>
        <p class="text-xs font-bold text-[color:var(--gh-muted)] mb-2">{{ $paginated->total() }} {{ $bt('skills') }} {{ $bt('found · page') }} {{ $paginated->currentPage() }} {{ $bt('of') }} {{ $paginated->lastPage() }}</p>
        <div class="bloom-list" aria-label="{{ $bt('Skills list') }}">
            @forelse($paginated as $skill)
                <a href="{{ route(($bloomRoute ?? 'portal.bloom').'.detail',['key'=>$skill['key']] + request()->query() + (request()->routeIs('parent.bloom*') ? ['lang'=>$bloomLanguage] : [])) }}"><span><span class="title">{{ $skill['title'] }}</span>@if(!empty($skill['topics']))<span class="bloom-topics">@foreach($skill['topics'] as $topic)<small>{{ $topic }}</small>@endforeach</span>@endif</span><span class="arrow" aria-hidden="true">›</span></a>
            @empty
                <p class="p-5 text-center text-sm text-[color:var(--gh-muted)]">{{ $bt('No skills match these filters.') }}</p>
            @endforelse
        </div>
        @if($paginated->hasPages())
            <nav class="bloom-pages" aria-label="{{ $bt('Pages') }}">
                @if($paginated->onFirstPage())<span aria-disabled="true">‹</span>@else<a href="{{ $paginated->previousPageUrl() }}" aria-label="{{ $bt('Previous page') }}">‹</a>@endif
                @for($number=max(1,$paginated->currentPage()-2);$number<=min($paginated->lastPage(),$paginated->currentPage()+2);$number++)
                    @if($number===$paginated->currentPage())<span aria-current="page">{{ $number }}</span>@else<a href="{{ $paginated->url($number) }}">{{ $number }}</a>@endif
                @endfor
                @if($paginated->hasMorePages())<a href="{{ $paginated->nextPageUrl() }}" aria-label="{{ $bt('Next page') }}">›</a>@else<span aria-disabled="true">›</span>@endif
            </nav>
        @endif
        <p class="bloom-note">{{ $bt('"Not rated yet" means your instructor has not rated this skill yet — it is not 0 stars. Each skill is a Grovehill rubric based on Bloom\'s thinking processes and English tasks at your CEFR level.') }}</p>
    </main>

<script>
(() => {
    const form = document.querySelector('form[data-preserve-filter-scroll]');
    if (!form) return;
    const storageKey = 'gh_bloom_filter_scroll:' + location.pathname;
    const canonical = url => { const value = new URL(url, location.href); value.searchParams.sort(); return value.pathname + value.search; };
    form.addEventListener('submit', () => {
        try {
            const destination = new URL(form.action || location.href, location.href);
            destination.search = new URLSearchParams(new FormData(form)).toString();
            const main = document.querySelector('main');
            sessionStorage.setItem(storageKey, JSON.stringify({
                destination: canonical(destination), time: Date.now(),
                x: window.scrollX, y: window.scrollY, mainY: main ? main.scrollTop : 0
            }));
        } catch (_) {}
    });
    let saved;
    try { saved = JSON.parse(sessionStorage.getItem(storageKey)); sessionStorage.removeItem(storageKey); } catch (_) { return; }
    if (!saved || saved.destination !== canonical(location.href) || Date.now() - saved.time > 60000) return;
    const restore = () => {
        window.scrollTo({left: saved.x, top: saved.y, behavior: 'instant'});
        const main = document.querySelector('main');
        if (main) main.scrollTo({top: saved.mainY, behavior: 'instant'});
    };
    requestAnimationFrame(restore);
    window.addEventListener('pageshow', restore, {once: true});
    if (document.fonts) document.fonts.ready.then(restore);
})();
</script>
</x-layouts.app>
