@php $wrappedGrade = static fn ($stars) => [1=>'E',2=>'D',3=>'C',4=>'B',5=>'A'][min(5,max(1,(int)round($stars)))]; @endphp
<style>
.gh-progress-vocabulary{opacity:0}.gh-progress-vocabulary span{display:block;margin-top:5px;font-size:12px;font-weight:700;color:var(--gh-muted)}
.gh-story-slide.is-active .gh-progress-vocabulary{animation:gh-progress-reveal .35s ease-out 1.2s both}
.gh-progress-slide .gh-story-content{align-items:stretch;text-align:left;max-width:640px;translate:0 -22px}
.gh-progress-slide .gh-story-title{text-align:left;width:100%;margin-bottom:20px}
.gh-progress-counts{display:grid;grid-template-columns:1fr 1fr;gap:0;margin:0 0 10px;width:100%;padding:12px 0;text-align:center}
.gh-progress-counts>div{padding:0 12px}
.gh-progress-counts>div+div{border-left:1px solid rgba(36,86,62,.14)}
.gh-progress-counts strong{display:block;font:600 clamp(48px,13vw,68px)/1.1 Fredoka,sans-serif;color:var(--gh-ink)}
.gh-progress-counts>div+div strong{color:#387c51}
.gh-progress-counts span{display:block;margin-top:6px;font-size:11px;font-weight:800;color:var(--gh-muted);line-height:1.45}
.gh-progress-group{width:100%;margin:0 0 18px}
.gh-progress-group h3{display:flex;align-items:center;gap:8px;margin:0 0 8px;font:800 11px Nunito,sans-serif;color:var(--gh-muted);text-align:left}
.gh-progress-group h3 svg{width:20px;height:20px;flex:none;stroke:currentColor;stroke-width:2;fill:none;stroke-linecap:round;stroke-linejoin:round}
.gh-progress-list{list-style:none;margin:0;padding:0;width:100%}
.gh-progress-list li{padding:14px 0;text-align:left;display:flex;align-items:center;justify-content:space-between;gap:12px;font-size:13px;line-height:1.45;font-weight:700;margin:0;border-bottom:1px solid rgba(36,86,62,.12)}
.gh-progress-list li:last-child{border-bottom:0}
.gh-progress-list li>span:first-child{flex:1;min-width:0;text-align:left}
.gh-progress-stamp{display:inline-flex;flex-shrink:0;gap:7px;align-items:center;white-space:nowrap;color:#28593d;font-size:12px}
.gh-progress-stamp>span{color:var(--gh-muted)}
.gh-progress-stamp b{display:inline-flex;align-items:center;justify-content:center;width:34px;height:34px;border:2px solid #5a976d;border-radius:7px;font-size:23px;background:transparent;transform:rotate(-7deg)}
.gh-story-slide.is-active .gh-progress-stamp b{animation:gh-bloom-grade-stamp .44s ease-out .45s both}
.gh-progress-list>li>small{flex:none;padding:5px 8px;border-radius:999px;background:rgba(255,255,255,.55);font-size:10px;color:#54765e;font-weight:800;white-space:nowrap}
.gh-progress-slide .gh-story-note{text-align:left;margin-top:0;font-size:10px;line-height:1.6}
.gh-story-slide.is-active .gh-progress-counts{animation:gh-progress-reveal .4s ease-out .1s both}
.gh-story-slide.is-active .gh-progress-group{animation:gh-progress-reveal .4s ease-out .2s both}
.gh-story-slide.is-active .gh-progress-group-new{animation-delay:.35s}
@keyframes gh-progress-reveal{from{opacity:0;transform:translateY(7px)}to{opacity:1;transform:none}}
@media(max-height:700px){.gh-progress-counts{padding:12px 0;margin-bottom:16px}.gh-progress-counts strong{font-size:42px}.gh-progress-group{margin-bottom:12px}.gh-progress-list li{padding:10px 0}}
@media(prefers-reduced-motion:reduce){.gh-progress-vocabulary{opacity:1}.gh-story-slide.is-active .gh-progress-vocabulary,.gh-story-slide.is-active .gh-progress-stamp b,.gh-story-slide.is-active .gh-progress-counts,.gh-story-slide.is-active .gh-progress-group{animation:none}}

.gh-progress-slide .gh-progress-table{margin-top:12px}
.gh-progress-slide .gh-progress-table th:first-child{width:68%}
.gh-progress-slide .gh-progress-table tbody th{font-size:13px;line-height:1.4}
.gh-progress-slide .gh-progress-table td{font-size:clamp(23px,6.5vw,34px)}

.gh-progress-table .gh-progress-stamp{gap:6px;font:inherit;color:inherit}
.gh-progress-table .gh-progress-stamp>span{color:var(--gh-muted)}
.gh-progress-table .gh-progress-stamp b{display:inline;font:inherit;width:auto;height:auto;border:0;border-radius:0;background:transparent;transform:none}
.gh-progress-new-label{font:inherit;color:inherit}
.gh-story-slide.is-active .gh-progress-table .gh-progress-stamp b{animation:gh-progress-grade-in .35s ease-out .3s both}
@keyframes gh-progress-grade-in{from{opacity:0;transform:scale(1.25)}to{opacity:1;transform:none}}
@media(prefers-reduced-motion:reduce){.gh-story-slide.is-active .gh-progress-table .gh-progress-stamp b{animation:none}}
</style>
@if(($bloomComparison['has_baseline'] ?? false) && (count($bloomComparison['new']) || count($bloomComparison['improved'])))
<section class="gh-story-slide gh-progress-slide" data-tone="mint" data-section="kemampuan" aria-label="Perkembangan dibanding bulan sebelumnya">
 <div class="gh-story-content">
  <h2 class="gh-story-title">Skill baru.<br>Nilai meningkat.</h2>
  <div class="gh-progress-counts">
   <div><strong>{{ count($bloomComparison['new']) }}</strong><span>skill baru tercatat</span></div>
   <div><strong>{{ count($bloomComparison['improved']) }}</strong><span>nilai skill naik</span></div>
  </div>
  <table class="gh-rekap-table gh-progress-table" aria-label="Perubahan skill dibanding bulan sebelumnya">
   <thead><tr><th scope="col">Skill</th><th scope="col">Perubahan</th></tr></thead>
   <tbody>
    @foreach(collect($bloomComparison['improved'])->take(2) as $improved)
     <tr><th scope="row">{{ $improved['title'] }}</th><td><span class="gh-progress-stamp"><span>{{ $wrappedGrade($improved['before_stars']) }}</span> → <b>{{ $wrappedGrade($improved['stars']) }}</b></span></td></tr>
    @endforeach
    @foreach(collect($bloomComparison['new'])->take(count($bloomComparison['improved']) ? 1 : 3) as $new)
     <tr><th scope="row">{{ $new['title'] }}</th><td><span class="gh-progress-new-label">Baru</span></td></tr>
    @endforeach
   </tbody>
  </table>
 </div>
</section>
@endif
