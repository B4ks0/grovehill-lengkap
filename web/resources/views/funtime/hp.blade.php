<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex">
<meta name="theme-color" content="#14213d">
<title>Funtime · Panel HP</title>
<style>
:root{--ink:#14213d;--paper:#fff8ec;--card:#fffdf8;--accent:#ff5d3a;--accent2:#2bb3a3;--gold:#ffc53d;--muted:#5c6680;--good:#1f9d55;--bad:#d64545}
*{box-sizing:border-box;-webkit-tap-highlight-color:transparent}html,body{margin:0}
body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:var(--ink);background:var(--paper);min-height:100vh;padding-bottom:env(safe-area-inset-bottom)}
header{position:sticky;top:0;z-index:5;display:flex;align-items:center;gap:8px;padding:10px 14px;background:var(--ink);color:#fff}
header .brand{font-weight:900;font-size:20px;margin-right:auto}header .brand b{color:var(--accent)}
.badge{font-size:12px;font-weight:800;padding:4px 9px;border-radius:999px;background:#ffffff22}.badge.role{background:var(--gold);color:var(--ink)}
.conn{font-size:13px;font-weight:800;padding:6px 14px;text-align:center}.conn.ok{background:#d9f7e5;color:#11643a}.conn.bad{background:#ffe0e0;color:#9b1c1c}
main{padding:14px;max-width:560px;margin:0 auto}
h1{font-size:24px;margin:6px 0 4px;line-height:1.2}h1 span{color:var(--accent)}.muted{color:var(--muted)}
button{font:inherit;font-weight:900;border:2.5px solid var(--ink);border-radius:16px;background:var(--card);color:var(--ink);padding:14px;box-shadow:0 4px 0 var(--ink);width:100%;cursor:pointer;touch-action:manipulation}
button:active{transform:translateY(3px);box-shadow:0 1px 0 var(--ink)}button:disabled{opacity:.4}
button.go{background:var(--accent);color:#fff}button.teal{background:var(--accent2);color:#fff}
.stack{display:grid;gap:10px;margin:12px 0}.two{display:grid;grid-template-columns:1fr 1fr;gap:10px}.three{display:grid;grid-template-columns:repeat(3,1fr);gap:8px}
.names{display:grid;grid-template-columns:1fr 1fr;gap:8px}.names button{text-align:left;padding:10px 12px;font-size:15px;display:flex;align-items:center;gap:8px}
.sw{display:inline-block;vertical-align:-3px;flex:none;width:16px;height:16px;border-radius:5px;border:2px solid var(--ink)}
.box{background:var(--card);border:2.5px solid var(--ink);border-radius:18px;padding:12px;margin:10px 0}
.answer{display:flex;gap:12px;align-items:center}.answer img{width:96px;height:72px;object-fit:cover;border-radius:10px;border:2px solid var(--ink);flex:none;background:#ddd}
.answer .a{font-size:28px;font-weight:900;line-height:1.1}.answer .alt{font-size:13px;color:var(--muted);font-weight:700}
.lvl{display:inline-block;font-size:12px;font-weight:900;padding:2px 8px;border-radius:999px;background:#eee;margin-bottom:4px}.l1,.l2{background:#d9f7e5;color:#11643a}.l3{background:#fff1c2;color:#7a5600}.l4,.l5{background:#ffe0e0;color:#9b1c1c}.l6,.l7,.l8,.l9,.l10{background:#3a0d0d;color:#ffd2d2}
.clocks{display:grid;grid-template-columns:1fr 1fr;gap:8px}.ck{border:2.5px solid var(--ink);border-radius:16px;padding:8px 10px;text-align:center;opacity:.6}.ck.on{opacity:1;box-shadow:0 0 0 4px var(--gold)}
.ck .n{font-weight:900;font-size:15px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}.ck .t{font:900 34px/1.1 ui-monospace,Menlo,monospace}.ck .turn{font-size:11px;font-weight:900;letter-spacing:1px;min-height:14px}
.ck .adj{display:grid;grid-template-columns:1fr 1fr;gap:6px;margin-top:6px}.ck .adj button{padding:6px;font-size:13px;box-shadow:0 2px 0 var(--ink)}
.big{font-size:26px;padding:22px}.judge{display:grid;grid-template-columns:1fr 1fr;gap:10px}.judge .ok{grid-column:1/-1;background:var(--good);color:#fff;font-size:34px;padding:28px}.judge .pass{grid-column:1/-1;background:var(--gold)}
.state{font-weight:900;text-align:center;padding:8px;border-radius:12px;background:#fff1c2;margin-top:8px}
details{margin-top:14px}summary{font-weight:900;cursor:pointer;padding:6px 0}
ol.rank{padding-left:22px}ol.rank li{font-weight:800;margin:6px 0}
.err{color:var(--bad);font-weight:800;text-align:center}
/* tanpa scroll: panel selalu pas tinggi layar HP */
html,body{height:100%;overflow:hidden;overscroll-behavior:none}
body{display:flex;flex-direction:column;min-height:0;height:100dvh}
header,.conn{flex:none}
main{flex:1;min-height:0;width:100%;overflow:hidden;display:flex;flex-direction:column;padding:10px 12px}
h1{font-size:21px;margin:2px 0}
.dv{display:flex;flex-direction:column;gap:8px;flex:1;min-height:0}
.dv .box{margin:0;padding:8px 10px}.answer img{width:76px;height:57px}.answer .a{font-size:24px}
.dv .clocks .ck{padding:5px 6px}.ck .t{font-size:28px}
.dv .judge{flex:1;min-height:0;display:grid;grid-template-rows:minmax(64px,1.6fr) minmax(48px,1fr);gap:8px;margin:0}
.dv .judge .ok{font-size:30px;padding:6px}.dv .judge .pass{font-size:20px;padding:6px;background:#c81e1e;color:#fff}
.dv .tools{display:grid;grid-template-columns:1fr 1fr 1fr;gap:8px}.dv .tools button{padding:10px 4px;font-size:14px}
.hint{font-size:12px;margin:0}
.names{grid-template-columns:repeat(3,1fr);gap:6px}.names button{flex-direction:column;justify-content:center;text-align:center;padding:6px 4px;font-size:12.5px;gap:2px;line-height:1.15}
.sheet{position:fixed;inset:0;z-index:20;background:var(--paper);display:flex;flex-direction:column;gap:10px;padding:14px;overflow:hidden}
.sheet h2{margin:0;font-size:20px}.sheet .row2{display:grid;grid-template-columns:1fr 1fr;gap:8px}.sheet button{padding:12px 6px}
</style>
</head>
<body>
<header><div class="brand">Fun<b>time</b></div><span class="badge role" id="role">…</span><span class="badge">{{ $code }}</span></header>
<div class="conn" id="conn">Menghubungkan…</div>
<main id="app"></main>
<script>
(()=>{
const DATA={{ Illuminate\Support\Js::from($funtimeData) }}, CODE={{ Illuminate\Support\Js::from($code) }};
const CATS=Object.fromEntries(DATA.map(c=>[c.key,c]));
const K=new URLSearchParams(location.search).get('k')||'';
const LV=['','Sangat mudah','Mudah','Sedang','Agak susah','Susah','Sangat susah','Ahli','Super ahli','Master','Legenda'];
const app=document.querySelector('#app');
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
let sheet=false,lockUntil=0,waitItem=null,S=null,V=null,role=null,pushed=0,offset=0,layarAgo=null,busy=false,fails=0,lastHtmlKey='';
const sNow=()=>Date.now()+offset;
const P=id=>S.players.find(p=>p.id===id);
const sw=p=>`<span class="sw" style="background:${p.color}"></span>`;
async function poll(){if(busy)return;busy=true;
 try{const r=await fetch(`/funtime/sesi/${CODE}/lihat?k=${encodeURIComponent(K)}&v=${V??''}`,{headers:{Accept:'application/json'},cache:'no-store'});
  if(r.status===403||r.status===404){const j=await r.json().catch(()=>({}));fatal(j.message||'Tautan tidak valid atau sesi sudah berakhir.');return}
  const j=await r.json();fails=0;offset=j.now-Date.now();layarAgo=j.layar;role=j.role;
  if('state' in j){S=j.state;V=j.v;pushed=j.pushed;const key=JSON.stringify(S&&S.duel?{...S,duel:{...S.duel,clk:null}}:S);if(key!==lastHtmlKey){lastHtmlKey=key;render()}else tickClocks()}conn()}
 catch(e){fails++;conn()}finally{busy=false}}
function fatal(msg){clearInterval(pt);document.querySelector('#conn').className='conn bad';document.querySelector('#conn').textContent='Terputus';app.innerHTML=`<div class="box"><h1>Sambungan berakhir</h1><p>${esc(msg)}</p><p><a href="/funtime/admin" style="font-weight:900;color:var(--ink)">Masukkan kode lagi →</a></p></div>`}
function conn(){const el=document.querySelector('#conn');document.querySelector('#role').textContent=role==='admin'?'ADMIN':'PENGAWAS';
 if(fails>2){el.className='conn bad';el.textContent='Internet HP terputus, mencoba lagi…'}
 else if(layarAgo===null||layarAgo>5000){el.className='conn bad';el.textContent='Layar tidak merespons. Pastikan halaman Funtime di laptop masih terbuka.'}
 else{el.className='conn ok';el.textContent='✓ Terhubung ke layar'}}
async function cmd(type,arg=null){if(role!=='admin')return;if(['ok','pass','turn'].includes(type)&&S&&S.duel){waitItem=S.duel.item;render();setTimeout(()=>{if(waitItem!==null){waitItem=null;render()}},3000)}if(navigator.vibrate)navigator.vibrate(25);
 lockUntil=Date.now()+450;app.querySelectorAll('[data-c]').forEach(b=>b.disabled=true);setTimeout(render,470);
 try{const r=await fetch(`/funtime/sesi/${CODE}/perintah`,{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json'},body:JSON.stringify({k:K,type,arg,v:V})});if(!r.ok)throw 0}
 catch(e){alert('Perintah gagal terkirim. Periksa internet HP lalu coba lagi.')}
 setTimeout(poll,120)}
function clockOf(id){const d=S.duel;let t=d.clk[id];if(id===d.turn&&!d.paused&&!d.count&&!d.done)t-=(sNow()-pushed)/1000;return Math.max(0,t)}
const fmt=s=>s>=10?Math.ceil(s)+'':s.toFixed(1);
function tickClocks(){if(!S||S.phase!=='duel'||!S.duel)return;[S.duel.a,S.duel.b].forEach(id=>{const el=app.querySelector(`[data-ck="${id}"]`);if(el)el.textContent=fmt(clockOf(id))})}
const ICON={"hewan": "🐾", "buah": "🍎", "sayur": "🥕", "musik": "🎸", "kendaraan": "🚲", "olahraga": "⚽", "tempat": "🗼", "makanan": "🍜", "sekolah": "✏️", "alam": "🌋", "laut": "🐙", "serangga": "🦋", "bunga": "🌻", "dapur": "🍳", "rumah": "🛋️", "pakaian": "👟"};
function vs(){const [x,y]=S.players;return `<p style="font-weight:900;margin:4px 0 10px">${sw(x)} ${esc(x.name)} <span style="color:var(--accent)">vs</span> ${sw(y)} ${esc(y.name)}</p>`}
function render(){
 const A=role==='admin';let h='';
 if(!S||S.phase==='setup'){h=`<h1>Menunggu layar</h1><p class="muted">Di laptop, selesaikan pengaturan (nama pemain dan tema), lalu tekan <b>Lanjut: hubungkan HP admin</b>. Panel ini berubah otomatis.</p>`}
 else if(S.phase==='theme'){h=`<h1>Pilih tema${S.round?` · ronde ${S.round+1}`:''}</h1>${vs()}`+(A?`<div class="names">${DATA.map((c,i)=>`<button data-c="theme" data-a="${i}"><span style="font-size:22px">${ICON[c.key]||'★'}</span><span>${esc(c.name)}</span></button>`).join('')}</div>`:`<p class="muted">Menunggu admin memilih tema.</p>`)}
 else if(S.phase==='intro'){const f=S.players[S.first];
  h=`<p class="muted" style="font-weight:900;margin:0">RONDE ${S.round+1}</p><h1>Tema: <span>${esc(CATS[S.cat]?.name)}</span></h1>${vs()}<p>${S.time} detik per pemain. <b>${esc(f.name)}</b> menjawab duluan.</p>`+
  (A?`<div class="stack"><button class="go big" data-c="go">▶ Mulai duel</button><div class="two"><button data-c="swap">⇄ Tukar yang mulai</button><button data-c="back">Ganti tema</button></div></div>`:'')}
 else if(S.phase==='duel'){const d=S.duel,cat=CATS[d.cat],it=cat.items[d.item],turnP=P(d.turn),pre=d.count>0;if(waitItem!==null&&waitItem!==d.item)waitItem=null;const wt=waitItem===d.item&&!(d.show&&d.show.kind==='pass');
  const ck=id=>{const p=P(id);return `<div class="ck ${d.turn===id?'on':''}" style="background:${p.color}"><div class="turn">${d.turn===id?'▶ GILIRAN':''}</div><div class="n">${esc(p.name)}</div><div class="t" data-ck="${id}">${fmt(clockOf(id))}</div></div>`};
  const st=d.paused?'⏸ Dijeda':pre?'Hitung mundur '+d.count+'…':d.show&&d.show.kind==='pass'?'Pas: jawaban sedang ditampilkan…':d.show&&d.show.kind==='ok'?'✓ Benar, jawaban tampil di layar…':'';
  h=`<div class="dv"><p class="muted" style="font-weight:900;margin:0;font-size:13px">Tema: ${esc(cat.name)} · gambar ke-${d.item+1} · <span class="lvl l${it.lvl}" style="margin:0">${LV[it.lvl]||''}</span></p>
  <div class="box"><div class="answer">${it.img?`<img src="${esc(it.img.thumb)}" alt="">`:''}<div><div class="a">${esc(it.a)}</div>${it.alt&&it.alt.length?`<div class="alt">Juga benar: ${it.alt.map(esc).join(', ')}</div>`:''}</div></div></div>
  <div class="clocks">${ck(d.a)}${ck(d.b)}</div>${st?`<div class="state" style="margin:0">${st}</div>`:''}`+
  (A?`<div class="judge"><button class="ok" data-c="ok" data-a="${d.item}" ${pre||d.paused||wt||d.show?'disabled':''}>${wt||d.show?'⏳ tunggu gambar berikutnya…':'✓ BENAR'}</button><button class="pass" data-c="pass" data-a="${d.item}" ${pre||d.paused||wt||d.show?'disabled':''}>🏳️ PAS</button></div>
  <p class="muted hint">Jawaban salah? Tidak perlu menekan apa pun. Pemain langsung menebak lagi.</p>
  <div class="tools"><button data-c="pause">${d.paused?'▶ Lanjut':'⏸ Jeda'}</button><button data-c="turn" data-a="${d.item}" data-confirm="Pindahkan giliran ke lawan?">⇄ Giliran</button><button data-sheet="1">⚙ Lainnya</button></div>`:'')+`</div>`+
  (A&&sheet?`<div class="sheet" role="dialog" aria-label="Kontrol lainnya"><h2>Kontrol lainnya</h2>${[d.a,d.b].map(id=>`<div><b>${sw(P(id))} ${esc(P(id).name)}</b> · <span data-ck="${id}">${fmt(clockOf(id))}</span> dtk<div class="row2" style="margin-top:6px"><button data-c="minus" data-a="${id}">−5 detik</button><button data-c="plus" data-a="${id}">+5 detik</button></div></div>`).join('')}
  ${[d.a,d.b].map(id=>`<button data-c="win" data-a="${id}" data-confirm="Akhiri duel dan menangkan ${esc(P(id).name)}?">🏆 Menangkan ${esc(P(id).name)}</button>`).join('')}<button class="go" data-close="1" style="margin-top:auto">Tutup</button></div>`:'')}
 else if(S.phase==='result'){const r=S.result,w=P(r.winner),l=P(r.loser);
  h=`<h1>🏆 <span>${esc(w.name)}</span> menang!</h1><p>Waktu ${esc(l.name)} habis. Jawaban terakhir: <b>${esc(r.last)}</b>.</p>`+
  (A?`<div class="stack"><button class="go big" data-c="again">Main lagi (pilih tema)</button></div><p class="muted">Untuk ganti pemain, buka ☰ Menu di pojok layar laptop.</p>`:'')}
 if(!S||S.phase!=='duel')sheet=false;app.innerHTML=h;
 app.querySelectorAll('[data-sheet]').forEach(b=>b.onclick=()=>{sheet=true;render()});app.querySelectorAll('[data-close]').forEach(b=>b.onclick=()=>{sheet=false;render()});
 if(Date.now()<lockUntil)app.querySelectorAll('[data-c]').forEach(b=>b.disabled=true);
 app.querySelectorAll('[data-c]').forEach(b=>b.onclick=()=>{if(b.dataset.confirm&&!confirm(b.dataset.confirm))return;if(b.dataset.c==='win')sheet=false;cmd(b.dataset.c,b.dataset.a!==undefined?+b.dataset.a:null)});
}
const pt=setInterval(poll,300);setInterval(tickClocks,100);poll();
document.addEventListener('visibilitychange',()=>{if(!document.hidden)poll()});
})();
</script>
</body>
</html>
