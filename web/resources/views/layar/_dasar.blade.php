{{-- CSS dasar bersama: panggung 1920×1080, perilaku slide (membesar pelan 10 dtk, memudar saat pindah). --}}
<style>
  * { box-sizing: border-box; margin: 0; padding: 0; }
  html, body { width: 100%; height: 100%; overflow: hidden; }
  body { cursor: none; }
  body.mouse { cursor: default; }
  #stage { position: absolute; left: 50%; top: 50%; width: 1920px; height: 1080px; transform-origin: 0 0; overflow: hidden; }
  .slide { position: absolute; display: none; z-index: 5; }
  .slide.on { display: flex; animation: grow 11s linear both; }
  @keyframes grow { from { transform: scale(1); } to { transform: scale(1.08); } }
  .slide.out { opacity: 0; transition: opacity .8s ease; }
  .slide.on .in { animation: rise .9s cubic-bezier(.2,.8,.2,1) both; animation-delay: calc(var(--d, 0) * .12s + .1s); }
  .slide.on .pop { animation: pop .8s cubic-bezier(.3,1.6,.5,1) both; animation-delay: calc(var(--d, 0) * .12s + .1s); }
  @keyframes rise { from { opacity: 0; transform: translateY(46px); } to { opacity: 1; transform: none; } }
  @keyframes pop { from { opacity: 0; transform: scale(.4) rotate(-6deg); } to { opacity: 1; transform: none; } }
  .col { display: flex; flex-direction: column; justify-content: center; width: 100%; }
  .ad { display: flex; align-items: center; width: 100%; }
  .tile { display: flex; align-items: center; justify-content: center; flex: 0 0 auto; }
  .tile svg { width: 58%; height: 58%; fill: none; stroke-linecap: round; stroke-linejoin: round; }
  .qr svg { display: block; }
  #pause { position: absolute; z-index: 20; opacity: 0; transition: opacity .3s; }
  body.paused #pause { opacity: 1; }
</style>
