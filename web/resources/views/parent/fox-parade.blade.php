<style>
.gh-story-fox-slide .gh-story-content{position:relative;z-index:1;padding-bottom:100px;box-sizing:border-box}
.gh-wrapped-foxes{position:absolute;bottom:0;left:0;width:100%;height:128px;pointer-events:none;z-index:0;contain:strict}
@media(max-height:650px){.gh-wrapped-foxes{height:92px}}
</style>
<canvas class="gh-wrapped-foxes" data-wrapped-foxes aria-hidden="true"></canvas>
<script>
(() => {
 const canvas = document.querySelector('[data-wrapped-foxes]');
 if (!canvas) return;
 const slide = canvas.closest('.gh-story-slide');
 const context = canvas.getContext('2d');
 if (!context) return;
 const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
 let width = 0, height = 0, frame = null, last = null, elapsed = 0, ready = false, wasActive = false;
 const foxes = Array.from({length:25}, (_,index) => ({
  fraction: index/25, lane:index%3, scale:1.05+(index%5)*.12,
  delay:index===24 ? 1.5 : index*.04, duration:index===24 ? 3.7 : 3.3+(index%4)*.15, hop:[8,12,18,24][index%4],
  period:1.8+(index%6)*.24, phase:index*.29
 }));
 const load = path => new Promise((resolve,reject) => {
  const img = new Image();img.onload = () => resolve(img);img.onerror = reject;img.src = path;
 });
 let running = [], jumping = [];
 const draw = () => {
  context.clearRect(0,0,width,height);
  context.imageSmoothingEnabled = false;
  foxes.forEach((fox,index) => {
   if (reduced.matches && index>=4) return;
   const progress=(elapsed-fox.delay)/fox.duration;
   if (!reduced.matches && (progress<0 || progress>=1)) return;
   const x = reduced.matches ? (index+.5)*width/4-20 : progress*(width+120)-60;
   const phase = (elapsed+fox.phase)%fox.period;
   const inJump = !reduced.matches && phase < .55;
   const hop = inJump ? Math.sin(phase/.55*Math.PI)*fox.hop : 0;
   const size = 32*fox.scale;
   const ground = 8+fox.lane*Math.min(16,Math.max(0,(height-82)/2));
   const y = height-ground-size-hop;
   const sprite = inJump ? jumping[phase<.275?0:1] : running[Math.floor((elapsed+fox.phase)*12)%running.length];
   context.globalAlpha = fox.lane===2 ? .8 : 1;
   context.drawImage(sprite,x,y,33*fox.scale,size);
  });
  context.globalAlpha = 1;
 };
 const active = () => ready && slide.classList.contains('is-active') && !document.hidden;
 const tick = now => {
  frame = null;
  if (!active() || reduced.matches) {last=null;return;}
  elapsed += last===null ? 0 : Math.min(.04,(now-last)/1000);
  last = now;draw();
  if (elapsed<5.25) frame=requestAnimationFrame(tick);else last=null;
 };
 const sync = () => {
  if (frame!==null) {cancelAnimationFrame(frame);frame=null;}
  last=null;
  const nowActive=active();
  if (nowActive && !wasActive) elapsed=0;
  wasActive=nowActive;
  if (!nowActive) {context.clearRect(0,0,width,height);return;}
  draw();
  if (!reduced.matches && elapsed<5.25) frame=requestAnimationFrame(tick);
 };
 const resize = () => {
  const bounds=canvas.getBoundingClientRect();width=bounds.width;height=bounds.height;
  const ratio=Math.min(2,window.devicePixelRatio||1);
  canvas.width=Math.round(width*ratio);canvas.height=Math.round(height*ratio);
  context.setTransform(ratio,0,0,ratio,0,0);
  if(ready && active()) draw();
 };
 new ResizeObserver(resize).observe(canvas);
 new MutationObserver(sync).observe(slide,{attributes:true,attributeFilter:['class']});
 document.addEventListener('visibilitychange',sync);
 reduced.addEventListener('change',sync);
 Promise.all([
  Promise.all(Array.from({length:6},(_,i)=>load('/foxy-npc/sprites/player-run-'+(i+1)+'.png'))),
  Promise.all(Array.from({length:2},(_,i)=>load('/foxy-npc/sprites/player-jump-'+(i+1)+'.png')))
 ]).then(images=>{[running,jumping]=images;ready=true;resize();sync();}).catch(()=>{canvas.hidden=true;});
})();
</script>
