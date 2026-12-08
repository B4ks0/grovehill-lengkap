@php $celebrationCount = max(0,(int)($monthlyBloom['achieved_count'] ?? 0)); @endphp
<style>
.gh-bloom-result-slide .gh-story-content{position:relative;z-index:1}
.gh-bloom-celebration{position:absolute;inset:0;overflow:hidden;pointer-events:none;z-index:0;contain:paint}
.gh-bloom-thumb{position:absolute;left:var(--thumb-x);top:var(--thumb-y);width:var(--thumb-size);height:var(--thumb-size);color:var(--gh-green-dark);opacity:0;transform:scale(.5);transform-origin:center;pointer-events:none}
.gh-bloom-thumb svg{display:block;width:100%;height:100%;fill:rgba(75,163,93,.16);stroke:currentColor;stroke-width:1.8;stroke-linecap:round;stroke-linejoin:round}
.gh-bloom-result-slide.is-active .gh-bloom-thumb{animation:gh-bloom-thumb-pop 1.25s cubic-bezier(.22,.68,.24,1) var(--thumb-delay) both}
@keyframes gh-bloom-thumb-pop{0%{opacity:0;transform:translateY(0) scale(.45) rotate(-12deg)}18%{opacity:.85;transform:translateY(-3px) scale(1.18) rotate(5deg)}35%{opacity:.8;transform:translateY(-8px) scale(1) rotate(0)}70%{opacity:.55;transform:translateY(-22px) scale(1)}100%{opacity:0;transform:translateY(-38px) scale(.92)}}
@media(prefers-reduced-motion:reduce){.gh-bloom-result-slide.is-active .gh-bloom-thumb{animation:none}}
</style>
<div class="gh-bloom-celebration" aria-hidden="true" data-bloom-celebration="{{ $celebrationCount }}">
 @for($thumb=0;$thumb<$celebrationCount;$thumb++)
  <span class="gh-bloom-thumb" style="--thumb-x:{{ 6+($thumb*37)%86 }}%;--thumb-y:{{ 14+($thumb*29)%72 }}%;--thumb-size:{{ 24+($thumb*7)%15 }}px;--thumb-delay:{{ $celebrationCount>1 ? round($thumb/($celebrationCount-1)*1.4,3) : 0 }}s">
   <svg viewBox="0 0 24 24" focusable="false"><path d="M8 10l4-7a2 2 0 0 1 3 2v4h5a2 2 0 0 1 2 2l-2 8a2 2 0 0 1-2 2H8Z"/><rect x="2" y="10" width="6" height="11" rx="1.5"/></svg>
  </span>
 @endfor
</div>
