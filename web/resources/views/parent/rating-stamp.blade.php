@php
 $stampRating = $monthlyBloom['average'] ?? null;
 $stampLabel = $stampRating === null ? null : match(true) {
  $stampRating >= 4.5 => 'Excellent',
  $stampRating >= 4 => 'Good',
  $stampRating >= 3 => 'Progressing',
  $stampRating >= 2 => 'Developing',
  default => 'Needs Practice',
 };
@endphp
@if($stampLabel)
<style>
.gh-rating-stamp-wrap{width:100%;display:flex;justify-content:center;margin:25px 0 5px}
.gh-rating-stamp{position:relative;display:inline-flex;align-items:center;justify-content:center;min-width:210px;max-width:100%;padding:12px 22px;border:2px solid #c2982d;border-radius:5px;background:transparent;color:#a47614;font:600 clamp(21px,6vw,28px)/1.2 Fredoka,sans-serif;letter-spacing:2px;text-transform:uppercase;text-align:center;transform:rotate(-6deg);box-sizing:border-box}
.gh-rating-stamp:before{content:'';position:absolute;inset:4px;border:1px solid #c2982d;border-radius:2px;pointer-events:none}
.gh-story-slide.is-active .gh-rating-stamp{animation:gh-rating-stamp-hit .55s cubic-bezier(.2,.75,.25,1) .55s both}
@keyframes gh-rating-stamp-hit{0%{opacity:0;transform:scale(1.7) rotate(-16deg)}52%{opacity:1;transform:scale(.93) rotate(-4deg)}76%{transform:scale(1.05) rotate(-7deg)}100%{opacity:1;transform:scale(1) rotate(-6deg)}}
@media(prefers-reduced-motion:reduce){.gh-story-slide.is-active .gh-rating-stamp{animation:none}}
</style>
<div class="gh-rating-stamp-wrap"><span class="gh-rating-stamp" aria-label="{{ $stampLabel }} berdasarkan rating bulan ini">{{ $stampLabel }}</span></div>
@endif
