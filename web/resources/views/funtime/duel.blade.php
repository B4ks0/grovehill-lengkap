<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Duel Tebak Gambar · Funtime</title>
<meta name="robots" content="noindex">
<style>
:root{--ink:#14213d;--paper:#fff8ec;--card:#fffdf8;--line:#14213d;--accent:#ff5d3a;--accent2:#2bb3a3;--gold:#ffc53d;--muted:#5c6680;--good:#1f9d55;--bad:#d64545}
*{box-sizing:border-box}html,body{margin:0;height:100%}
body{font-family:system-ui,-apple-system,"Segoe UI",Roboto,sans-serif;color:var(--ink);background:var(--paper) radial-gradient(#14213d14 1.2px,transparent 1.4px) 0 0/22px 22px;display:flex;flex-direction:column;min-height:100vh}
button{font:inherit;font-weight:800;cursor:pointer;border:2.5px solid var(--line);border-radius:14px;background:var(--accent);color:#fff;padding:10px 18px;box-shadow:0 4px 0 var(--line);transition:transform .08s}
button:active{transform:translateY(3px);box-shadow:0 1px 0 var(--line)}button.soft{background:var(--card);color:var(--ink)}button.teal{background:var(--accent2)}button:disabled{opacity:.45;cursor:not-allowed}
button:focus-visible,input:focus-visible,select:focus-visible,textarea:focus-visible{outline:4px solid #2a54d6;outline-offset:2px}
input,select,textarea{font:inherit;border:2px solid #b9bfd0;border-radius:10px;padding:9px 11px;background:#fff;color:var(--ink)}
header.top{display:flex;align-items:center;gap:10px;padding:10px 18px;border-bottom:3px solid var(--line);background:var(--card)}
.brand{font-weight:900;font-size:26px;letter-spacing:-.5px;margin-right:auto;display:flex;align-items:baseline;gap:8px}.brand b{color:var(--accent)}.brand small{font-size:12px;font-weight:700;color:var(--muted);letter-spacing:.5px}
header.top button{padding:6px 12px;font-size:14px;box-shadow:0 3px 0 var(--line)}
main{flex:1;display:flex;flex-direction:column;min-height:0}
.wrap{max-width:1100px;width:100%;margin:0 auto;padding:22px 18px}
.card{background:var(--card);border:3px solid var(--line);border-radius:22px;box-shadow:0 7px 0 var(--line);padding:22px;margin-bottom:22px}
.card h2{margin:0 0 12px;font-size:24px}.muted{color:var(--muted)}
.hero{display:grid;grid-template-columns:1.2fr 1fr;gap:20px;align-items:center}.hero h1{font-size:clamp(44px,8vw,84px);line-height:.95;margin:0 0 10px;letter-spacing:-2px}.hero h1 span{color:var(--accent)}
.hero p{font-size:18px;margin:0 0 6px}
.rules{display:grid;grid-template-columns:repeat(4,1fr);gap:12px}.rules div{background:#fff;border:2px solid #e3dccb;border-radius:16px;padding:12px}.rules b{display:block;margin-bottom:4px}.rules em{font-style:normal;display:inline-grid;place-items:center;width:28px;height:28px;border-radius:50%;background:var(--accent);color:#fff;font-weight:900;margin-bottom:6px}
.setup-grid{display:grid;grid-template-columns:1fr 1fr;gap:20px}.setup-grid label{display:block;font-weight:800;margin:0 0 6px}
textarea#names{width:100%;min-height:230px;resize:vertical;line-height:1.5}
.row{display:flex;flex-wrap:wrap;gap:8px;align-items:center}.chips label{display:inline-flex;align-items:center;gap:6px;padding:7px 12px;border:2px solid #d9d2c0;border-radius:999px;background:#fff;font-weight:700;cursor:pointer;margin:0}.chips input{margin:0}
.assign{max-height:320px;overflow:auto;border:2px solid #e3dccb;border-radius:14px;background:#fff}.assign table{width:100%;border-collapse:collapse}.assign td{padding:6px 10px;border-bottom:1px solid #eee5d3}.assign select{width:100%;padding:6px}
.swatch{display:inline-block;width:14px;height:14px;border-radius:4px;border:2px solid var(--line);vertical-align:-2px;margin-right:6px}
.err{color:var(--bad);font-weight:800}
.three-col{grid-template-columns:repeat(3,1fr)}.vsart{display:flex;align-items:center;justify-content:center;gap:14px}.vsart span{display:grid;place-items:center;width:120px;height:150px;border:3px solid var(--line);border-radius:20px;font:900 64px/1 system-ui;box-shadow:0 6px 0 var(--line)}.vsart b{font:900 40px/1 system-ui;color:var(--accent)}
.vsline{display:flex;justify-content:center;align-items:center;gap:12px;flex-wrap:wrap}.vsline span{border:3px solid var(--line);border-radius:14px;padding:8px 18px;font-weight:900;font-size:clamp(18px,2.4vw,28px)}.vsline b{color:var(--accent);font-weight:900;font-size:22px}
.ttl{text-align:center;font-size:clamp(28px,4vw,46px);margin:14px 0 18px}
.themes{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:14px}.theme{display:flex;flex-direction:column;align-items:center;gap:6px;background:var(--card);color:var(--ink);padding:22px 12px;border-radius:20px;box-shadow:0 6px 0 var(--line)}.theme .ic{font-size:46px;line-height:1}.theme b{font-size:20px}.theme small{color:var(--muted);font-weight:700}.theme:hover{background:#fff3c4}
body.aud .theme,body.remote .theme{pointer-events:none}
.brand{text-decoration:none;color:inherit}a.hbtn{font-weight:800;border:2.5px solid var(--line);border-radius:14px;background:var(--card);color:var(--ink);padding:6px 12px;font-size:14px;box-shadow:0 3px 0 var(--line);text-decoration:none}
.slide{max-width:980px}.steps{display:flex;gap:8px;list-style:none;padding:0;margin:0 0 16px;justify-content:center;flex-wrap:wrap;counter-reset:st}.steps li{counter-increment:st;font-weight:800;color:var(--muted);padding:6px 14px;border:2px solid #d9d2c0;border-radius:999px;background:#fff}.steps li::before{content:counter(st)". "}.steps li.cur{background:var(--ink);color:#fff;border-color:var(--ink)}.steps li.done{color:var(--good);border-color:var(--good)}
.gslide{text-align:center;padding:30px 26px;min-height:min(70vh,560px);display:flex;flex-direction:column;align-items:center;justify-content:center;gap:6px}.gslide h1{font-size:clamp(32px,5vw,58px);margin:8px 0 4px;letter-spacing:-1px}.gslide p{font-size:clamp(18px,2.2vw,24px);max-width:720px;margin:0 auto;line-height:1.45}
.gnum{font-weight:800;letter-spacing:1px;text-transform:uppercase;color:var(--muted);font-size:14px}.gart{margin:8px 0}.gvs{display:flex;align-items:center;gap:16px}.gvs span{display:grid;place-items:center;width:110px;height:130px;border:3px solid var(--line);border-radius:20px;font:900 60px/1 system-ui;box-shadow:0 6px 0 var(--line)}.gvs b{font:900 40px/1 system-ui;color:var(--accent)}
.gpic{display:flex;flex-direction:column;align-items:center;justify-content:center;width:220px;height:160px;border:3px solid var(--line);border-radius:20px;background:#a0e7e5;font-size:72px;line-height:1;box-shadow:0 6px 0 var(--line)}.gpic small{font-size:18px;font-weight:900;margin-top:6px;color:var(--ink)}
.dots{display:flex;gap:8px;justify-content:center;margin:18px 0 6px}.dot{width:14px;height:14px;padding:0;border-radius:50%;background:#d9d2c0;box-shadow:none;border:2px solid var(--line)}.dot.on{background:var(--accent);width:34px;border-radius:999px}
.gnav{justify-content:center;margin-top:10px;width:100%}.gnav #gnext{margin-left:auto}.gnav #gprev{margin-right:0}button.lnk{border:none;box-shadow:none;background:none;color:var(--muted);text-decoration:underline;font-weight:700}
.themes.pick{grid-template-columns:repeat(auto-fill,minmax(150px,1fr))}.themes.pick .theme{padding:14px 8px}.themes.pick .ic{font-size:36px}.themes.pick b{font-size:17px;text-align:center}.theme.sel{background:var(--gold);outline:4px solid var(--accent);outline-offset:2px}
/* ---------- duel ---------- */
.duel{flex:1;display:grid;grid-template-columns:1fr minmax(0,2.3fr) 1fr;gap:16px;padding:14px 18px;align-items:stretch;min-height:0}
.pl{display:flex;flex-direction:column;align-items:center;justify-content:center;gap:10px;border:4px solid var(--line);border-radius:22px;background:var(--card);padding:14px;transition:transform .2s,box-shadow .2s;text-align:center}
.pl .who{font-size:clamp(18px,2.6vw,34px);font-weight:900;line-height:1.1}.pl .role{font-size:13px;font-weight:800;text-transform:uppercase;letter-spacing:1px;color:var(--muted)}
.clock{font:900 clamp(44px,7vw,96px)/1 ui-monospace,"SF Mono",Menlo,monospace;letter-spacing:-2px;font-variant-numeric:tabular-nums}
.pl.on{transform:scale(1.04);box-shadow:0 0 0 6px var(--gold),0 8px 0 var(--line)}.pl.off{opacity:.55}.pl.low .clock{color:var(--bad)}
.stage{display:flex;flex-direction:column;gap:10px;min-height:0}.stage .cat{text-align:center;font-weight:900;font-size:clamp(18px,2.3vw,28px)}
.pic{position:relative;flex:1;min-height:240px;border:4px solid var(--line);border-radius:22px;overflow:hidden;background:#222 center/cover no-repeat}
.pic img{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.pic .credit{position:absolute;right:8px;bottom:8px;font-size:11px;background:#000a;color:#fff;padding:3px 7px;border-radius:6px}.pic .credit a{color:#fff}
.pic .ans{position:absolute;left:50%;bottom:18px;transform:translateX(-50%);background:var(--gold);border:3px solid var(--line);border-radius:14px;padding:8px 18px;font-weight:900;font-size:clamp(20px,3vw,36px);white-space:nowrap;box-shadow:0 5px 0 var(--line)}
.pic .ans.pass{background:#fff}.okchip{background:#c9f7d8;border:3px solid var(--line);border-radius:14px;padding:6px 14px;font-weight:900;font-size:clamp(18px,2.4vw,30px);box-shadow:0 4px 0 var(--line)}.pic .ans.bad{background:#ffd0d0;color:var(--bad)}.pic .ans.ok{bottom:auto;top:18px;background:#c9f7d8;font-size:clamp(16px,2.2vw,26px)}.pic .noimg{position:absolute;inset:0;display:grid;place-items:center;color:#fff;font-size:22px;font-weight:800;padding:20px;text-align:center}
.pic .count{position:absolute;inset:0;display:grid;place-items:center;background:var(--accent);color:#fff;font:900 min(30vw,200px)/1 system-ui}
.hostbar{display:flex;gap:10px;flex-wrap:wrap;justify-content:center;align-items:center}.hostbar button{font-size:18px;padding:12px 22px}.hostbar .key{font-size:12px;opacity:.85;display:block;font-weight:700}
.hostans{font-weight:800;color:var(--muted)}.hostans b{color:var(--ink)}
/* ---------- overlays ---------- */
.center{flex:1;display:grid;place-items:center;padding:20px}.big{max-width:860px;width:100%;text-align:center}
.vs{display:grid;grid-template-columns:1fr auto 1fr;gap:14px;align-items:center;margin:18px 0}.vs .pl{min-height:180px}.vs .x{font:900 56px/1 system-ui;color:var(--accent)}
.big h1{font-size:clamp(30px,5vw,58px);margin:.1em 0;letter-spacing:-1px}.big .catbig{display:inline-block;background:var(--gold);border:3px solid var(--line);border-radius:14px;padding:6px 18px;font-weight:900;font-size:clamp(20px,3vw,32px);box-shadow:0 5px 0 var(--line)}
.rank{list-style:none;padding:0;margin:16px auto;max-width:560px;text-align:left}.rank li{display:flex;align-items:center;gap:12px;background:#fff;border:2.5px solid var(--line);border-radius:14px;padding:10px 14px;margin-bottom:8px;font-weight:800;font-size:18px}.rank li b{font-size:22px;width:34px}.rank li span.s{margin-left:auto;color:var(--muted);font-size:15px}
.rank li:first-child{background:var(--gold);font-size:22px}
dialog{border:3px solid var(--line);border-radius:20px;padding:20px;max-width:720px;width:92vw;background:var(--card)}dialog::backdrop{background:#14213d99}
.credits{columns:2;font-size:13px;line-height:1.6}.credits a{color:var(--ink)}
.qrs{display:grid;grid-template-columns:1fr 1fr;gap:14px;margin:10px 0}.qrs>div{display:flex;flex-direction:column;align-items:center;gap:6px;text-align:center;background:#fff;border:2px solid #e3dccb;border-radius:16px;padding:12px}.qr svg{width:200px;height:200px;display:block}.qrs .st{margin:0;font-weight:800;font-size:14px}.on-ok{color:var(--good)}#b-remote.live{background:var(--accent2);color:#fff}
@media(max-width:600px){.qrs{grid-template-columns:1fr}}
#fx{position:fixed;inset:0;pointer-events:none;z-index:50}
body.aud .host,body.remote main .host,[hidden]{display:none!important}
.kbd{display:inline-block;border:1.5px solid currentColor;border-radius:5px;padding:0 5px;font-size:12px;font-weight:800}
@media(max-width:820px){.hero,.setup-grid{grid-template-columns:1fr}.rules,.three-col{grid-template-columns:1fr}.vsart span{width:80px;height:100px;font-size:40px}.duel{grid-template-columns:1fr 1fr}.duel .stage{grid-column:1/-1;order:-1}.credits{columns:1}}
@media(max-width:760px){header.top{flex-wrap:wrap;padding:8px 10px}header.top .brand{width:100%}header.top button,a.hbtn{font-size:13px;padding:5px 9px}.gnav{flex-wrap:wrap}.gnav #gnext{width:100%}}
@media(prefers-reduced-motion:reduce){*{animation:none!important;transition:none!important}}
/* ---------- layar penuh (sejak duel layar penuh) ---------- */
body:not([data-phase=setup]) header.top{display:none}
body:not([data-phase=setup]){overflow:hidden}
.corner{position:fixed;top:10px;right:10px;z-index:40;display:flex;gap:6px;opacity:.25;transition:opacity .2s}.corner:hover,.corner:focus-within{opacity:1}
body[data-phase=setup] .corner{display:none}
.corner button{padding:6px 10px;font-size:14px;box-shadow:0 3px 0 var(--line);background:var(--card);color:var(--ink)}
.full{position:fixed;inset:0;background:#111;overflow:hidden}
.full .bg{position:absolute;inset:0;width:100%;height:100%;object-fit:cover}
.full .noimg{position:absolute;inset:0;display:grid;place-items:center;color:#fff;font-size:28px;font-weight:800;padding:30px;text-align:center}
.full .tinfo{position:absolute;left:14px;top:12px;background:#14213dcc;color:#fff;font-weight:900;font-size:clamp(15px,1.6vw,22px);padding:7px 14px;border-radius:12px}
.full .credit{position:absolute;right:12px;bottom:calc(var(--barh) + 10px);font-size:12px;background:#000a;color:#fff;padding:3px 8px;border-radius:6px}.full .credit a{color:#fff}
.full .count{position:absolute;inset:0;display:grid;place-items:center;background:var(--accent);color:#fff;font:900 min(34vw,260px)/1 system-ui}
.full .veil{position:absolute;inset:0;display:grid;place-items:center;background:#14213dcc;color:#fff;font:900 clamp(40px,7vw,90px)/1.1 system-ui;text-align:center;padding:20px}.full .veil small{display:block;font-size:clamp(16px,2vw,26px);font-weight:700;margin-top:12px}
:root{--barh:clamp(112px,19vh,190px)}
.bar{position:absolute;left:0;right:0;bottom:0;height:var(--barh);display:grid;grid-template-columns:1fr minmax(0,1.5fr) 1fr;background:#14213d;border-top:4px solid #000}
.pp{position:relative;display:flex;flex-direction:column;justify-content:center;padding:6px clamp(10px,2vw,28px);color:var(--ink);overflow:hidden;transition:filter .2s,opacity .2s}
.pp.p1{text-align:right}.pp.off{filter:saturate(.35) brightness(.75)}
.pp.on::after{content:"";position:absolute;inset:0;box-shadow:inset 0 0 0 6px var(--gold);pointer-events:none}
.pp .nm{font-weight:900;font-size:min(2.4vw,3.6vh);line-height:1.15;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.pp .ck{font:900 min(6.4vw,10vh)/1 ui-monospace,"SF Mono",Menlo,monospace;font-variant-numeric:tabular-nums;letter-spacing:-2px}
.pp.low .ck{color:var(--bad)}
.pp .meter{position:absolute;left:0;right:0;bottom:0;height:8px;background:#0003}.pp .meter i{position:absolute;top:0;bottom:0;left:0;background:var(--ink)}.pp.p1 .meter i{left:auto;right:0}
.ansbar{display:grid;place-items:center;text-align:center;padding:8px 12px;background:#fffdf8;color:var(--ink);font-weight:900;font-size:min(4.2vw,7vh);line-height:1.05;border-left:4px solid #000;border-right:4px solid #000}
.ansbar small{display:block;font-size:clamp(13px,1.3vw,18px);font-weight:800;color:var(--muted);letter-spacing:1px;text-transform:uppercase;margin-bottom:4px}
.ansbar.ok{background:#c9f7d8}.ansbar.pass{background:#c81e1e;color:#fff}.ansbar.pass small{color:#ffd2d2}
.full::after{content:"";position:absolute;inset:0;bottom:var(--barh);pointer-events:none;opacity:0;transition:opacity .25s}
.full.passfx::after{opacity:1;background:radial-gradient(ellipse at center,transparent 38%,rgba(200,20,20,.35) 68%,rgba(200,10,10,.85) 100%);box-shadow:inset 0 0 120px 40px rgba(220,20,20,.75);animation:redpulse .9s ease-in-out infinite alternate}
.full.passfx .bar{box-shadow:0 -10px 40px rgba(220,20,20,.8)}
.full.passfx .bg{animation:shake .45s ease-in-out 1}
.full.okfx::after{opacity:1;box-shadow:inset 0 0 90px 24px rgba(40,190,90,.7)}
@keyframes redpulse{from{filter:brightness(.9)}to{filter:brightness(1.25)}}
@keyframes shake{0%,100%{transform:translateX(0)}20%{transform:translateX(-14px)}40%{transform:translateX(12px)}60%{transform:translateX(-8px)}80%{transform:translateX(5px)}}.ansbar.idle{font-size:clamp(20px,2.6vw,38px)}
.ansbar.pop{animation:pop .35s ease-out}@keyframes pop{0%{transform:scale(.85)}60%{transform:scale(1.06)}100%{transform:scale(1)}}
/* ---------- intro / lobi ---------- */
.lobby{position:fixed;inset:0;overflow:auto;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:12px;padding:24px}
.lobby .vs{width:min(900px,100%);margin:6px 0}
.connect{display:grid;grid-template-columns:auto 1fr;gap:22px;align-items:center;background:var(--card);border:3px solid var(--line);border-radius:22px;box-shadow:0 7px 0 var(--line);padding:18px 24px;max-width:900px;width:100%}
.connect .qr svg{width:170px;height:170px;display:block}
.connect h2{margin:0 0 6px;font-size:clamp(20px,2.4vw,30px)}.connect p{margin:4px 0;font-size:clamp(15px,1.7vw,20px)}
.codebig{display:inline-block;font:900 clamp(44px,7vw,84px)/1 ui-monospace,Menlo,monospace;letter-spacing:.12em;background:var(--gold);border:3px solid var(--line);border-radius:16px;padding:8px 18px;margin:6px 0;box-shadow:0 5px 0 var(--line)}
.connect.live{grid-template-columns:1fr;text-align:center;background:#c9f7d8}
.wait{display:inline-flex;gap:8px;align-items:center;font-weight:800;color:var(--muted)}.wait i{width:10px;height:10px;border-radius:50%;background:var(--accent);animation:blink 1s infinite}@keyframes blink{50%{opacity:.2}}
@media(max-width:700px){.connect{grid-template-columns:1fr;text-align:center}.connect .qr{justify-self:center}}
.lobby .catbig{display:inline-block;background:var(--gold);border:3px solid var(--line);border-radius:14px;padding:6px 18px;font-weight:900;font-size:clamp(22px,3.2vw,38px);box-shadow:0 5px 0 var(--line)}
.stack-col{display:grid;gap:10px}.stack-col .hbtn{display:block;padding:10px}
/* ---------- TANPA SCROLL: semua tampilan = panggung 1600x900 yang diskalakan pas layar ---------- */
html,body{height:100%;overflow:hidden!important;overscroll-behavior:none}
body{min-height:0!important;display:block}
#stage{position:fixed;inset:0;overflow:hidden}
#stage-in{position:absolute;left:50%;top:50%;width:1600px;height:900px;transform:translate(-50%,-50%) scale(var(--s,1));display:flex;flex-direction:column;overflow:hidden}
body[data-phase=duel] #stage-in{left:0;top:0;width:100%;height:100%;transform:none}
#stage-in>main{flex:1;min-height:0;position:relative;overflow:hidden}
.lobby{position:absolute;inset:0;overflow:hidden;gap:14px;padding:20px 40px}
.wrap.slide{max-width:none;height:100%;padding:16px 40px 18px;display:flex;flex-direction:column;margin:0}
.wrap.slide .card{margin-bottom:0}
.steps{margin:0 0 14px}
.gslide{flex:1;min-height:0;padding:24px 40px}.gslide h1{font-size:60px}.gslide p{font-size:25px;max-width:1050px}
.gpic{width:240px;height:170px;font-size:80px}.gvs span{width:120px;height:140px}
.cfg{flex:1;min-height:0;display:grid;grid-template-columns:600px 1fr;gap:22px}
.cfg .card{display:flex;flex-direction:column;min-height:0;padding:20px 22px}
.cfg .setup-grid{grid-template-columns:1fr;gap:14px}
.cfg .chips label{padding:8px 14px;font-size:17px}
.themes.pick{grid-template-columns:repeat(4,1fr);grid-auto-rows:1fr;gap:10px;flex:1;min-height:0}
.themes.pick .theme{padding:6px;gap:2px;justify-content:center;box-shadow:0 4px 0 var(--line)}.themes.pick .ic{font-size:30px}.themes.pick b{font-size:16px}.themes.pick small{font-size:12px}
.cfgnav{display:flex;align-items:center;gap:14px;margin-top:14px}.cfgnav .err{margin:0 auto 0 0}
.ttl{font-size:46px}.big h1{font-size:60px}.vsline span{font-size:28px}.pl .who{font-size:36px}
.lobby .catbig{font-size:38px}.codebig{font-size:84px}.connect h2{font-size:30px}.connect p{font-size:20px}
.lobby .themes{grid-template-columns:repeat(8,1fr);gap:10px}.lobby .theme{padding:10px 6px;gap:4px}.lobby .theme .ic{font-size:32px}.lobby .theme b{font-size:15px;text-align:center}
.lobby .vs .pl{min-height:150px}
dialog{max-height:92vh;overflow:hidden}#d-credit{max-width:1100px}.credits{columns:5;font-size:11.5px;line-height:1.45;max-height:62vh;overflow:hidden}
</style>
</head>
<body data-phase="setup">
<div id="stage"><div id="stage-in"><header class="top"><a class="brand" href="/funtime" title="Kembali ke semua permainan"><span>Fun<b>time</b></span><small>DUEL TEBAK GAMBAR</small></a>
<a class="hbtn" href="/funtime">← Semua permainan</a>
<button class="soft" id="b-credit">Kredit foto</button>
<button class="soft" data-fs>Layar penuh</button>
</header>

<main id="app" aria-live="polite"></main></div></div>
<div class="corner" aria-label="Menu layar"><button data-fs title="Layar penuh">⛶</button><button id="b-mute" title="Suara">🔊</button><button id="b-menu" title="Menu layar">☰ Menu</button></div>
<canvas id="fx"></canvas>
<dialog id="d-menu"><h2 style="margin-top:0">Menu layar</h2>
<p class="muted" style="margin-top:0">Layar ini hanya menampilkan permainan. Semua kendali ada di HP admin.</p>
<p id="m-status" style="font-weight:800"></p>
<div class="stack-col">
<button class="soft" id="m-admin">🔁 Ganti HP admin (buat kode baru)</button>
<button class="soft" id="m-setup">✎ Ganti pemain / pengaturan</button>
<button class="soft" id="m-credit">Kredit foto</button>
<a class="hbtn" href="/funtime" style="text-align:center">← Semua permainan</a>
<button onclick="this.closest('dialog').close()">Tutup</button></div></dialog>
<dialog id="d-credit"><h2 style="margin-top:0">Kredit foto</h2><p class="muted">Semua foto dari <a href="https://unsplash.com/?utm_source=grovehill_funtime&amp;utm_medium=referral" target="_blank" rel="noopener">Unsplash</a> dan <a href="https://commons.wikimedia.org/" target="_blank" rel="noopener">Wikimedia Commons</a> (lisensi bebas; nama lisensi tertera di samping nama pemotret). Terima kasih kepada para fotografer:</p><div class="credits" id="credit-list"></div><p><button class="soft" onclick="this.closest('dialog').close()">Tutup</button></p></dialog>
<script>
(()=>{
const DATA={{ Illuminate\Support\Js::from($funtimeData) }};
const CATS=Object.fromEntries(DATA.map(c=>[c.key,c]));
const KEY='funtime-v3';
const COLORS=['#ffb4a2','#a0e7e5','#ffe08a','#c3b1ff','#b5ead7','#ffc6e5','#9ed2ff','#f9d5a7'];
const ICON={"hewan":"🐾","buah":"🍎","sayur":"🥕","musik":"🎸","kendaraan":"🚲","olahraga":"⚽","tempat":"🗼","makanan":"🍜","sekolah":"✏️","alam":"🌋","laut":"🐙","serangga":"🦋","bunga":"🌻","dapur":"🍳","rumah":"🛋️","pakaian":"👟"};
const OK_MS=1300; // lama jawaban benar ditampilkan sebelum giliran pindah
const app=document.querySelector('#app');
const esc=s=>String(s??'').replace(/[&<>"']/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const safeUrl=u=>typeof u==='string'&&u.startsWith('https://')?u:'#';
const big=src=>String(src).replace('w=1200&h=900','w=1920&h=1080');
let S=null;
const fit=()=>document.documentElement.style.setProperty('--s',Math.min(innerWidth/1600,innerHeight/900));fit();addEventListener('resize',fit);
const load=()=>{try{return JSON.parse(localStorage.getItem(KEY))}catch(e){return null}};
const save=()=>{try{localStorage.setItem(KEY,JSON.stringify(S))}catch(e){}};
const P=id=>S.players.find(p=>p.id===id);
// ---------- suara ----------
let ac=null,muted=localStorage.getItem('funtime-mute')==='1';
const beep=(f,d=.12,type='sine',v=.15,when=0)=>{if(muted)return;try{ac=ac||new (window.AudioContext||window.webkitAudioContext)();const o=ac.createOscillator(),g=ac.createGain(),t=ac.currentTime+when;o.type=type;o.frequency.value=f;g.gain.setValueAtTime(v,t);g.gain.exponentialRampToValueAtTime(.001,t+d);o.connect(g).connect(ac.destination);o.start(t);o.stop(t+d)}catch(e){}};
// nada dengan amplop, filter, vibrato & glide (untuk efek suara Benar / Pas)
const LVOPT=[[1,'Mudah'],[3,'Sedang'],[5,'Susah'],[6,'Sangat susah'],[7,'Ahli'],[9,'Master']];
function tone({f,t=0,d=.3,type='sine',v=.15,f2=null,vib=0,lp=0,bell=false}){if(muted)return;try{ac=ac||new (window.AudioContext||window.webkitAudioContext)();if(ac.state==='suspended')ac.resume();
 const t0=ac.currentTime+t,o=ac.createOscillator(),g=ac.createGain();o.type=type;o.frequency.setValueAtTime(f,t0);if(f2)o.frequency.exponentialRampToValueAtTime(f2,t0+d);
 if(vib){const l=ac.createOscillator(),lg=ac.createGain();l.frequency.value=6;lg.gain.value=vib;l.connect(lg).connect(o.frequency);l.start(t0);l.stop(t0+d)}
 if(bell){g.gain.setValueAtTime(v,t0);g.gain.exponentialRampToValueAtTime(.0001,t0+d)}else{g.gain.setValueAtTime(.0001,t0);g.gain.exponentialRampToValueAtTime(v,t0+.03);g.gain.setValueAtTime(v,t0+d*.75);g.gain.exponentialRampToValueAtTime(.0001,t0+d)}
 if(lp){const fl=ac.createBiquadFilter();fl.type='lowpass';fl.frequency.value=lp;o.connect(fl).connect(g)}else o.connect(g);g.connect(ac.destination);o.start(t0);o.stop(t0+d+.05)}catch(e){}}
const sfx={
 // Benar: denting ceria naik (do-mi-sol) + kilau
 ok:()=>{[[1047,0],[1319,.09],[1568,.18],[2093,.27]].forEach(([f,t],i)=>{tone({f,t,d:i===3?.7:.45,type:'triangle',v:.17,bell:true});tone({f:f*2,t,d:.25,type:'sine',v:.04,bell:true})})},
 // Pas: "uh-oh" kaget lalu terompet sedih "wah-wah-wah-waaah"
 pass:()=>{tone({f:494,d:.14,type:'square',v:.09,lp:2200});tone({f:370,t:.15,d:.22,type:'square',v:.09,lp:2200});
  let t=.5;[[311,.28],[294,.28],[277,.28],[262,1.1]].forEach(([f,d],i)=>{tone({f,t,d,type:'sawtooth',v:.17,lp:1000,vib:i===3?7:0,f2:i===3?235:null});t+=d+.03})},tick:()=>beep(1200,.05,'square',.05),lose:()=>{beep(400,.2,'sawtooth',.1);beep(250,.4,'sawtooth',.1,.2)},win:()=>[523,659,784,1046].forEach((f,i)=>beep(f,.25,'triangle',.15,i*.12)),go:()=>beep(880,.3,'triangle',.18),join:()=>{beep(523,.12,'triangle');beep(784,.18,'triangle',.15,.1)}};
// ---------- konfeti ----------
const fx=document.querySelector('#fx'),cx2=fx.getContext('2d');let parts=[];
function confetti(){fx.width=innerWidth;fx.height=innerHeight;for(let i=0;i<160;i++)parts.push({x:Math.random()*fx.width,y:-20-Math.random()*fx.height*.4,vx:(Math.random()-.5)*3,vy:2+Math.random()*4,r:4+Math.random()*5,c:COLORS[i%COLORS.length],a:Math.random()*6});if(parts.length<=160)requestAnimationFrame(fxLoop)}
function fxLoop(){cx2.clearRect(0,0,fx.width,fx.height);parts=parts.filter(p=>p.y<fx.height+20);parts.forEach(p=>{p.x+=p.vx;p.y+=p.vy;p.a+=.1;cx2.fillStyle=p.c;cx2.save();cx2.translate(p.x,p.y);cx2.rotate(p.a);cx2.fillRect(-p.r,-p.r/2,p.r*2,p.r);cx2.restore()});if(parts.length)requestAnimationFrame(fxLoop);else cx2.clearRect(0,0,fx.width,fx.height)}
// ---------- render ----------
function render(){
 document.body.dataset.phase=S?S.phase:'setup';
 if(!S)return renderSetup();
 ensureRemote();
 ({theme:renderTheme,intro:renderIntro,duel:renderDuel,result:renderResult})[S.phase]();
}
let uiStep=0; // 0..GUIDE.length-1 = slide cara main, 'config' = pengaturan
const GUIDE=[
 {ic:'<div class="gvs"><span style="background:#ffb4a2">1</span><b>VS</b><span style="background:#a0e7e5">2</span></div>',t:'Dua pemain, satu duel',p:'Dua orang maju ke depan dan berdiri menghadap layar. Masing-masing punya <b>jam sendiri</b>, misalnya 45 detik. Jam hanya berjalan saat gilirannya.'},
 {ic:'<div class="gpic">🐘<small>✓ Gajah</small></div>',t:'Sebutkan nama gambarnya',p:'Gambar memenuhi layar. Pemain yang sedang <b>giliran</b> menyebutkan namanya. Kalau <b>benar</b>, jawabannya muncul di bar bawah, lalu giliran pindah ke lawan. Kalau <b>salah</b>, tidak terjadi apa-apa: langsung tebak lagi, jam tetap berjalan.'},
 {ic:'<div class="gpic" style="background:#c81e1e;box-shadow:0 6px 0 var(--line),0 0 40px 10px rgba(220,20,20,.55)">🏳️<small style="color:#fff">Pas</small></div>',t:'Pas = menyerah untuk gambar itu',p:'Tidak tahu? Bilang <b>“pas”</b>. Jawabannya tampil 3 atau 5 detik sementara <b>jam tetap berjalan</b>, lalu gambar berikutnya muncul, masih giliran pemain yang sama. Tiap tema punya hingga 100 gambar dalam 10 tingkat; gambar dimulai dari tingkat yang dipilih di pengaturan, makin lama makin susah.'},
 {ic:'<div class="gpic" style="background:#c9f7d8">🏆<small>Menang!</small></div>',t:'Jam habis = kalah',p:'Pemain yang jamnya habis lebih dulu kalah. Lawannya menang.'},
 {ic:'<div class="gpic" style="background:#fff">📱<small>HP admin</small></div>',t:'Admin memegang kendali dari HP',p:'Layar ini <b>hanya menampilkan</b> permainan. Fasilitator membuka <b>grovehill.co.id/funtime/admin</b> di HP, lalu memasukkan <b>kode</b> yang tampil di layar. Setelah terhubung, admin memilih tema dan menekan <b>Mulai</b>. Di HP admin hanya ada tombol <b>✓ Benar</b> dan <b>Pas</b>. Tidak ada tombol “salah”.'},
];
function renderSetup(){
 const saved=load();
 if(uiStep!=='config')renderGuide('');else renderConfig('',saved);
}
function steps(cur){return `<ol class="steps">${['Cara main','Atur permainan','Hubungkan HP admin'].map((t,i)=>`<li class="${i===cur?'cur':i<cur?'done':''}">${t}</li>`).join('')}</ol>`}
function renderGuide(banner){const i=uiStep,g=GUIDE[i],last=i===GUIDE.length-1;
 app.innerHTML=`<div class="wrap slide">${banner}${steps(0)}
 <section class="card gslide"><div class="gnum">Cara main · ${i+1}/${GUIDE.length}</div><div class="gart" aria-hidden="true">${g.ic}</div><h1>${g.t}</h1><p>${g.p}</p>
 <div class="dots">${GUIDE.map((_,j)=>`<button class="dot ${j===i?'on':''}" data-j="${j}" aria-label="Slide ${j+1}"></button>`).join('')}</div>
 <div class="row gnav"><button class="soft" id="gprev" ${i===0?'disabled':''}>← Kembali</button><button class="soft lnk" id="gskip">Langsung atur permainan</button><button id="gnext" style="font-size:20px;padding:14px 26px">${last?'Oke, atur permainan →':'Lanjut →'}</button></div></section></div>`;
 const $=q=>app.querySelector(q);
 $('#gprev').onclick=()=>{uiStep=Math.max(0,i-1);render()};$('#gnext').onclick=()=>{uiStep=last?'config':i+1;render()};$('#gskip').onclick=()=>{uiStep='config';render()};
 app.querySelectorAll('.dot').forEach(d=>d.onclick=()=>{uiStep=+d.dataset.j;render()});$('#gnext').focus();
}
function renderConfig(banner,saved){
 const draft=Object.assign({a:'',b:'',time:45,pen:3,lv:3,cat:null},JSON.parse(localStorage.getItem('funtime-setup2')||'null')||{});
 if(draft.cat&&draft.cat!=='acak'&&!CATS[draft.cat])draft.cat=null;
 app.innerHTML=`<div class="wrap slide">${banner}${steps(1)}
 <div class="cfg"><section class="card"><h2>Siapa yang main?</h2><div class="setup-grid">
 <div><label for="pa"><span class="swatch" style="background:${COLORS[0]}"></span>Pemain 1</label><input id="pa" maxlength="24" value="${esc(draft.a)}" placeholder="Contoh: Bu Rina" style="width:100%;font-size:20px"></div>
 <div><label for="pb"><span class="swatch" style="background:${COLORS[1]}"></span>Pemain 2</label><input id="pb" maxlength="24" value="${esc(draft.b)}" placeholder="Contoh: Pak Budi" style="width:100%;font-size:20px"></div></div>
 <div class="setup-grid" style="margin-top:18px"><div><label>Waktu tiap pemain</label><div class="row chips">${[30,45,60,90].map(t=>`<label><input type="radio" name="time" value="${t}" ${draft.time==t?'checked':''}>${t} detik</label>`).join('')}</div></div>
 <div><label>Lama jawaban tampil saat pas</label><div class="row chips">${[3,5].map(t=>`<label><input type="radio" name="pen" value="${t}" ${draft.pen==t?'checked':''}>${t} detik</label>`).join('')}</div></div></div>
 <div style="margin-top:14px"><label style="font-weight:800">Mulai dari tingkat <span class="muted" style="font-weight:700">(lalu makin susah)</span></label><div class="row chips">${LVOPT.map(([v,t])=>`<label><input type="radio" name="lv" value="${v}" ${draft.lv==v?'checked':''}>${t}</label>`).join('')}</div></div></section>
 <section class="card"><h2 style="margin-bottom:10px">Pilih tema <span class="muted" style="font-size:16px;font-weight:700">· ${DATA.length} tema</span></h2>
 <div class="themes pick">${DATA.map(c=>`<button class="theme ${draft.cat===c.key?'sel':''}" data-k="${c.key}" aria-pressed="${draft.cat===c.key}"><span class="ic">${ICON[c.key]||'★'}</span><b>${esc(c.name)}</b><small>${c.items.length} gambar</small></button>`).join('')}
 <button class="theme ${draft.cat==='acak'?'sel':''}" data-k="acak" aria-pressed="${draft.cat==='acak'}"><span class="ic">🎲</span><b>Acak</b><small>tema dipilih acak</small></button></div></section></div>
 <div class="cfgnav"><button class="soft" id="back">← Cara main</button><p class="err" id="serr" role="alert"></p><button id="start" style="font-size:22px;padding:14px 30px">Lanjut: hubungkan HP admin →</button></div></div>`;
 const $=q=>app.querySelector(q);let cat=draft.cat;
 const persist=()=>localStorage.setItem('funtime-setup2',JSON.stringify({a:$('#pa').value,b:$('#pb').value,time:+app.querySelector('[name=time]:checked').value,pen:+app.querySelector('[name=pen]:checked').value,lv:+app.querySelector('[name=lv]:checked').value,cat}));
 app.querySelectorAll('input').forEach(i=>i.addEventListener('change',persist));
 app.querySelectorAll('.theme').forEach(b=>b.onclick=()=>{cat=b.dataset.k;app.querySelectorAll('.theme').forEach(x=>{x.classList.toggle('sel',x===b);x.setAttribute('aria-pressed',x===b)});$('#serr').textContent='';persist()});
 $('#back').onclick=()=>{persist();uiStep=0;render()};
 $('#start').onclick=()=>{const a=$('#pa').value.trim().slice(0,24),b=$('#pb').value.trim().slice(0,24),err=$('#serr');
  if(!a||!b)return err.textContent='Isi nama kedua pemain.';if(a.toLowerCase()===b.toLowerCase())return err.textContent='Nama kedua pemain harus berbeda.';
  if(!cat)return err.textContent='Pilih satu tema dulu.';
  persist();const key=cat==='acak'?DATA[Math.random()*DATA.length|0].key:cat;
  S={phase:'intro',lv:+app.querySelector('[name=lv]:checked').value,time:+app.querySelector('[name=time]:checked').value,pen:+app.querySelector('[name=pen]:checked').value,players:[{id:0,name:a,color:COLORS[0]},{id:1,name:b,color:COLORS[1]}],first:0,round:0,cat:key,pos:(saved&&saved.pos)||{},duel:null,result:null};
  save();render()};
 $('#pa').onkeydown=e=>{if(e.key==='Enter')$('#pb').focus()};
}
function vsCards(){return `<div class="vs">${S.players.map(p=>`<div class="pl" style="background:${p.color}"><span class="role">${p.id===S.first?'Mulai duluan':'&nbsp;'}</span><span class="who">${esc(p.name)}</span></div>`).join('<div class="x">VS</div>')}</div>`}
function connectBox(nextStep){
 if(!R)return `<div class="connect live"><p class="wait"><i></i> Menyiapkan kode untuk HP admin…</p></div>`;
 if(remoteLive())return `<div class="connect live"><h2>✓ HP admin terhubung</h2><p class="wait"><i></i> ${nextStep}</p></div>`;
 return `<div class="connect"><div class="qr" aria-hidden="true">${R.entry_qr||''}</div><div><h2>Hubungkan HP admin</h2>
 <p>Di HP fasilitator, buka <b>grovehill.co.id/funtime/admin</b><br>(atau pindai QR), lalu masukkan kode:</p><div class="codebig">${esc(R.code)}</div>
 <p class="wait"><i></i> Menunggu HP admin…</p></div></div>`}
function renderIntro(){const cat=CATS[S.cat],first=S.players[S.first];
 app.innerHTML=`<div class="lobby"><p class="muted" style="font-weight:800;letter-spacing:1px;margin:0">RONDE ${S.round+1} · TEMA</p><div class="catbig">${ICON[S.cat]||''} ${esc(cat?.name)}</div>
 ${vsCards()}<p class="muted" style="margin:0">Masing-masing ${S.time} detik. ${esc(first.name)} menjawab lebih dulu.</p>
 ${connectBox('Menunggu admin menekan <b>Mulai duel</b> di HP…')}</div>`}
function renderTheme(){
 app.innerHTML=`<div class="lobby"><div class="vsline">${S.players.map(p=>`<span style="background:${p.color}">${esc(p.name)}</span>`).join('<b>VS</b>')}</div><h1 class="ttl" style="margin:6px 0">Pilih tema · ronde ${S.round+1}</h1>
 <div class="themes" style="width:min(1100px,100%)">${DATA.map(c=>`<div class="theme" style="border:2.5px solid var(--line)"><span class="ic">${ICON[c.key]||'★'}</span><b>${esc(c.name)}</b></div>`).join('')}</div>
 ${connectBox('Admin sedang memilih tema di HP…')}</div>`}
function backToTheme(){if(S.phase!=='intro'&&S.phase!=='result')return;S.phase='theme';S.duel=null;save();render()}
function chooseTheme(i){if(!S||S.phase!=='theme'||!DATA[i])return;S.cat=DATA[i].key;S.phase='intro';save();render()}
function swapFirst(){if(S.phase!=='intro')return;S.first=1-S.first;save();render()}
// mulai dari gambar pertama bertingkat >= S.lv, lalu berurutan makin susah; setelah habis kembali ke awal rentang itu
function nextItem(cat){const its=CATS[cat].items,n=its.length;let s=its.findIndex(it=>(it.lvl||1)>=(S.lv||1));if(s<0)s=0;
 S.pos=S.pos||{};const k=cat+':'+s,i=S.pos[k]||0;S.pos[k]=i+1;const r=s+i%(n-s);preload(cat,r+1);return r}
// unduh dulu hanya 4 gambar berikutnya (bukan semua 100) supaya gambar yang sedang tampil tidak mengantre
const _pre=new Set();function preload(cat,from){const its=CATS[cat].items,n=its.length;if(!n)return;let s=its.findIndex(it=>(it.lvl||1)>=(S.lv||1));if(s<0)s=0;
 if(from==null){const k=cat+':'+s;from=s+((S.pos&&S.pos[k])||0)%(n-s)}
 for(let j=0;j<4;j++){const it=its[s+((from-s+j)%(n-s))];if(it&&it.img){const u=big(it.img.src);if(!_pre.has(u)){_pre.add(u);const im=new Image();im.src=u}}}}
function startDuel(){if(S.phase!=='intro'||!CATS[S.cat])return;const cat=S.cat;preload(cat);S.duel={cat,a:0,b:1,clk:{0:S.time,1:S.time},turn:S.first,item:nextItem(cat),count:3,show:null,showUntil:0,paused:false,last:null,done:false};S.phase='duel';save();render();countdown()}
function countdown(){const d=S.duel;sfx.tick();const t=setInterval(()=>{if(S.duel!==d){clearInterval(t);return}d.count--;if(d.count<=0){clearInterval(t);d.count=0;d.last=performance.now();sfx.go();render();loop()}else{sfx.tick();render()}},800)}
let raf=null,lastTickSec=null,lastSave=0;
function other(id){const d=S.duel;return id===d.a?d.b:d.a}
function loop(){cancelAnimationFrame(raf);const d=S.duel;if(!d||S.phase!=='duel'||d.done)return;
 const now=performance.now(),dt=(now-(d.last||now))/1000;d.last=now;
 if(!d.paused&&d.count===0){
  if(d.show&&now>=d.showUntil){if(d.show.kind==='ok')d.turn=other(d.show.by);d.item=nextItem(d.cat);d.show=null;render()}
  if(!(d.show&&d.show.kind==='ok')){d.clk[d.turn]=Math.max(-1,d.clk[d.turn]-dt);
   const sec=Math.ceil(d.clk[d.turn]);if(sec<=5&&sec!==lastTickSec&&sec>0)sfx.tick();lastTickSec=sec;
   if(d.clk[d.turn]<=-(remoteLive()?0.9:0))return finishDuel(d.turn)}}
 updateClocks();if(now-lastSave>1000){save();lastSave=now}
 raf=requestAnimationFrame(loop)}
const fmt=s=>{s=Math.max(0,s);return s>=10?Math.ceil(s)+'':s.toFixed(1)};
function updateClocks(){const d=S.duel;[d.a,d.b].forEach(id=>{const el=app.querySelector(`[data-clk="${id}"]`);if(!el)return;el.textContent=fmt(d.clk[id]);const pp=el.closest('.pp');pp.classList.toggle('low',d.clk[id]<=5);const m=pp.querySelector('.meter i');if(m)m.style.width=Math.max(0,Math.min(100,d.clk[id]/S.time*100))+'%'})}
let lastAnsKey='';
function renderDuel(){const d=S.duel,cat=CATS[d.cat],it=cat.items[d.item];
 const pp=id=>{const p=P(id);return `<div class="pp p${id===d.a?0:1} ${d.turn===id?'on':'off'}" style="background:${p.color}"><div class="nm">${esc(p.name)}</div><div class="ck" data-clk="${id}">${fmt(d.clk[id])}</div><div class="meter"><i style="width:${Math.max(0,Math.min(100,d.clk[id]/S.time*100))}%"></i></div></div>`};
 let ans,cls;
 if(d.count>0){ans=`<span><small>Siap-siap</small>${esc(P(d.turn).name)} duluan</span>`;cls='idle'}
 else if(d.show&&d.show.kind==='ok'){ans=`<span><small>Benar!</small>✓ ${esc(d.show.a)}</span>`;cls='ok pop'}
 else if(d.show&&d.show.kind==='pass'){ans=`<span><small>Pas · jawabannya</small>${esc(d.show.a)}</span>`;cls='pass pop'}
 else{ans=`<span><small>Giliran</small>${esc(P(d.turn).name)}</span>`;cls='idle'}
 const key=cls+ans;if(key===lastAnsKey)cls=cls.replace(' pop','');lastAnsKey=key;
 let media=it.img?`<img class="bg" src="${esc(big(it.img.src))}" alt="Tebak gambar ini" draggable="false"><span class="credit">Foto: <a href="${esc(safeUrl(it.img.by_url))}" target="_blank" rel="noopener">${esc(it.img.by)}</a> / ${esc(it.img.site||'Unsplash')}</span>`:`<div class="noimg">Foto belum tersedia</div>`;
 if(d.count>0)media+=`<div class="count">${d.count}</div>`;
 else if(d.paused)media+=`<div class="veil"><span>Jeda<small>${remoteLive()?'Admin menekan Lanjut di HP untuk melanjutkan.':'Menunggu HP admin tersambung kembali…'}</small></span></div>`;
 const fxc=d.count||d.paused?'':d.show&&d.show.kind==='pass'?' passfx':d.show&&d.show.kind==='ok'?' okfx':'';
 app.innerHTML=`<div class="full${fxc}">${media}<div class="tinfo">${ICON[d.cat]||''} ${esc(cat.name)} · gambar ke-${d.item+1}</div><div class="bar">${pp(d.a)}<div class="ansbar ${cls}" aria-live="polite">${ans}</div>${pp(d.b)}</div></div>`;
 const img=app.querySelector('img.bg');if(img)img.onerror=()=>{if(S.duel===d&&!d.show){d.item=nextItem(d.cat);render()}};
}
function correct(refund=0){const d=S.duel;if(!d||d.count||d.paused||d.done||d.show)return;if(refund)d.clk[d.turn]+=refund;if(d.clk[d.turn]<=0)return;const it=CATS[d.cat].items[d.item];sfx.ok();d.show={kind:'ok',a:it.a,by:d.turn};d.showUntil=performance.now()+OK_MS;d.last=performance.now();save();render()}
function pass(refund=0){const d=S.duel;if(!d||d.count||d.paused||d.done||d.show)return;if(refund)d.clk[d.turn]+=refund;if(d.clk[d.turn]<=0)return;const it=CATS[d.cat].items[d.item];sfx.pass();d.show={kind:'pass',a:it.a};d.showUntil=performance.now()+S.pen*1000-refund*1000;save();render()}
function switchTurn(){const d=S.duel;if(!d||d.count||d.done)return;d.turn=other(d.turn);d.show=null;d.item=nextItem(d.cat);d.last=performance.now();save();render()}
function adjust(id,delta){const d=S.duel;if(!d||d.done||!(id in d.clk))return;d.clk[id]=Math.max(1,Math.min(600,d.clk[id]+delta));save();render()}
function forceWin(id){const d=S.duel;if(!d||d.done||(id!==d.a&&id!==d.b))return;finishDuel(other(id))}
function setPause(v){const d=S.duel;if(!d||d.count||d.done||d.paused===v)return;d.paused=v;d.last=performance.now();save();render();if(!v)loop()}
function finishDuel(loser){const d=S.duel;d.done=true;d.clk[loser]=0;cancelAnimationFrame(raf);sfx.lose();
 const winner=other(loser),it=CATS[d.cat].items[d.item];S.round++;S.first=1-S.first;
 S.result={winner,loser,last:it.a,left:Math.max(0,d.clk[winner]),cat:d.cat};S.phase='result';save();render();setTimeout(()=>{sfx.win();confetti()},300)}
function renderResult(){const r=S.result,w=P(r.winner),l=P(r.loser);
 app.innerHTML=`<div class="lobby"><div class="big"><p class="muted" style="font-weight:800">Waktu ${esc(l.name)} habis! Jawaban terakhir: <b>${esc(r.last)}</b></p>
 <h1>🏆 ${esc(w.name)} menang!</h1><p style="font-size:20px">Tema ${esc(CATS[r.cat]?.name)} · sisa waktu ${esc(w.name)}: <b>${fmt(r.left)} detik</b></p>
 <p class="wait" style="justify-content:center"><i></i> Admin menekan <b>Main lagi</b> di HP untuk ronde berikutnya.</p></div></div>`}
// ---------- tombol layar ----------
const mb=document.querySelector('#b-mute');const setMute=()=>mb.textContent=muted?'🔇':'🔊';setMute();mb.onclick=()=>{muted=!muted;localStorage.setItem('funtime-mute',muted?'1':'0');setMute()};
document.querySelectorAll('[data-fs]').forEach(b=>b.onclick=()=>{document.fullscreenElement?document.exitFullscreen():document.documentElement.requestFullscreen?.()});
function showCredits(){const seen=new Map();DATA.forEach(c=>c.items.forEach(it=>{if(it.img&&!seen.has(it.img.by_url))seen.set(it.img.by_url,it.img.by)}));
 document.querySelector('#credit-list').innerHTML=seen.size?[...seen].map(([u,n])=>`<div><a href="${esc(safeUrl(u))}" target="_blank" rel="noopener">${esc(n)}</a></div>`).join(''):'<p>Belum ada foto.</p>';document.querySelector('#d-credit').showModal()}
document.querySelector('#b-credit').onclick=showCredits;
const dm=document.querySelector('#d-menu');
document.querySelector('#b-menu').onclick=()=>{document.querySelector('#m-status').textContent=R?(remoteLive()?'📱 HP admin terhubung · kode '+R.code:'📱 Belum ada HP admin · kode '+R.code):'';dm.showModal()};
document.querySelector('#m-credit').onclick=()=>{dm.close();showCredits()};
document.querySelector('#m-setup').onclick=()=>{if(S&&S.phase==='duel'&&!S.duel.done&&!confirm('Duel sedang berjalan. Hentikan dan kembali ke pengaturan?'))return;dm.close();if(S&&S.duel)setPause(true);save();cancelAnimationFrame(raf);S=null;uiStep='config';render()};
document.querySelector('#m-admin').onclick=()=>{if(!confirm('Buat kode baru? HP admin yang sekarang akan terputus dan harus memasukkan kode baru.'))return;dm.close();if(S&&S.duel&&!S.duel.done)setPause(true);R=null;localStorage.removeItem('funtime-remote');hpSeen={admin:null,pengawas:null};render()};
document.addEventListener('keydown',e=>{if(e.target.matches('input,textarea,select'))return;if(e.key==='f'||e.key==='F'){document.fullscreenElement?document.exitFullscreen():document.documentElement.requestFullscreen?.()}});
// ---------- sambungan HP admin (via server) ----------
let R=null;try{R=JSON.parse(localStorage.getItem('funtime-remote')||'null');if(R&&!R.entry_qr)R=null}catch(e){}
let lastPush='',syncing=false,hpSeen={admin:null,pengawas:null},creating=false,wasLive=false;
const remoteLive=()=>!!(R&&hpSeen.admin!==null&&hpSeen.admin<6000);
async function ensureRemote(){if(R||creating||!S)return;creating=true;
 try{const res=await fetch('/funtime/sesi',{method:'POST',headers:{'Accept':'application/json'}});if(!res.ok)throw new Error(res.status);R=await res.json();R.after=0;lastPush='';localStorage.setItem('funtime-remote',JSON.stringify(R));render()}
 catch(e){setTimeout(()=>{creating=false;ensureRemote()},4000);return}
 creating=false}
function snapshot(){if(!S)return {phase:'setup'};const d=S.duel;
 return {phase:S.phase,players:S.players,first:S.first,round:S.round,cat:S.cat,result:S.result,time:S.time,pen:S.pen,pos:S.pos||{},
  duel:d?{cat:d.cat,item:d.item,a:d.a,b:d.b,clk:{[d.a]:Math.max(0,d.clk[d.a]),[d.b]:Math.max(0,d.clk[d.b])},turn:d.turn,count:d.count,paused:d.paused,show:d.show?{kind:d.show.kind,a:d.show.a}:null,done:d.done}:null}}
async function syncNow(){if(!R||syncing)return;syncing=true;
 try{const snap=JSON.stringify(snapshot()),body={token:R.token,after:R.after||0};if(snap!==lastPush)body.state=snap;
  const res=await fetch('/funtime/sesi/'+R.code+'/sync',{method:'POST',headers:{'Content-Type':'application/json','Accept':'application/json'},body:JSON.stringify(body)});
  if(res.status===404||res.status===403){R=null;localStorage.removeItem('funtime-remote');hpSeen={admin:null,pengawas:null};if(S)render();return}
  if(!res.ok)throw new Error(res.status);
  const j=await res.json();if(body.state)lastPush=snap;hpSeen=j.hp;
  for(const c of j.cmds){if(c.seq<=(R.after||0))continue;R.after=c.seq;applyCmd(c,Math.min(2,Math.max(0,(j.now-c.t)/1000+0.1)))}
  localStorage.setItem('funtime-remote',JSON.stringify(R));liveChanged()}
 catch(e){}finally{syncing=false}}
function liveChanged(){const live=remoteLive();if(live===wasLive)return;wasLive=live;
 if(live)sfx.join();
 if(!S)return;
 if(!live&&S.phase==='duel'&&S.duel&&!S.duel.done&&!S.duel.count)setPause(true);// HP admin hilang: duel dijeda otomatis
 else if(S.phase!=='duel'||S.duel.paused)render()}
function applyCmd(c,delay){if(!S)return;const ph=S.phase,a=c.arg,d=S.duel;
 switch(c.type){
  case 'theme':chooseTheme(a);break;
  case 'go':startDuel();break;
  case 'swap':swapFirst();break;
  case 'back':backToTheme();break;
  case 'again':if(ph==='result')backToTheme();break;
  case 'ok':if(ph==='duel'&&a===d.item)correct(delay);break;
  case 'pass':if(ph==='duel'&&a===d.item)pass(delay);break;
  case 'turn':if(ph==='duel'&&a===d.item)switchTurn();break;
  case 'pause':if(ph==='duel')setPause(!d.paused);break;
  case 'plus':if(ph==='duel')adjust(a,5);break;
  case 'minus':if(ph==='duel')adjust(a,-5);break;
  case 'win':if(ph==='duel')forceWin(a);break;}}
setInterval(syncNow,250);
render();
})();
</script>
</body>
</html>
