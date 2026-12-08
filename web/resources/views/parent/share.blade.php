<style>
.gh-wrapped-share-button{display:inline-flex;align-items:center;justify-content:center;gap:8px;margin-top:20px;padding:11px 18px;border:1px solid var(--gh-green);border-radius:999px;background:var(--gh-green);color:white;font:800 14px Nunito,sans-serif;cursor:pointer}.gh-wrapped-share-button:disabled{opacity:.6;cursor:wait}
.gh-share-preview{border:0;border-radius:24px;padding:20px;width:min(420px,calc(100vw - 28px));max-height:90svh;overflow:auto;background:white;color:var(--gh-ink);box-shadow:0 20px 80px #0003}.gh-share-preview::backdrop{background:#0008}.gh-share-preview h2{font:700 20px Fredoka,sans-serif;margin:0}.gh-share-preview img{display:block;width:100%;max-height:48svh;object-fit:contain;margin:16px 0;border-radius:12px;background:var(--gh-cream)}.gh-share-preview-actions{display:flex;gap:8px;flex-wrap:wrap}.gh-share-preview-actions button,.gh-share-preview-close{font:800 13px Nunito,sans-serif;border-radius:999px;padding:10px 16px;border:1px solid var(--gh-line);background:white;color:var(--gh-green-dark);cursor:pointer}.gh-share-preview-actions [data-wrapped-share-send]{background:var(--gh-green);color:white;border-color:var(--gh-green)}.gh-share-preview [hidden]{display:none!important}.gh-share-message{margin:12px 0 0;font:600 12px/1.6 Nunito,sans-serif;color:var(--gh-muted)}
</style>
<dialog class="gh-share-preview" data-wrapped-share-preview aria-labelledby="gh-share-preview-title">
<div style="display:flex;justify-content:space-between;align-items:center;gap:12px"><h2 id="gh-share-preview-title">Bagikan rekap</h2><button type="button" class="gh-share-preview-close" data-wrapped-share-close aria-label="Tutup pratinjau">×</button></div>
<img data-wrapped-share-image alt="Gambar rekap perkembangan belajar">
<div class="gh-share-preview-actions"><button type="button" data-wrapped-share-send hidden>Bagikan gambar</button><button type="button" data-wrapped-share-download>Simpan gambar</button></div>
<p class="gh-share-message" data-wrapped-share-message role="status" aria-live="polite"></p>
</dialog>
<script>
(() => {
 const button=document.querySelector('[data-wrapped-share]'),target=document.querySelector('[data-wrapped-share-slide]'),preview=document.querySelector('[data-wrapped-share-preview]');
 if(!button||!target||!preview)return;
 const image=preview.querySelector('[data-wrapped-share-image]'),send=preview.querySelector('[data-wrapped-share-send]'),message=preview.querySelector('[data-wrapped-share-message]');
 let loader,file,objectUrl;
 function library(){
  if(window.html2canvas)return Promise.resolve(window.html2canvas);
  if(!loader)loader=new Promise((resolve,reject)=>{
   const script=document.createElement('script');script.src='/vendor/html2canvas-1.4.1.min.js';
   script.onload=()=>window.html2canvas?resolve(window.html2canvas):reject(new Error('load'));
   script.onerror=()=>{script.remove();loader=null;reject(new Error('load'));};document.head.appendChild(script);
  });return loader;
 }
 // Draw the export stamp as one image. DOM screenshot font baselines can
 // shift independently of its frame; canvas keeps both in the same coordinates.
 function stampImage(){
  const stamp=target.querySelector('.gh-rating-stamp');if(!stamp)return null;
  const style=getComputedStyle(stamp),width=stamp.offsetWidth,height=stamp.offsetHeight;
  if(!width||!height)return null;
  const canvas=document.createElement('canvas');canvas.width=Math.ceil(width*3);canvas.height=Math.ceil(height*3);
  const ctx=canvas.getContext('2d');ctx.scale(3,3);
  function frame(x,y,w,h,r){ctx.beginPath();ctx.moveTo(x+r,y);ctx.lineTo(x+w-r,y);ctx.quadraticCurveTo(x+w,y,x+w,y+r);ctx.lineTo(x+w,y+h-r);ctx.quadraticCurveTo(x+w,y+h,x+w-r,y+h);ctx.lineTo(x+r,y+h);ctx.quadraticCurveTo(x,y+h,x,y+h-r);ctx.lineTo(x,y+r);ctx.quadraticCurveTo(x,y,x+r,y);ctx.closePath();ctx.stroke();}
  ctx.strokeStyle='#c2982d';ctx.lineWidth=2;frame(1,1,width-2,height-2,4);
  ctx.lineWidth=1;frame(6,6,width-12,height-12,2);
  const text=stamp.textContent.trim().toLocaleUpperCase(),letters=Array.from(text),spacing=parseFloat(style.letterSpacing)||0;
  let size=parseFloat(style.fontSize);const font=()=>{ctx.font=style.fontWeight+' '+size+'px '+style.fontFamily;};font();
  const textWidth=()=>letters.reduce((sum,ch)=>sum+ctx.measureText(ch).width,0)+Math.max(0,letters.length-1)*spacing;
  if(textWidth()>width-20){const gaps=Math.max(0,letters.length-1)*spacing;size*=Math.max(.1,(width-20-gaps)/(textWidth()-gaps));font();}
  const metrics=ctx.measureText(text),ascent=metrics.actualBoundingBoxAscent||size*.75,descent=metrics.actualBoundingBoxDescent||0;
  const baseline=(height+ascent-descent)/2;let x=(width-textWidth())/2;
  ctx.fillStyle='#a47614';ctx.textBaseline='alphabetic';
  letters.forEach(ch=>{ctx.fillText(ch,x,baseline);x+=ctx.measureText(ch).width+spacing;});
  return {src:canvas.toDataURL('image/png'),width,height};
 }
 button.addEventListener('click',async()=>{
  if(button.disabled)return;button.disabled=true;const label=button.querySelector('span');label.textContent='Menyiapkan gambar…';
  try{
   const render=await library();if(document.fonts?.ready)await document.fonts.ready;
   const stampExport=stampImage();
   const rect=target.getBoundingClientRect(),height=Math.max(target.clientHeight,target.scrollHeight)+36;
   let background=getComputedStyle(target).backgroundColor;if(background==='rgba(0, 0, 0, 0)')background='#fff8e7';
   const canvas=await render(target,{backgroundColor:background,scale:Math.min(2,2160/Math.max(rect.width,height)),width:rect.width,height,logging:false,useCORS:true,onclone:doc=>{
    const slide=doc.querySelector('[data-wrapped-share-slide]'),wrapper=doc.createElement('div');wrapper.className='gh-story';
    wrapper.style.cssText='display:block;position:absolute;inset:auto;top:0;left:0;margin:0;border:0;padding:0;width:'+rect.width+'px;height:'+height+'px;max-width:none;max-height:none;overflow:visible;background:'+background;
    doc.body.appendChild(wrapper);wrapper.appendChild(slide);
    slide.style.cssText+=';position:relative;inset:auto;transform:none;transition:none;animation:none;display:block;opacity:1;visibility:visible;overflow:visible;width:'+rect.width+'px;height:'+height+'px;max-height:none;';
    slide.removeAttribute('inert');slide.querySelectorAll('[data-html2canvas-ignore]').forEach(el=>el.remove());
    slide.querySelectorAll('*').forEach(el=>{el.style.animation='none';el.style.transition='none';});
    if(stampExport){
     const stamp=slide.querySelector('.gh-rating-stamp'),img=doc.createElement('img');img.src=stampExport.src;img.alt=stamp.textContent.trim();
     img.style.cssText='display:block;flex:none;width:'+stampExport.width+'px;height:'+stampExport.height+'px;max-width:none;margin:0;padding:0;border:0;background:transparent;transform:rotate(-6deg);';stamp.replaceWith(img);
    }
    const brand=doc.createElement('p');brand.textContent='Grovehill & Co · '+button.dataset.period;brand.style.cssText='margin:22px 0 0;font:700 12px Nunito,sans-serif;color:#4b5563;';slide.querySelector('.gh-story-content').appendChild(brand);slide.scrollTop=0;
   }});
   const blob=await new Promise(resolve=>canvas.toBlob(resolve,'image/png'));if(!blob)throw new Error('image');
   image.hidden=false;preview.querySelector('[data-wrapped-share-download]').disabled=false;
   file=new File([blob],button.dataset.filename,{type:'image/png'});if(objectUrl)URL.revokeObjectURL(objectUrl);objectUrl=URL.createObjectURL(blob);image.src=objectUrl;
   let supported=false;try{supported=!!(navigator.share&&navigator.canShare?.({files:[file]}));}catch(_){}
   send.hidden=!supported;message.textContent=supported?'Pilih aplikasi tujuan, atau simpan gambarnya.':'Simpan gambar ini, lalu kirim melalui WhatsApp, Instagram, Facebook, atau aplikasi pilihanmu.';preview.showModal();
  }catch(_){message.textContent='Gambar belum berhasil dibuat. Tutup pratinjau lalu coba lagi.';image.removeAttribute('src');image.hidden=true;file=null;send.hidden=true;preview.querySelector('[data-wrapped-share-download]').disabled=true;preview.showModal();}
  finally{button.disabled=false;label.textContent='Bagikan';}
 });
 send.addEventListener('click',async()=>{if(!file||send.disabled)return;send.disabled=true;try{await navigator.share({files:[file],title:'Rekap perkembangan belajar'});}catch(error){if(error.name!=='AbortError')message.textContent='Berbagi belum tersedia. Simpan gambar, lalu kirim melalui aplikasi pilihanmu.';}finally{send.disabled=false;}});
 preview.querySelector('[data-wrapped-share-download]').addEventListener('click',()=>{if(!file||!objectUrl)return;const link=document.createElement('a');link.href=objectUrl;link.download=file.name;document.body.appendChild(link);link.click();link.remove();});
 preview.querySelector('[data-wrapped-share-close]').addEventListener('click',()=>preview.close());
 preview.addEventListener('close',()=>{image.removeAttribute('src');if(objectUrl)URL.revokeObjectURL(objectUrl);objectUrl=null;file=null;});
})();
</script>
