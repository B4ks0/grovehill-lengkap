<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex">
<meta name="theme-color" content="#14213d">
<title>Kontrol Funtime · Masukkan kode</title>
<style>
:root{--ink:#14213d;--paper:#fff8ec;--card:#fffdf8;--accent:#ff5d3a;--muted:#5c6680;--bad:#d64545}
*{box-sizing:border-box}html,body{margin:0}
body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:var(--ink);background:var(--paper);min-height:100vh}
header{display:flex;align-items:center;padding:12px 16px;background:var(--ink);color:#fff;font-weight:900;font-size:20px}header b{color:var(--accent)}
main{max-width:460px;margin:0 auto;padding:22px 16px}
h1{font-size:26px;margin:4px 0 6px}p{line-height:1.45}.muted{color:var(--muted)}
label{display:block;font-weight:800;margin:18px 0 6px}
input{width:100%;font:900 34px/1 ui-monospace,Menlo,monospace;letter-spacing:8px;text-align:center;text-transform:uppercase;padding:14px 8px;border:3px solid var(--ink);border-radius:16px;background:#fff;color:var(--ink)}
input:focus-visible,button:focus-visible{outline:4px solid #2a54d6;outline-offset:2px}
button{font:inherit;font-weight:900;width:100%;border:2.5px solid var(--ink);border-radius:16px;padding:16px;box-shadow:0 4px 0 var(--ink);cursor:pointer;margin-top:12px;background:var(--card);color:var(--ink)}
button:active{transform:translateY(3px);box-shadow:0 1px 0 var(--ink)}button:disabled{opacity:.5}
button.go{background:var(--accent);color:#fff;font-size:21px}
.err{color:var(--bad);font-weight:800;min-height:1.4em}
.steps{background:var(--card);border:2px solid #e3dccb;border-radius:14px;padding:10px 14px 10px 32px;margin-top:22px}.steps li{margin:4px 0}
html,body{height:100%;overflow:hidden;overscroll-behavior:none}body{display:flex;flex-direction:column;height:100dvh;min-height:0}
header{flex:none}main{flex:1;min-height:0;overflow:hidden;padding:14px 16px;display:flex;flex-direction:column;width:100%}
h1{font-size:23px;margin:0 0 4px}main>p{margin:0;font-size:15px}label{margin:12px 0 6px}input{font-size:30px;padding:10px 8px}
.err{margin:6px 0 0;font-size:14px}button{margin-top:10px;padding:13px}
.steps{margin-top:auto;font-size:13px;padding:8px 12px 8px 28px}
@media(max-height:600px){.steps{display:none}}
</style>
</head>
<body>
<header><span>Fun<b>time</b> · Kontrol</span></header>
<main>
 <h1>Masukkan kode layar</h1>
 <p class="muted">Kode 6 huruf/angka tampil besar di layar proyektor setelah pengaturan permainan selesai.</p>
 <form id="f" autocomplete="off">
  <label for="code">Kode</label>
  <input id="code" name="code" maxlength="6" inputmode="text" autocapitalize="characters" spellcheck="false" value="{{ $prefill }}" placeholder="ABC123" aria-describedby="err">
  <p class="err" id="err" role="alert"></p>
  <button class="go" type="submit" data-role="admin">Masuk sebagai Admin</button>
  <button type="button" data-role="pengawas">Masuk sebagai Pengawas (hanya melihat)</button>
 </form>
 <ol class="steps">
  <li><b>Admin</b> mengendalikan permainan: memilih tema, mulai, <b>Benar</b>, dan <b>Pas</b>. Hanya boleh satu HP admin.</li>
  <li><b>Pengawas</b> hanya melihat jawaban dan waktu, tanpa tombol.</li>
 </ol>
</main>
<script>
(()=>{
const f=document.querySelector('#f'),inp=document.querySelector('#code'),err=document.querySelector('#err');
inp.addEventListener('input',()=>{inp.value=inp.value.toUpperCase().replace(/[^A-Z0-9]/g,'').slice(0,6);err.textContent=''});
async function go(role){const code=inp.value.trim();
 if(!/^[A-Z2-9]{6}$/.test(code)){err.textContent='Kode harus 6 huruf/angka, sama persis dengan yang tampil di layar.';inp.focus();return}
 const bs=f.querySelectorAll('button');bs.forEach(b=>b.disabled=true);err.textContent='Menghubungkan…';
 try{const r=await fetch('/funtime/masuk',{method:'POST',headers:{'Content-Type':'application/json',Accept:'application/json'},body:JSON.stringify({code,role})});
  const j=await r.json().catch(()=>({}));
  if(r.ok&&typeof j.url==='string'){const u=new URL(j.url,location.href);if(u.pathname.startsWith('/funtime/hp/')){location.href=u.pathname+u.search;return}}
  err.textContent=r.status===429?'Terlalu banyak percobaan. Tunggu sebentar lalu coba lagi.':(j.message||'Gagal masuk. Coba lagi.')}
 catch(e){err.textContent='Tidak ada internet. Periksa sambungan HP lalu coba lagi.'}
 bs.forEach(b=>b.disabled=false)}
f.addEventListener('submit',e=>{e.preventDefault();go('admin')});
f.querySelector('[data-role=pengawas]').onclick=()=>go('pengawas');
if(!inp.value)inp.focus();
})();
</script>
</body>
</html>
