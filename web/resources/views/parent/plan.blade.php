<x-layouts.app :parent-dashboard="true" title="Rencana Belajar - Grovehill LMS">
    <style>
        .monthly-plan{max-width:640px;margin:auto;padding:20px 16px calc(160px + env(safe-area-inset-bottom,0px))}
        .plan-months{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:6px;margin-bottom:20px}
        .plan-months button{padding:10px 4px;border:1px solid var(--gh-line,#e5e7eb);border-radius:12px;font-size:12px;font-weight:700;background:white;color:var(--gh-muted)}
        .plan-months button[aria-selected=true]{background:var(--gh-green-dark);color:white;border-color:var(--gh-green-dark)}
        .plan-months span{display:block;font-size:10px;font-weight:400;margin-top:2px}
        .plan-heading{display:flex;justify-content:space-between;align-items:center;gap:12px;margin:0 0 16px;font-size:15px;font-weight:800}
        .plan-heading span{font-size:12px;color:var(--gh-muted);font-weight:400}
        .plan-lesson{margin-bottom:10px;overflow:hidden}
        .plan-lesson summary{cursor:pointer;padding:16px;display:flex;gap:12px;align-items:center;list-style:none}
        .plan-lesson summary::-webkit-details-marker{display:none}
        .plan-number{width:28px;height:28px;flex-shrink:0;display:grid;place-items:center;border-radius:50%;background:var(--gh-mint);color:var(--gh-green-dark);font-size:12px;font-weight:800}
        .plan-title{font-size:14px;font-weight:700;line-height:1.5;flex:1;min-width:0;overflow-wrap:anywhere}
        .plan-chevron{width:16px;flex-shrink:0;transition:transform .15s}
        .plan-lesson[open] .plan-chevron{transform:rotate(180deg)}
        .plan-materials{padding:0 16px 16px 56px}
        .plan-source + .plan-source{margin-top:14px;padding-top:14px;border-top:1px solid var(--gh-line,#e5e7eb)}
        .plan-source h3{font-size:13px;font-weight:700;line-height:1.5;margin:0 0 5px}
        .plan-source p{font-size:13px;line-height:1.7;color:var(--gh-muted);margin:0;overflow-wrap:anywhere}
        .plan-source-label{font-size:10px;color:var(--gh-green-dark);display:block;margin-bottom:5px}
        .plan-empty{padding:24px;font-size:13px;line-height:1.7;color:var(--gh-muted);text-align:center}
        [data-plan-panel][hidden]{display:none!important}
        @media(prefers-reduced-motion:reduce){.plan-chevron{transition:none}}
    </style>
    <section class="monthly-plan">
        <div class="plan-months" role="tablist" aria-label="Bulan rencana belajar">
            @foreach ($months as $month)
                <button type="button" role="tab" id="tab-{{ $month['key'] }}" aria-controls="plan-{{ $month['key'] }}" aria-selected="{{ $month['current'] ? 'true' : 'false' }}" tabindex="{{ $month['current'] ? '0' : '-1' }}" data-plan-month="{{ $month['key'] }}">
                    {{ $month['label'] }}<span>{{ $month['current'] ? 'Bulan ini' : 'Mendatang' }}</span>
                </button>
            @endforeach
        </div>
        @foreach ($months as $month)
            <div id="plan-{{ $month['key'] }}" role="tabpanel" aria-labelledby="tab-{{ $month['key'] }}" data-plan-panel="{{ $month['key'] }}" @if (!$month['current']) hidden @endif>
                <h2 class="plan-heading">{{ $month['label'] }}<span>{{ $month['sessions']->count() }} pembelajaran</span></h2>
                @if (!$month['current'])
                    <p class="mb-4 text-xs leading-relaxed text-[color:var(--gh-muted)]" role="note">Rencana bulan ini masih dalam tahap rancangan dan dapat berubah sesuai perkembangan belajar hingga difinalkan untuk digunakan pada bulan tersebut.</p>
                @endif
                @forelse ($month['sessions'] as $index => $session)
                    <details class="gh-card plan-lesson">
                        <summary>
                            <span class="plan-number">{{ $index + 1 }}</span>
                            <span class="plan-title">{{ preg_replace('/^(?:Pembelajaran|Pertemuan|Meeting)\s+\d+\s*[—–:\-]\s*/iu', '', $session->topik) }}</span>
                            <svg class="plan-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><path d="m6 9 6 6 6-6"/></svg>
                        </summary>
                        <div class="plan-materials">
                            @if (str_starts_with((string) $session->catatan, 'Tujuan rencana: '))
                                <p class="mb-3 text-sm leading-relaxed text-[color:var(--gh-muted)]">{{ substr($session->catatan, strlen('Tujuan rencana: ')) }}</p>
                            @endif
                            @forelse ($session->linkedMaterials as $material)
                                <div class="plan-source">
                                    <span class="plan-source-label">Sumber Pustaka</span>
                                    <h3>{{ $material->title }}</h3>
                                    <p>{{ $material->summary }}</p>
                                </div>
                            @empty
                                <p class="text-sm text-[color:var(--gh-muted)]">Materi sedang disiapkan oleh instruktur.</p>
                            @endforelse
                        </div>
                    </details>
                @empty
                    <div class="gh-card plan-empty">Rencana bulan ini belum diterbitkan oleh instruktur.</div>
                @endforelse
            </div>
        @endforeach
    </section>
    @include('parent.back-ball')
    @push('scripts')
        <script>
        (()=>{
            const tabs=[...document.querySelectorAll('[data-plan-month]')];
            function select(tab){tabs.forEach(t=>{const active=t===tab;t.setAttribute('aria-selected',String(active));t.tabIndex=active?0:-1});document.querySelectorAll('[data-plan-panel]').forEach(p=>p.hidden=p.dataset.planPanel!==tab.dataset.planMonth)}
            tabs.forEach((tab,index)=>{tab.addEventListener('click',()=>select(tab));tab.addEventListener('keydown',event=>{let next;if(event.key==='ArrowRight')next=(index+1)%tabs.length;if(event.key==='ArrowLeft')next=(index+tabs.length-1)%tabs.length;if(event.key==='Home')next=0;if(event.key==='End')next=tabs.length-1;if(next!==undefined){event.preventDefault();select(tabs[next]);tabs[next].focus()}})});
        })();
        </script>
    @endpush
</x-layouts.app>
