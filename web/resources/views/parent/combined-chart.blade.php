@php $wrappedChart = \App\Support\WrappedProgressChart::build($learningHistory ?? [], $recapPeriod); @endphp
<style>
.gh-combined-chart{position:relative;width:100%;max-width:640px;margin:12px auto 0;padding:0;border:0;background:transparent;text-align:left}
.gh-combined-chart svg{display:block;width:100%;height:clamp(150px,30dvh,260px);overflow:hidden}
.gh-combined-chart-grid{stroke:rgba(36,86,64,.12);stroke-width:1;stroke-dasharray:3 4}
.gh-combined-chart-months{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));width:100%;margin:3px 0 6px;color:var(--gh-muted);font:600 clamp(8px,2vw,10px)/1.4 Nunito,sans-serif;text-align:center}
.gh-combined-chart-months span{min-width:0;white-space:nowrap}
.gh-combined-chart-legend{display:flex;justify-content:center;gap:18px;margin-top:2px}
.gh-combined-chart-legend span{font:600 10px/1.4 Nunito,sans-serif;color:var(--gh-muted)}
.gh-combined-chart-legend i{display:inline-block;width:6px;height:6px;border-radius:50%;margin-right:4px}
.gh-combined-chart-description{position:absolute;width:1px;height:1px;padding:0;margin:-1px;overflow:hidden;clip:rect(0,0,0,0);white-space:nowrap;border:0}
.gh-story-slide.is-active .gh-combined-chart-lines{animation:gh-combined-rise .95s cubic-bezier(.2,.7,.2,1) both;transform-origin:center bottom;transform-box:fill-box}
.gh-story-slide.is-active .gh-combined-chart-path{animation:gh-combined-draw 1.15s ease .1s both}
@keyframes gh-combined-rise{from{transform:scaleY(0);opacity:.1}to{transform:scaleY(1);opacity:1}}
@keyframes gh-combined-draw{from{stroke-dashoffset:1000}to{stroke-dashoffset:0}}
@media(prefers-reduced-motion:reduce){.gh-story-slide.is-active .gh-combined-chart-lines,.gh-story-slide.is-active .gh-combined-chart-path{animation:none}}
@media(max-height:700px){.gh-combined-chart{margin-top:8px}.gh-combined-chart svg{height:clamp(120px,28dvh,190px)}}
@media(max-height:520px){.gh-combined-chart svg{height:105px}}
.gh-chart-point{cursor:pointer;outline:none}.gh-chart-point:focus-visible circle:last-child{stroke:var(--gh-ink);stroke-width:2}
.gh-chart-tooltip{position:absolute;z-index:3;pointer-events:none;max-width:calc(100% - 12px);padding:7px 10px;border-radius:9px;background:var(--gh-ink);color:#fff;box-shadow:0 3px 10px rgba(0,0,0,.12);font:700 11px/1.4 Nunito,sans-serif;white-space:nowrap;text-align:center}
.gh-chart-tooltip-row{display:flex;align-items:center;gap:7px;margin-top:3px}.gh-chart-tooltip-row i{width:6px;height:6px;border-radius:50%;flex-shrink:0}.gh-chart-tooltip-row strong{margin-left:auto;padding-left:8px}.gh-chart-tooltip[hidden]{display:none}.gh-chart-tooltip small{display:block;font-size:9px;font-weight:600;opacity:.8}
</style>
@if($wrappedChart['has_trend'])
<figure class="gh-combined-chart" aria-label="Tren skill, kosakata, dan rating bulanan" data-wrapped-combined-chart>
    <svg viewBox="0 0 320 175" preserveAspectRatio="none" role="img" aria-label="Grafik tiga metrik; setiap metrik memakai skalanya sendiri">
        @foreach([30,95,160] as $y)<line x1="20" y1="{{ $y }}" x2="300" y2="{{ $y }}" class="gh-combined-chart-grid"/>@endforeach
        <g class="gh-combined-chart-lines">
        @foreach($wrappedChart['series'] as $series)
            <path class="gh-combined-chart-path" d="{{ $series['path'] }}" fill="none" stroke="{{ $series['color'] }}" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" pathLength="1000" stroke-dasharray="1000"/>
            @foreach($series['points'] as $point)
            <g class="gh-chart-point" role="button" tabindex="0" data-x="{{ $point['x'] }}" data-y="{{ $point['y'] }}" data-color="{{ $series['color'] }}" data-label="{{ $series['label'] }}" data-month="{{ $point['label'] }}" data-value="{{ number_format($point['value'],$series['decimals'],',','.') }}{{ $series['key'] === 'rating' ? ' / 5' : '' }}" aria-label="{{ $series['label'] }} {{ $point['label'] }}: {{ number_format($point['value'],$series['decimals'],',','.') }}">
                <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="9" fill="transparent"/>
                <circle cx="{{ $point['x'] }}" cy="{{ $point['y'] }}" r="{{ $loop->parent->index === 0 ? 4 : 2.6 }}" fill="{{ $series['color'] }}"/>
            </g>
            @endforeach
        @endforeach
        </g>
    </svg>
    <div class="gh-chart-tooltip" role="status" hidden><small></small><div data-chart-values></div></div>
    <div class="gh-combined-chart-months">@foreach($wrappedChart['months'] as $month)<span>{{ $month['label'] }}</span>@endforeach</div>
    <div class="gh-combined-chart-legend">
        @foreach($wrappedChart['series'] as $series)<span><i style="background:{{ $series['color'] }}" aria-hidden="true"></i>{{ $series['key'] === 'monthly_achieved' ? 'Skill' : $series['label'] }}</span>@endforeach
    </div>
    <figcaption class="gh-combined-chart-description">Skala tiap metrik berbeda.@if($wrappedChart['simulated']) Riwayat memuat catatan simulasi.@endif</figcaption>
</figure>
<script>
(()=>{
 const chart=document.querySelector('[data-wrapped-combined-chart]');if(!chart)return;
 const svg=chart.querySelector('svg'),tip=chart.querySelector('.gh-chart-tooltip'),points=[...chart.querySelectorAll('.gh-chart-point')];let selected=null;
 const hide=()=>{tip.hidden=true;selected=null;};
 const show=point=>{
  const r=svg.getBoundingClientRect(),c=chart.getBoundingClientRect();
  const overlapping=points.filter(other=>other.dataset.x===point.dataset.x&&Math.abs(Number(other.dataset.y)-Number(point.dataset.y))/175*r.height<=18);
  const key=overlapping.map(other=>points.indexOf(other)).join(',');
  if(selected===key&&!tip.hidden){hide();return;}selected=key;
  tip.querySelector('small').textContent=point.dataset.month;
  const values=tip.querySelector('[data-chart-values]');values.replaceChildren();
  overlapping.forEach(other=>{
   const row=document.createElement('div');row.className='gh-chart-tooltip-row';
   const dot=document.createElement('i');dot.style.backgroundColor=other.dataset.color;dot.setAttribute('aria-hidden','true');
   const label=document.createElement('span');label.textContent=other.dataset.label;
   const value=document.createElement('strong');value.textContent=other.dataset.value;
   row.append(dot,label,value);values.append(row);
  });tip.hidden=false;
  const x=r.left-c.left+Number(point.dataset.x)/320*r.width,y=r.top-c.top+Number(point.dataset.y)/175*r.height;
  tip.style.left=Math.max(6,Math.min(x-tip.offsetWidth/2,c.width-tip.offsetWidth-6))+'px';
  tip.style.top=(y-tip.offsetHeight-10>=0?y-tip.offsetHeight-10:Math.max(0,Math.min(y+10,r.height-tip.offsetHeight)))+'px';
 };
 svg.addEventListener('click',event=>{
  const r=svg.getBoundingClientRect();let nearest=null,distance=Infinity;
  points.forEach(point=>{const d=Math.hypot(event.clientX-r.left-Number(point.dataset.x)/320*r.width,event.clientY-r.top-Number(point.dataset.y)/175*r.height);if(d<distance){distance=d;nearest=point;}});
  if(nearest&&distance<=28)show(nearest);else hide();
 });
 svg.addEventListener('keydown',event=>{const point=event.target.closest('.gh-chart-point');if(point&&(event.key==='Enter'||event.key===' ')){event.preventDefault();event.stopPropagation();show(point);}else if(event.key==='Escape'){event.preventDefault();event.stopPropagation();hide();}});
 document.addEventListener('click',event=>{if(!chart.contains(event.target))hide();});window.addEventListener('resize',hide);
 const slide=chart.closest('.gh-story-slide');if(slide)new MutationObserver(()=>{if(slide.hidden)hide();}).observe(slide,{attributes:true,attributeFilter:['hidden']});
})();
</script>
@endif
