{{--
    Navigator bulan + roller/wheel picker (ala mesin slot).
    Input: $routeName ('portal.sessions'|'portal.assignments'), $selectedMonth (Carbon),
           $previousMonth|null, $nextMonth|null (bulan berisi materi terdekat — sudah lompati bulan kosong),
           $availableMonths = [ ['value'=>'YYYY-MM','label'=>'Juli 2026','current'=>bool], ... ] (kronologis).
    Center bisa diketuk → popup roller berisi HANYA bulan yang ada materinya. Tap item = langsung pindah.
--}}
@php
    $ghMwPrevUrl = $previousMonth ? route($routeName, ['month' => $previousMonth->format('Y-m')]) : null;
    $ghMwNextUrl = $nextMonth ? route($routeName, ['month' => $nextMonth->format('Y-m')]) : null;
    $ghMwCount = count($availableMonths ?? []);
@endphp

<style>
    .gh-mw-arrow { display:flex;height:2.5rem;width:2.5rem;flex-shrink:0;align-items:center;justify-content:center;border-radius:12px;background:var(--gh-cream);font-size:1.125rem;font-weight:900;color:var(--gh-green-dark);text-decoration:none; }
    .gh-mw-arrow.is-off { opacity:.28; }
    .gh-mw-center { background:none;border:none;cursor:pointer;flex:1;min-width:0;padding:2px 4px;border-radius:12px;transition:background .15s; }
    .gh-mw-center:active { background:var(--gh-cream); }
    .gh-mw-overlay { position:fixed;inset:0;z-index:130;display:none;align-items:flex-end;justify-content:center;background:rgba(15,23,42,.5);-webkit-backdrop-filter:blur(2px);backdrop-filter:blur(2px); }
    .gh-mw-overlay.is-open { display:flex; }
    .gh-mw-sheet { width:100%;max-width:460px;background:#fff;border-radius:24px 24px 0 0;padding:10px 16px calc(20px + env(safe-area-inset-bottom));box-shadow:0 -18px 60px rgba(15,23,42,.3);animation:ghMwUp .24s ease; }
    @keyframes ghMwUp { from{transform:translateY(40px);opacity:.4} to{transform:translateY(0);opacity:1} }
    .gh-mw-grab { width:40px;height:4px;border-radius:99px;background:var(--gh-line);margin:2px auto 8px; }
    .gh-mw-head { display:flex;align-items:center;justify-content:space-between;font-weight:900;color:var(--gh-ink);font-size:.9rem;padding:0 2px 8px; }
    .gh-mw-close { border:none;background:var(--gh-cream);width:32px;height:32px;border-radius:50%;font-size:1.25rem;line-height:1;color:var(--gh-muted);cursor:pointer; }
    .gh-mw-wheel { position:relative;height:240px;overflow:hidden;perspective:900px;-webkit-mask-image:linear-gradient(to bottom,transparent 0,#000 26%,#000 74%,transparent 100%);mask-image:linear-gradient(to bottom,transparent 0,#000 26%,#000 74%,transparent 100%); }
    .gh-mw-band { position:absolute;left:6px;right:6px;top:50%;height:48px;transform:translateY(-50%);border-radius:14px;background:var(--gh-cream);pointer-events:none;z-index:0; }
    .gh-mw-list { position:relative;z-index:1;height:100%;overflow-y:auto;scroll-snap-type:y mandatory;transform-style:preserve-3d;padding:96px 0;-ms-overflow-style:none;scrollbar-width:none;overscroll-behavior:contain; }
    .gh-mw-list::-webkit-scrollbar { display:none; }
    .gh-mw-item { display:flex;align-items:center;justify-content:center;height:48px;scroll-snap-align:center;font-size:1.05rem;font-weight:800;color:var(--gh-body);text-decoration:none;backface-visibility:hidden;will-change:transform,opacity; }
    .gh-mw-item.is-center { color:var(--gh-ink);font-weight:950;font-size:1.15rem; }
</style>

<nav class="gh-card mt-4 flex items-center justify-between gap-3 p-2 sm:p-3" aria-label="Navigasi bulan">
    @if ($ghMwPrevUrl)
        <a class="gh-mw-arrow" href="{{ $ghMwPrevUrl }}" aria-label="Bulan sebelumnya">&lt;</a>
    @else
        <span class="gh-mw-arrow is-off" aria-hidden="true">&lt;</span>
    @endif

    @if ($ghMwCount > 0)
        <button type="button" class="gh-mw-center text-center" onclick="ghMwOpen()" aria-haspopup="dialog" aria-label="Ganti bulan">
            <span class="block text-[11px] font-black uppercase text-[color:var(--gh-muted)]">Bulan · ketuk untuk ganti</span>
            <span class="flex items-center justify-center gap-1">
                <span class="truncate text-lg font-black leading-tight text-[color:var(--gh-ink)] sm:text-xl">{{ $selectedMonth->locale('id')->translatedFormat('F Y') }}</span>
                <svg class="h-4 w-4 shrink-0 text-[color:var(--gh-muted)]" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5"/></svg>
            </span>
        </button>
    @else
        <div class="min-w-0 flex-1 text-center">
            <span class="block text-[11px] font-black uppercase text-[color:var(--gh-muted)]">Bulan</span>
            <span class="truncate text-lg font-black leading-tight text-[color:var(--gh-ink)] sm:text-xl">{{ $selectedMonth->locale('id')->translatedFormat('F Y') }}</span>
        </div>
    @endif

    @if ($ghMwNextUrl)
        <a class="gh-mw-arrow" href="{{ $ghMwNextUrl }}" aria-label="Bulan berikutnya">&gt;</a>
    @else
        <span class="gh-mw-arrow is-off" aria-hidden="true">&gt;</span>
    @endif
</nav>

@if ($ghMwCount > 0)
<div id="gh-mw-overlay" class="gh-mw-overlay" role="dialog" aria-modal="true" aria-label="Pilih bulan" onclick="if(event.target===this)ghMwClose()">
    <div class="gh-mw-sheet">
        <div class="gh-mw-grab"></div>
        <div class="gh-mw-head"><span>Pilih bulan</span><button type="button" class="gh-mw-close" onclick="ghMwClose()" aria-label="Tutup">&times;</button></div>
        <div class="gh-mw-wheel">
            <div class="gh-mw-band" aria-hidden="true"></div>
            <div class="gh-mw-list" id="gh-mw-list">
                @foreach ($availableMonths as $m)
                    <a class="gh-mw-item{{ $m['current'] ? ' is-center' : '' }}" data-current="{{ $m['current'] ? '1' : '0' }}" href="{{ route($routeName, ['month' => $m['value']]) }}">{{ $m['label'] }}</a>
                @endforeach
            </div>
        </div>
    </div>
</div>
<script>
(function(){
    var overlay=document.getElementById('gh-mw-overlay'), list=document.getElementById('gh-mw-list');
    if(!overlay||!list) return;
    var items=Array.prototype.slice.call(list.querySelectorAll('.gh-mw-item')), H=48, raf=null;
    function update(){
        var vpMid=list.clientHeight/2, top=list.scrollTop;
        for(var i=0;i<items.length;i++){
            var it=items[i], mid=it.offsetTop-top+H/2, d=mid-vpMid;
            var rot=Math.max(-72,Math.min(72,-d/2.3));
            var op=Math.max(0.18,1-Math.abs(d)/155);
            it.style.transform='rotateX('+rot+'deg)';
            it.style.opacity=op;
            if(Math.abs(d)<H/2){ it.classList.add('is-center'); } else { it.classList.remove('is-center'); }
        }
    }
    list.addEventListener('scroll',function(){ if(raf)cancelAnimationFrame(raf); raf=requestAnimationFrame(update); },{passive:true});
    window.ghMwOpen=function(){
        overlay.classList.add('is-open'); document.body.style.overflow='hidden';
        var cur=null; for(var i=0;i<items.length;i++){ if(items[i].getAttribute('data-current')==='1'){ cur=items[i]; break; } }
        if(!cur&&items.length) cur=items[items.length-1];
        if(cur){ list.scrollTop=cur.offsetTop+H/2-list.clientHeight/2; }
        update();
    };
    window.ghMwClose=function(){ overlay.classList.remove('is-open'); document.body.style.overflow=''; };
    document.addEventListener('keydown',function(e){ if(e.key==='Escape') ghMwClose(); });
    update();
})();
</script>
@endif
