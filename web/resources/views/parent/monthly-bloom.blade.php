@php
 $wrappedGrade = static fn ($stars) => [1=>'E',2=>'D',3=>'C',4=>'B',5=>'A'][min(5,max(1,(int)round($stars)))];
 $wrappedBloomLabels = ['remember'=>'Mengingat', 'understand'=>'Memahami', 'apply'=>'Menerapkan', 'analyze'=>'Menganalisis', 'evaluate'=>'Mengevaluasi', 'create'=>'Mencipta'];
 $wrappedAreaLabels = ['vocabulary'=>'Kosakata', 'grammar'=>'Tata bahasa', 'reading'=>'Membaca', 'listening'=>'Menyimak', 'speaking'=>'Berbicara', 'writing'=>'Menulis', 'pragmatics'=>'Komunikasi sesuai situasi', 'mediation'=>'Menjelaskan ulang informasi'];
@endphp
<style>
#gh-parent-story .gh-story-stage,#gh-parent-story .gh-story-slide{touch-action:pan-x pan-y}
.gh-monthly-bloom-track{display:flex;overflow-x:auto;gap:14px;scroll-snap-type:x mandatory;overscroll-behavior-x:contain;padding:4px 0 12px;width:100%;min-width:0;scrollbar-width:none;-ms-overflow-style:none}
.gh-monthly-bloom-track::-webkit-scrollbar{display:none;width:0;height:0}
.gh-monthly-bloom-card{flex:0 0 100%;min-width:0;scroll-snap-align:start;border:1px solid var(--gh-line);border-radius:20px;background:rgba(255,255,255,.8);padding:10px 14px;overflow-wrap:anywhere;text-align:left}
.gh-monthly-bloom-list{list-style:none;margin:0;padding:0}
.gh-monthly-bloom-row{border-bottom:1px solid var(--gh-line);padding:10px 0}.gh-monthly-bloom-row:last-child{border-bottom:0}
.gh-monthly-bloom-row button{width:100%;padding:0;border:0;background:transparent;color:inherit;text-align:left;font-family:inherit;display:grid;grid-template-columns:minmax(0,1fr) auto;align-items:center;gap:4px 10px;cursor:pointer;list-style:none}
.gh-monthly-bloom-row button:focus-visible{outline:2px solid var(--gh-green-dark);outline-offset:4px;border-radius:6px}
.gh-monthly-bloom-title{font-size:13px;font-weight:800;line-height:1.45}
.gh-monthly-bloom-tags{display:block;font-size:10px;font-weight:600;color:var(--gh-muted);line-height:1.4;margin-top:3px}
.gh-monthly-bloom-grade{font-size:24px;font-weight:800;color:var(--gh-green-dark);white-space:nowrap}
.gh-monthly-bloom-sources{font-size:12px;line-height:1.6;margin-top:10px}.gh-monthly-bloom-sources li{margin:10px 0}
.gh-monthly-bloom-content{min-width:0;width:100%}.gh-monthly-bloom-content .gh-story-copy{font-size:clamp(15px,3.8vw,20px)}
.gh-bloom-detail-popup{width:min(560px,calc(100vw - 32px));max-height:calc(100dvh - 40px);margin:auto;padding:0;border:1px solid var(--gh-line);border-radius:22px;background:#fff;color:var(--gh-ink);overflow:auto;overscroll-behavior:contain;z-index:1000002;text-align:left}
.gh-bloom-detail-popup::backdrop{background:rgba(15,30,24,.45)}
.gh-bloom-detail-popup[open]{animation:gh-bloom-popup-in .16s ease-out}
.gh-bloom-popup-header{position:sticky;top:0;display:flex;align-items:start;gap:12px;justify-content:space-between;padding:18px 20px;background:#fff;border-bottom:1px solid var(--gh-line);z-index:1}
.gh-bloom-popup-header h2{font-size:20px;line-height:1.4;font-weight:800;margin:0;overflow-wrap:anywhere}
.gh-bloom-popup-close{flex:none;width:36px;height:36px;display:flex;align-items:center;justify-content:center;border:0;border-radius:50%;background:var(--gh-cream);color:var(--gh-ink);font-size:24px;cursor:pointer}
.gh-bloom-popup-body{padding:0 20px 20px;overflow-wrap:anywhere}.gh-bloom-popup-body .gh-monthly-bloom-grade{display:block;font-size:26px;margin:10px 0}
@keyframes gh-bloom-popup-in{from{opacity:0;transform:translateY(6px)}to{opacity:1;transform:none}}
@media(prefers-reduced-motion:reduce){.gh-bloom-detail-popup[open]{animation:none}}
.gh-monthly-bloom-dots{display:flex;flex-wrap:wrap;justify-content:center;gap:7px;margin-top:10px}
.gh-monthly-bloom-dot{display:block;width:6px;height:6px;border-radius:50%;background:#b6c5bc;transition:background .15s,transform .15s}
.gh-monthly-bloom-dot.is-active{background:var(--gh-green-dark);transform:scale(1.35)}

.gh-monthly-bloom-row .gh-monthly-bloom-grade{display:inline-flex;align-items:center;justify-content:center;width:38px;height:38px;border:2px solid currentColor;border-radius:8px;line-height:1;transform:rotate(-7deg);transform-origin:center}
.gh-monthly-bloom-card.is-stamped .gh-monthly-bloom-grade{animation:gh-bloom-grade-stamp .44s cubic-bezier(.2,.8,.2,1) both}
.gh-monthly-bloom-card.is-stamped .gh-monthly-bloom-row:nth-child(2) .gh-monthly-bloom-grade{animation-delay:60ms}
.gh-monthly-bloom-card.is-stamped .gh-monthly-bloom-row:nth-child(3) .gh-monthly-bloom-grade{animation-delay:120ms}
.gh-monthly-bloom-card.is-stamped .gh-monthly-bloom-row:nth-child(4) .gh-monthly-bloom-grade{animation-delay:180ms}
@keyframes gh-bloom-grade-stamp{0%{opacity:0;transform:scale(1.8) rotate(-19deg)}55%{opacity:1;transform:scale(.9) rotate(-5deg)}78%{transform:scale(1.06) rotate(-8deg)}100%{opacity:1;transform:scale(1) rotate(-7deg)}}
@media(prefers-reduced-motion:reduce){.gh-monthly-bloom-card.is-stamped .gh-monthly-bloom-grade{animation:none}}

.gh-bloom-swipe-hint{opacity:0;visibility:hidden;transition:opacity .3s ease,visibility .3s;pointer-events:none}
.gh-bloom-swipe-hint.is-visible{opacity:1;visibility:visible}
.gh-bloom-swipe-hint span{display:inline-block}
.gh-bloom-swipe-hint.is-visible span{animation:gh-bloom-swipe-guide 1.2s ease-in-out infinite}
@keyframes gh-bloom-swipe-guide{0%,100%{transform:translateX(0)}50%{transform:translateX(9px)}}
@media(prefers-reduced-motion:reduce){.gh-bloom-swipe-hint{transition:none}.gh-bloom-swipe-hint.is-visible span{animation:none}}
.gh-bloom-change-tag{display:block;margin-top:5px;color:var(--gh-green-dark);font-size:10px;font-weight:800;line-height:1.4}
</style>
<section class="gh-story-slide gh-bloom-result-slide" data-tone="yellow" aria-label="Bloom dari sesi bulan ini" data-section="kemampuan">
 @include('parent.bloom-celebration')
 <div class="gh-story-content gh-monthly-bloom-content">
  <h2 class="gh-story-title">Hasil belajar<br>{{ $storyName }} bulan ini.</h2>
  <div class="gh-story-number" data-bloom-count="{{ $monthlyBloom['achieved_count'] ?? 0 }}" aria-label="{{ $monthlyBloom['achieved_count'] ?? 0 }} kemampuan tercapai">{{ $monthlyBloom['achieved_count'] ?? 0 }}</div>
  <p class="gh-story-metric-label">kemampuan tercapai</p>
 </div>
</section>
@if (!empty($monthlyBloom['skills']))
<section class="gh-story-slide" data-tone="mint" aria-label="Daftar kemampuan Bloom bulanan" data-section="kemampuan">
 <div class="gh-story-content gh-monthly-bloom-content">
  <h2 class="gh-story-title">Nilai tiap<br>kemampuan.</h2>
  <p class="gh-story-note gh-bloom-swipe-hint" data-bloom-swipe-hint aria-hidden="true">Geser ke kanan untuk melihat daftar berikutnya <span aria-hidden="true">→</span></p>
  <div class="gh-monthly-bloom-track" tabindex="0" aria-label="Daftar kemampuan, geser horizontal">
   @foreach(collect($monthlyBloom['skills'])->chunk(4) as $group)
   <div class="gh-monthly-bloom-card">
    <ul class="gh-monthly-bloom-list">
     @foreach($group as $skill)
     <li class="gh-monthly-bloom-row">
      <button type="button" data-bloom-popup-open="{{ $skill['key'] }}" data-bloom-title="{{ $skill['title'] }}" aria-haspopup="dialog" aria-controls="gh-bloom-detail-popup">
        <span class="gh-monthly-bloom-title">{{ $skill['title'] }}<span class="gh-monthly-bloom-tags">{{ $skill['cefr'] }} · {{ $wrappedBloomLabels[$skill['bloom']] ?? $skill['bloom'] }} · {{ $wrappedAreaLabels[$skill['area']] ?? $skill['area'] }}</span>@if(isset($bloomComparison['changes'][$skill['key']]))<span class="gh-bloom-change-tag">{{ $bloomComparison['changes'][$skill['key']]['kind']==='new' ? 'Baru tercatat tercapai' : 'Nilai naik '.$wrappedGrade($bloomComparison['changes'][$skill['key']]['before_stars']).' → '.$wrappedGrade($skill['stars']) }}</span>@endif</span>
        @if($skill['stars']!==null)
         @php $grade = $wrappedGrade($skill['stars']); @endphp
         <span class="gh-monthly-bloom-grade" aria-label="Nilai {{ $grade }}">{{ $grade }}</span>
        @else<span class="gh-monthly-bloom-tags">Belum dinilai</span>@endif
      </button>
      <template data-bloom-popup-template="{{ $skill['key'] }}">
       <div class="gh-monthly-bloom-sources">
        @if($skill['stars']!==null)<span class="gh-monthly-bloom-grade" aria-label="Nilai {{ $grade }}">{{ $grade }}</span>@else<p>Belum dinilai</p>@endif
        @if($skill['stars']!==null)<p>{{ $skill['score']>=80 ? 'Tercapai' : 'Masih berkembang' }} · Dinilai {{ \Carbon\Carbon::parse($skill['assessed_on'])->locale('id')->translatedFormat('d M Y') }}</p>@endif
        @if(isset($bloomComparison['changes'][$skill['key']]))
         <p>{{ $bloomComparison['changes'][$skill['key']]['kind']==='new' ? 'Baru tercatat tercapai pada bulan ini; belum tercatat tercapai pada bulan sebelumnya.' : 'Nilai naik dari '.$wrappedGrade($bloomComparison['changes'][$skill['key']]['before_stars']).' menjadi '.$grade.' dibanding bulan sebelumnya.' }}</p>
         @if($bloomComparison['baseline_estimated'] ?? false)<p>Nilai bulan sebelumnya merupakan estimasi retrospektif.</p>@endif
        @endif
        <strong>Sumber sesi & materi</strong>
        <ul>@foreach($skill['sources'] as $source)<li><strong>{{ \Carbon\Carbon::parse($source['date'])->locale('id')->translatedFormat('d M') }} · {{ preg_replace('/^Meeting\s+\d+\s*[—–:-]\s*/iu','',$source['title']) }}</strong>@foreach($source['materials'] as $material)<p>{{ $material }}</p>@endforeach @if($source['basis'])<p>{{ strtr($source['basis'], ['Story relay'=>'Latihan cerita bergantian', 'Blind drawing'=>'Latihan menggambar berdasarkan deskripsi', 'Opinion ping-pong'=>'Latihan bertukar pendapat', 'Comparison challenge'=>'Latihan membandingkan', 'Role reversal'=>'Latihan bertukar peran']) }}</p>@endif</li>@endforeach</ul>
        @if($skill['evidence'])<p>{{ $skill['evidence'] }}</p>@endif
       </div>
      </template>
     </li>
     @endforeach
    </ul>
   </div>
   @endforeach
  </div>
  <div class="gh-monthly-bloom-dots" role="img" aria-label="Kolom 1 dari {{ (int)ceil(count($monthlyBloom['skills']) / 4) }}">
   @for($column=0;$column<(int)ceil(count($monthlyBloom['skills']) / 4);$column++)<span class="gh-monthly-bloom-dot {{ $column===0 ? 'is-active' : '' }}" aria-hidden="true"></span>@endfor
  </div>
 </div>
</section>
<dialog id="gh-bloom-detail-popup" class="gh-bloom-detail-popup" aria-labelledby="gh-bloom-detail-title">
 <div class="gh-bloom-popup-header"><h2 id="gh-bloom-detail-title"></h2><button type="button" class="gh-bloom-popup-close" data-bloom-popup-close aria-label="Tutup rincian kemampuan">×</button></div>
 <div class="gh-bloom-popup-body" data-bloom-popup-body></div>
</dialog>
<script>
(() => {
 const count = document.querySelector('[data-bloom-count]');
 if (count && 'IntersectionObserver' in window) {
  const target = Number(count.dataset.bloomCount);
  const reducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
  let countFrame = null;
  const countObserver = new IntersectionObserver(entries => {
   const visible = entries[0].isIntersecting && entries[0].intersectionRatio >= .75;
   if (countFrame !== null) {cancelAnimationFrame(countFrame);countFrame = null;}
   if (!visible) {count.textContent = reducedMotion.matches ? target : 0;return;}
   if (reducedMotion.matches) {count.textContent = target;return;}
   count.textContent = 0;
   const start = performance.now();
   const tick = now => {
    const progress = Math.min(1, (now-start)/1100);
    count.textContent = Math.floor(target*(1-Math.pow(1-progress,3)));
    countFrame = progress < 1 ? requestAnimationFrame(tick) : null;
   };
   countFrame = requestAnimationFrame(tick);
  }, {threshold: [0, .75]});
  countObserver.observe(count.closest('.gh-story-slide'));
 }
 const track = document.querySelector('.gh-monthly-bloom-track');
 const dotsContainer = document.querySelector('.gh-monthly-bloom-dots');
 if (track && dotsContainer) {
  const columns = [...track.querySelectorAll('.gh-monthly-bloom-card')];
  const dots = [...dotsContainer.children];
  const hint = document.querySelector('[data-bloom-swipe-hint]');
  const listSlide = track.closest('.gh-story-slide');
  let hintTimer = null, listVisible = false, swiping = false;
  const hideHint = () => {
   clearTimeout(hintTimer);
   hint?.classList.remove('is-visible');
   hint?.setAttribute('aria-hidden','true');
  };
  const armHint = () => {
   hideHint();
   if (!hint || !listVisible || swiping || columns.length < 2) return;
   hintTimer = setTimeout(() => {
    if (!listVisible || swiping || document.querySelector('#gh-bloom-detail-popup[open]')) return;
    if (track.scrollLeft >= track.scrollWidth-track.clientWidth-20) return;
    hint.classList.add('is-visible');
    hint.setAttribute('aria-hidden','false');
   }, 3500);
  };
  if ('IntersectionObserver' in window) {
   const hintObserver = new IntersectionObserver(entries => {
    listVisible = entries[0].isIntersecting && entries[0].intersectionRatio >= .75;
    if (listVisible) armHint(); else hideHint();
   }, {threshold:[0,.75]});
   hintObserver.observe(listSlide);
  }
  track.addEventListener('touchstart',()=>{swiping=true;hideHint();},{passive:true});
  ['touchend','touchcancel'].forEach(type=>track.addEventListener(type,()=>{swiping=false;armHint();},{passive:true}));
  track.addEventListener('scroll',armHint,{passive:true});
  track.addEventListener('wheel',armHint,{passive:true});
  track.addEventListener('keydown',armHint);
  listSlide.addEventListener('pointerdown',hideHint);
  document.getElementById('gh-bloom-detail-popup')?.addEventListener('close',armHint);

  if ('IntersectionObserver' in window) {
   const stampObserver = new IntersectionObserver(entries => {
    entries.forEach(entry => entry.target.classList.toggle('is-stamped', entry.isIntersecting && entry.intersectionRatio >= .75));
   }, {threshold: [0, .75]});
   columns.forEach(column => stampObserver.observe(column));
  }
  let frame = null;
  const updateDots = () => {
   frame = null;
   const left = track.getBoundingClientRect().left;
   let current = 0, closest = Infinity;
   columns.forEach((column, index) => {const distance = Math.abs(column.getBoundingClientRect().left-left);if(distance<closest){closest=distance;current=index;}});
   dots.forEach((dot,index)=>dot.classList.toggle('is-active',index===current));
   dotsContainer.setAttribute('aria-label', `Kolom ${current+1} dari ${columns.length}`);
  };
  track.addEventListener('scroll',()=>{if(frame===null)frame=requestAnimationFrame(updateDots);},{passive:true});
  window.addEventListener('resize',updateDots);
  updateDots();
 }
 const popup = document.getElementById('gh-bloom-detail-popup');
 if (!popup) return;
 const body = popup.querySelector('[data-bloom-popup-body]');
 const templates = new Map([...document.querySelectorAll('[data-bloom-popup-template]')].map(t => [t.dataset.bloomPopupTemplate, t]));
 let opener = null;
 document.querySelectorAll('[data-bloom-popup-open]').forEach(button => button.addEventListener('click', () => {
  const template = templates.get(button.dataset.bloomPopupOpen);
  if (!template) return;
  opener = button;
  popup.querySelector('#gh-bloom-detail-title').textContent = button.dataset.bloomTitle;
  body.replaceChildren(template.content.cloneNode(true));
  popup.showModal();popup.scrollTop = 0;
 }));
 popup.querySelector('[data-bloom-popup-close]').addEventListener('click', () => popup.close());
 popup.addEventListener('click', event => {
  if (event.target !== popup) return;
  const rect = popup.getBoundingClientRect();
  if (event.clientX < rect.left || event.clientX > rect.right || event.clientY < rect.top || event.clientY > rect.bottom) popup.close();
 });
 // Reading a popup must not move the wrapped slide behind it.
 ['wheel','touchstart','touchmove','touchend','touchcancel','keydown'].forEach(type => popup.addEventListener(type, event => event.stopPropagation(), {passive: type !== 'keydown'}));
 popup.addEventListener('close', () => {if (opener?.isConnected) opener.focus({preventScroll:true});});
})();
</script>
@endif
