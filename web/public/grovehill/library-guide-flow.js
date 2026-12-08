(function(){
 if(window.ghLibraryGuideFlowLoaded){window.ghLibraryGuideFlowMount?.();return;}window.ghLibraryGuideFlowLoaded=true;
 const mounted=new WeakMap();
 function mount(root){
  if(mounted.has(root))return;
  const state=JSON.parse(root.querySelector('[data-guide-state]').textContent),ids=Array.from(root.querySelectorAll('[data-guide-answer]')).map(e=>e.dataset.guideAnswer),english=root.dataset.language==='en';
  const say=(id,en)=>english?en:id,status=root.querySelector('[data-guide-save-status]'),warning=root.querySelector('[data-guide-conflict]');
  const key='gh-guide-draft:'+root.dataset.userId+':'+root.dataset.guideId;
  const local={...state,answers:{...state.answers},completed_step_ids:[...state.completed_step_ids]},pending=new Map();
  let server={...state,answers:{...state.answers}},timer=null,saving=false,blocked=false,retry=0,conflictState=null;
  const getArea=id=>root.querySelector('[data-guide-answer="'+id+'"]');
  function cache(){if(!root.isConnected)return true;try{if(pending.size)localStorage.setItem(key,JSON.stringify({drafts:Array.from(pending.entries()),current:local.current_step_id}));else localStorage.removeItem(key);return true;}catch(e){return false;}}
  function savedStatus(text,error=false){status.textContent=text;status.classList.toggle('gh-guide-state-error',error);status.classList.toggle('gh-guide-state-pending',pending.size>0&&!error);}
  function cleanInput(value){
   let lines=0;
   return value.replace(/\r\n?/g,'\n').replace(/[\u0000-\u0008\u000b\u000c\u000e-\u001f\u007f]/g,'').replace(/[^\S\n]{4,}/g,'   ').replace(/\n(?:[^\S\n]*\n){2,}/g,'\n\n').replace(/\n/g,()=>++lines<50?'\n':' ').slice(0,5000);
  }
  function grow(area){
   const css=getComputedStyle(area),line=parseFloat(css.lineHeight)||parseFloat(css.fontSize)*1.7;
   const padding=parseFloat(css.paddingTop)+parseFloat(css.paddingBottom),border=parseFloat(css.borderTopWidth)+parseFloat(css.borderBottomWidth);
   const previousScroll=area.scrollTop;area.style.height='auto';
   const limit=line*7+padding,content=area.scrollHeight;
   area.style.height=(Math.min(content,limit)+border)+'px';
   area.style.overflowY=content>limit+1?'auto':'hidden';area.scrollTop=previousScroll;
  }
  function render(){
   root.querySelectorAll('[data-guide-answer]').forEach(grow);
   const done=new Set(local.completed_step_ids.filter(id=>String(local.answers[id]??'').trim()));
   if(!ids.includes(String(local.current_step_id)))local.current_step_id=ids[0];
   root.querySelectorAll('[data-guide-step]').forEach(e=>e.hidden=false);
   root.querySelectorAll('[data-guide-source]').forEach(e=>{const value=String(local.answers[e.dataset.guideSource]??'');const text=value.trim()?value:say('Isi jawaban pada bagian sebelumnya; tulisanmu akan muncul di sini.','Answer the previous part; your writing will appear here.');if(e.textContent!==text)e.textContent=text;});
  }
  function queue(id){
   const prev=pending.get(id);pending.set(id,{answer:local.answers[id]??'',completed:local.completed_step_ids.includes(id),baseline:prev?.baseline??server.answers[id]??'',baselineCompleted:prev?.baselineCompleted??server.completed_step_ids.includes(id)});
   const stored=cache();savedStatus(stored?say('Menyimpan…','Saving…'):say('Penyimpanan perangkat tidak tersedia; tunggu konfirmasi server.','Device storage unavailable; wait for server confirmation.'));
   clearTimeout(timer);timer=setTimeout(flush,650);
  }
  function showConflict(remote,definition=false){
   blocked=true;conflictState=remote;warning.hidden=false;
   warning.querySelector('[data-guide-conflict-text]').textContent=definition?say('Panduan diperbarui oleh instruktur. Jawaban yang belum terkirim tetap disimpan di perangkat. Muat ulang untuk melanjutkan.','Your instructor updated the guide. Unsent answers remain on this device. Reload to continue.'):say('Ada jawaban berbeda yang tersimpan dari tab atau perangkat lain. Pilih jawaban yang ingin dilanjutkan.','A different answer was saved from another tab or device. Choose which version to continue.');
   warning.querySelector('[data-guide-keep]').hidden=definition;warning.querySelector('[data-guide-use-server]').hidden=definition;warning.querySelector('[data-guide-reload]').hidden=!definition;
   savedStatus(say('Perlu memilih versi jawaban','Choose an answer version'),true);
  }
  async function flush(){
   clearTimeout(timer);if(saving||blocked||!pending.size||!root.isConnected)return;
   saving=true;const [id,draft]=pending.entries().next().value,submitted={...draft};
   try{
    const response=await fetch(root.dataset.saveUrl,{method:'PUT',credentials:'same-origin',keepalive:true,headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':root.querySelector('[data-guide-csrf]')?.value??document.querySelector('meta[name=csrf-token]')?.content??''},body:JSON.stringify({step_id:Number(id),answer:submitted.answer,completed:submitted.completed,current_step_id:Number(local.current_step_id),version:Number(server.version),definition_version:Number(server.definition_version)})});
    const json=await response.json();
    if(response.status===409){showConflict(json.state,json.error==='definition_changed');return;}
    if(!response.ok){if([401,403,419].includes(response.status)){blocked=true;savedStatus(say('Sesi akun berakhir. Jawaban tetap di perangkat; masuk kembali untuk menyimpan.','Your session ended. Answers remain on this device; sign in again to save.'),true);return;}throw new Error(json.message??'Save failed');}
    server=json.state;local.version=server.version;retry=0;
    const latest=pending.get(id);
    if(latest&&latest.answer===submitted.answer&&latest.completed===submitted.completed)pending.delete(id);
    else if(latest){latest.baseline=submitted.answer;latest.baselineCompleted=submitted.completed;}
    cache();savedStatus(pending.size?say('Menyimpan…','Saving…'):say('Tersimpan','Saved'));
   }catch(error){
    cache();savedStatus(say('Belum tersimpan ke akun · akan dicoba lagi','Not yet saved to your account · retrying'),true);
    retry++;timer=setTimeout(flush,Math.min(30000,2000*retry));
   }finally{saving=false;if(pending.size&&!blocked&&retry===0)timer=setTimeout(flush,50);}
  }
  function applyServer(remote){server=remote;Object.assign(local,{...remote,answers:{...remote.answers},completed_step_ids:[...remote.completed_step_ids]});ids.forEach(id=>getArea(id).value=local.answers[id]??'');pending.clear();cache();warning.hidden=true;blocked=false;render();savedStatus(say('Tersimpan','Saved'));}
  try{
   const cached=JSON.parse(localStorage.getItem(key)||'null');let collision=false;
   if(cached?.drafts){for(const [id,draft] of cached.drafts){if(!ids.includes(id)||typeof draft.answer!=='string')continue;
     const saved=String(server.answers[id]??''),done=server.completed_step_ids.includes(id);
     if(saved===draft.answer&&done===draft.completed)continue;
     if(saved!==draft.baseline||done!==draft.baselineCompleted)collision=true;
     pending.set(id,draft);local.answers[id]=draft.answer;if(draft.completed&&!local.completed_step_ids.includes(id))local.completed_step_ids.push(id);if(!draft.completed)local.completed_step_ids=local.completed_step_ids.filter(x=>x!==id);getArea(id).value=draft.answer;
    }local.current_step_id=cached.current??local.current_step_id;cache();if(collision)showConflict(server);else if(pending.size)timer=setTimeout(flush,100);}
  }catch(e){/* Account data remains available even when device storage is disabled. */}
  root.addEventListener('input',event=>{
   const id=event.target.dataset.guideAnswer;if(!id)return;if(event.isComposing){grow(event.target);return;}
   const raw=event.target.value,clean=cleanInput(raw),cursor=event.target.selectionStart;
   if(clean!==raw){event.target.value=clean;const position=cleanInput(raw.slice(0,cursor)).length;event.target.setSelectionRange(position,position);}
   const note=event.target.closest('[data-guide-step]').querySelector('[data-guide-input-note]');if(note)note.hidden=clean===raw;
   local.current_step_id=id;local.answers[id]=clean;
   if(!event.target.value.trim())local.completed_step_ids=local.completed_step_ids.filter(x=>x!==id);
   event.target.closest('[data-guide-step]').querySelector('[data-guide-step-error]').hidden=true;queue(id);render();
  });
  root.addEventListener('compositionend',event=>{if(event.target.matches('[data-guide-answer]'))event.target.dispatchEvent(new Event('input',{bubbles:true}));});
  root.addEventListener('click',event=>{
   if(event.target.closest('[data-guide-use-server]')){if(conflictState)applyServer(conflictState);return;}
   if(event.target.closest('[data-guide-keep]')){server=conflictState;for(const id of ids){if(pending.has(id))continue;local.answers[id]=server.answers[id]??'';getArea(id).value=local.answers[id];local.completed_step_ids=local.completed_step_ids.filter(x=>x!==id);if(server.completed_step_ids.includes(id))local.completed_step_ids.push(id);}render();for(const [id,draft] of pending){draft.baseline=server.answers[id]??'';draft.baselineCompleted=server.completed_step_ids.includes(id);}blocked=false;warning.hidden=true;cache();flush();return;}
   if(event.target.closest('[data-guide-reload]'))location.reload();
  });
  if(window.ResizeObserver){let previousWidth=root.clientWidth;new ResizeObserver(()=>{const width=root.clientWidth;if(width!==previousWidth){previousWidth=width;root.querySelectorAll('[data-guide-answer]').forEach(grow);}}).observe(root);}
  const body=document.body,main=document.querySelector('body > main'),page=document.scrollingElement||document.documentElement;
  body.classList.add('gh-article-reader');body.classList.remove('gh-reading-down');
  let lastY=Math.max(0,window.scrollY),travel=0,frame=0,nextY=lastY;
  function showControls(){if(!root.isConnected)return;body.classList.remove('gh-reading-down');travel=0;}
  function updateControls(){frame=0;if(!root.isConnected)return;const delta=nextY-lastY;lastY=nextY;if(nextY<=24){showControls();return;}if(!delta)return;if(Math.sign(delta)!==Math.sign(travel))travel=0;travel+=delta;if(Math.abs(travel)<8)return;body.classList.toggle('gh-reading-down',travel>0);travel=0;}
  function onScroll(event){if(!root.isConnected)return;if(event.target!==document&&event.target!==page&&event.target!==main)return;const scroller=event.target===main?main:page,y=event.target===main?main.scrollTop:window.scrollY;nextY=Math.max(0,Math.min(y,scroller.scrollHeight-scroller.clientHeight));if(!frame)frame=requestAnimationFrame(updateControls);}
  function onFocus(event){if(root.isConnected&&event.target.closest('header.gh-nav,.gh-bottom-nav,.gh-guide-back-fab,.gh-guide-print-fab'))showControls();}
  document.addEventListener('scroll',onScroll,{passive:true,capture:true});document.addEventListener('focusin',onFocus);
  const cleanup=new MutationObserver(()=>{if(root.isConnected)return;document.removeEventListener('scroll',onScroll,true);document.removeEventListener('focusin',onFocus);cancelAnimationFrame(frame);if(!document.querySelector('[data-library-guide-flow]'))body.classList.remove('gh-reading-down','gh-article-reader');cleanup.disconnect();});cleanup.observe(document.body,{childList:true,subtree:true});
  mounted.set(root,{flush});render();if(!pending.size)savedStatus(state.updated_at?say('Tersimpan','Saved'):say('Jawaban tersimpan otomatis saat kamu menulis','Answers save automatically as you type'));
 }
 window.ghLibraryGuideFlowMount=()=>document.querySelectorAll('[data-library-guide-flow]').forEach(mount);window.ghLibraryGuideFlowMount();
 new MutationObserver(window.ghLibraryGuideFlowMount).observe(document.body,{childList:true,subtree:true});
 window.addEventListener('online',()=>document.querySelectorAll('[data-library-guide-flow]').forEach(root=>mounted.get(root)?.flush()));
 window.addEventListener('pagehide',()=>document.querySelectorAll('[data-library-guide-flow]').forEach(root=>mounted.get(root)?.flush()));
 document.addEventListener('visibilitychange',()=>{if(document.visibilityState==='hidden')document.querySelectorAll('[data-library-guide-flow]').forEach(root=>mounted.get(root)?.flush());});
})();
