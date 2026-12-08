<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Funtime · Grovehill & Co</title>
<meta name="robots" content="noindex">
<style>
:root{--ink:#14213d;--paper:#fff8ec;--card:#fffdf8;--line:#14213d;--accent:#ff5d3a;--accent2:#2bb3a3;--gold:#ffc53d;--muted:#5c6680}
*{box-sizing:border-box}html,body{margin:0}
body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:var(--ink);background:var(--paper) radial-gradient(#14213d14 1.2px,transparent 1.4px) 0 0/22px 22px;min-height:100vh}
header.top{display:flex;align-items:center;gap:10px;padding:10px 18px;border-bottom:3px solid var(--line);background:var(--card)}
.brand{font-weight:900;font-size:26px;letter-spacing:-.5px;display:flex;align-items:baseline;gap:8px}.brand b{color:var(--accent)}.brand small{font-size:12px;font-weight:700;color:var(--muted);letter-spacing:.5px}
.wrap{max-width:1100px;margin:0 auto;padding:26px 18px 40px}
.hero{text-align:center;margin:10px 0 28px}.hero h1{font-size:clamp(46px,8vw,86px);line-height:.95;margin:0 0 10px;letter-spacing:-2px}.hero h1 span{color:var(--accent)}.hero p{font-size:clamp(17px,2vw,21px);margin:0 auto;max-width:640px;color:var(--muted)}
.games{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:20px}
.game{position:relative;display:flex;flex-direction:column;gap:8px;background:var(--card);border:3px solid var(--line);border-radius:22px;box-shadow:0 7px 0 var(--line);padding:20px;color:inherit;text-decoration:none;transition:transform .1s}
a.game:hover{transform:translateY(-3px);background:#fff3c4}a.game:active{transform:translateY(3px);box-shadow:0 3px 0 var(--line)}
a.game:focus-visible{outline:4px solid #2a54d6;outline-offset:3px}
.game .ic{display:grid;place-items:center;height:110px;border:3px solid var(--line);border-radius:16px;font-size:58px;background:var(--c,#a0e7e5)}
.game h2{margin:6px 0 0;font-size:23px}.game p{margin:0;color:var(--muted);line-height:1.4}
.game .tag{display:inline-block;align-self:flex-start;font-weight:800;font-size:13px;padding:4px 10px;border-radius:999px;border:2px solid var(--line)}
.game .play{margin-top:auto;align-self:flex-start;font-weight:900;background:var(--accent);color:#fff;border:2.5px solid var(--line);border-radius:14px;padding:9px 18px;box-shadow:0 4px 0 var(--line)}
.game.locked{box-shadow:0 7px 0 #9aa1b3;border-color:#9aa1b3;color:#6b7387;background:#f3efe6}
.game.locked .ic{filter:grayscale(1);opacity:.45;border-color:#9aa1b3;background:#e6e1d6}.game.locked h2{color:#4d5569}
.game.locked .lock{position:absolute;top:44px;left:50%;transform:translateX(-50%);font-size:40px}
.game.locked .tag{border-color:#9aa1b3;background:#fff}
footer{text-align:center;color:var(--muted);font-size:14px;padding:0 18px 30px}
/* tanpa scroll: panggung 1600x900 diskalakan pas layar */
html,body{height:100%;overflow:hidden;overscroll-behavior:none}body{min-height:0}
#stage{position:fixed;inset:0;overflow:hidden}
#stage-in{position:absolute;left:50%;top:50%;width:1600px;height:900px;transform:translate(-50%,-50%) scale(var(--s,1));display:flex;flex-direction:column;overflow:hidden}
#stage-in .wrap{flex:1;min-height:0;max-width:none;width:100%;padding:22px 60px 10px;display:flex;flex-direction:column}
.hero{margin:0 0 22px}.hero h1{font-size:84px}.hero p{font-size:21px;max-width:760px}
.games{flex:1;min-height:0;grid-template-columns:repeat(3,1fr);grid-template-rows:1fr 1fr;gap:22px}
.game{padding:16px 20px;gap:6px;min-height:0;overflow:hidden}.game .ic{height:86px;font-size:48px;flex:none}.game h2{font-size:24px;margin:2px 0 0}.game p{font-size:16px}
.game.locked .lock{top:34px}
footer{padding:0 0 14px;flex:none}
</style>
</head>
<body>
<div id="stage"><div id="stage-in">
<header class="top"><div class="brand"><span>Fun<b>time</b></span><small>BY GROVEHILL &amp; CO</small></div></header>
<main class="wrap">
 <section class="hero"><h1>Fun<span>time</span></h1><p>Permainan seru untuk mencairkan suasana pelatihan guru. Pilih jenis permainan di bawah.</p></section>
 <section class="games" aria-label="Jenis permainan">
  <a class="game" href="/funtime/duel-gambar">
   <div class="ic" style="--c:#ffb4a2" aria-hidden="true">🖼️</div>
   <span class="tag" style="background:#c9f7d8">2 pemain · 5–10 menit</span>
   <h2>Duel Tebak Gambar</h2>
   <p>Dua orang adu cepat menebak nama gambar. Jam siapa yang habis duluan, dia kalah.</p>
   <span class="play">Main →</span>
  </a>
@foreach ([
  ['🎭', 'Peragakan Kata', 'Satu orang memperagakan kata tanpa bicara, timnya menebak.'],
  ['🔔', 'Cerdas Cermat Kilat', 'Kuis antar-tim: siapa cepat menekan bel, dia yang menjawab.'],
  ['🔤', 'Susun Kata Acak', 'Huruf diacak di layar, tim berlomba menyusun kata yang benar.'],
  ['✅', 'Benar atau Salah?', 'Pernyataan muncul di layar, semua peserta menebak benar atau salah.'],
  ['🔗', 'Sambung Kata', 'Bergiliran menyambung kata dari huruf terakhir kata sebelumnya.'],
] as [$ic, $judul, $isi])
  <div class="game locked" aria-disabled="true">
   <div class="ic" aria-hidden="true">{{ $ic }}</div><span class="lock" aria-hidden="true">🔒</span>
   <span class="tag">Segera hadir</span>
   <h2>{{ $judul }}</h2>
   <p>{{ $isi }}</p>
  </div>
@endforeach
 </section>
</main>
<footer>Foto permainan dari Unsplash. Data permainan hanya tersimpan di browser perangkat ini.</footer>
</div></div>
<script>(()=>{const f=()=>document.documentElement.style.setProperty('--s',Math.min(innerWidth/1600,innerHeight/900));f();addEventListener('resize',f)})();</script>
</body>
</html>
