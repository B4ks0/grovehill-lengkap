@php
    $storyName = $student->nickname ?: $student->name;
    /* Tanpa pemisah ribuan: angkanya dihitung naik dari 0 oleh JS, dan titik
       membuat lebarnya melompat-lompat saat mencacah. Tanda + (perkiraan lebih
       dari) dipisah supaya hanya muncul setelah hitungan selesai. */
    $storyVocabularyAngka = $profile->vocabulary_estimate ?? null;
    $storyVocabularyPlus  = ($profile->vocabulary_is_lower_bound ?? false) ? '+' : '';
    $storyVocabulary = is_null($storyVocabularyAngka)
        ? null : $storyVocabularyAngka.$storyVocabularyPlus;
    $storyAchievements = $canDo->sortByDesc(fn ($item) => $item['achieved'] ? 1000 : (($item['percentage'] ?? null) ?? (isset($item['segments']) ? $item['segments'] * 100 / 3 : (($item['developing'] ?? false) ? 1 : 0))))->take(5)->values();
    $storySkills = $skills->filter(fn ($skill) => $skill['percentage'] !== null || filled($skill['grade']))->take(4);
    $storyNext = $latestReport?->recommendation ?: ($plan?->primary_goal ?: null);
    $storyAchievementCount = (int) ($monthlyBloom['achieved_count'] ?? 0);
    /* "1 tahun 4 bulan" terlalu panjang untuk kotak rekap dan subteks cover, jadi
       satuan terkecilnya diringkas jadi "lebih". Satuan hari dibiarkan utuh karena
       sudah pendek dan di bulan-bulan awal justru angka harinya yang bermakna. */
    $storyDurasi = $duration ?: null;
    if ($storyDurasi && preg_match('/^(\d+) tahun(?: (\d+) bulan)?/', $storyDurasi, $ghD)) {
        $storyDurasi = $ghD[1].' tahun'.(((int) ($ghD[2] ?? 0)) > 0 ? ' lebih' : '');
    } elseif ($storyDurasi && preg_match('/^(\d+) bulan(?: (\d+) hari)?/', $storyDurasi, $ghD)) {
        $storyDurasi = $ghD[1].' bulan'.(((int) ($ghD[2] ?? 0)) > 0 ? ' lebih' : '');
    }
@endphp
<style>
@font-face{font-family:'GH Handwritten';src:url('/fonts/caveat-latin-600.woff2') format('woff2');font-weight:600;font-style:normal;font-display:swap}
.gh-story-closing{width:100%;max-width:560px;margin:22px auto 0;text-align:center}
.gh-story-closing-note{margin:0;color:var(--gh-green-dark);font:600 clamp(23px,4.5vw,30px)/1.3 'GH Handwritten','Comic Sans MS',cursive}
.gh-story-closing-logo{display:block;width:112px;height:56px;object-fit:contain;margin:14px auto 0}
.gh-story-closing-actions{display:flex;justify-content:center;align-items:center;gap:10px;flex-wrap:wrap;margin-top:18px}
.gh-story-closing-actions .gh-wrapped-share-button{margin-top:0}
.gh-wrapped-print-link{display:inline-flex;align-items:center;gap:6px;text-decoration:none}
@media(max-height:600px){.gh-story-closing-note{font-size:20px;line-height:1.25}.gh-story-closing{margin-top:12px}.gh-story-closing-logo{width:85px;height:40px;margin-top:8px}.gh-story-closing-actions{gap:6px;margin-top:10px}.gh-story-closing-actions .gh-story-return,.gh-story-closing-actions .gh-wrapped-share-button{padding:9px 12px;font-size:11px}}

.gh-story-return{padding:11px 18px;border:1px solid var(--gh-green);border-radius:999px;background:transparent;color:var(--gh-green-dark);font:800 14px Nunito,sans-serif;cursor:pointer}
.gh-story-closing-slide .gh-story-content{justify-content:center!important}
.gh-story-closing-slide .gh-story-closing-note{font-size:clamp(24px,5vw,34px)}
.gh-story-closing-slide .gh-story-closing-logo{width:120px;height:60px;margin-top:18px}
.gh-story-scroll-hint[hidden]{display:none!important}

.gh-story-month-form{display:flex;align-items:center;gap:8px;font-size:12px;flex-wrap:wrap}.gh-story-month-form label{font-weight:800}.gh-story-month-form select{flex:1;min-width:100px;border:1px solid var(--gh-line);border-radius:999px;padding:7px 12px;background:white;color:var(--gh-ink);font:inherit}.gh-story-month-form button{border:0;border-radius:999px;padding:8px 16px;background:var(--gh-green);color:white;font:800 12px Nunito,sans-serif;cursor:pointer}

.gh-story-launch{margin-top:18px}.gh-story{position:fixed;inset:0;width:100%;height:100%;height:100dvh;max-width:none;max-height:none;margin:0;padding:0;border:0;background:var(--gh-cream);color:var(--gh-ink);overflow:hidden;z-index:1000000}.gh-story:not([open]){display:none}.gh-story::backdrop{background:var(--gh-ink)}.gh-story-frame{max-width:1040px;height:100%;margin:auto;display:flex;flex-direction:column;padding: max(16px,env(safe-area-inset-top)) 24px max(16px,env(safe-area-inset-bottom));gap:14px}.gh-story-top{display:flex;justify-content:space-between;align-items:center;gap:12px}.gh-story-brand{min-width:0;overflow-wrap:anywhere;font-family:Fredoka,sans-serif;font-size:15px;font-weight:600}.gh-story-brand small{display:block;font-family:Nunito,sans-serif;font-size:11px;color:var(--gh-muted);font-weight:700}.gh-story-close{flex-shrink:0;border:1px solid var(--gh-line);background:white;border-radius:999px;padding:9px 16px;font:800 12px Nunito,sans-serif;cursor:pointer;color:var(--gh-ink)}.gh-story-stage{position:relative;flex:1;min-height:0}.gh-story-slide{position:relative;height:100%;overflow:auto;overscroll-behavior:contain;touch-action:pan-y;border-radius:28px;padding:clamp(24px,5vw,60px);background:var(--gh-blue-bg);isolation:isolate}.gh-story-slide[hidden]{display:none!important}.gh-story-slide:before{content:'';position:absolute;right:0;top:-70px;width:240px;height:240px;border:32px solid currentColor;opacity:.055;border-radius:50%;pointer-events:none;z-index:-1}.gh-story-slide[data-tone=mint]{background:var(--gh-mint)}.gh-story-slide[data-tone=yellow]{background:var(--gh-yellow-bg)}.gh-story-slide[data-tone=cream]{background:var(--gh-cream);border:1.5px solid var(--gh-line)}.gh-story-slide.is-entering .gh-story-content{animation:gh-story-enter .32s ease-out both}.gh-story-content{min-height:100%;display:flex;flex-direction:column;justify-content:center;align-items:flex-start;max-width:750px;margin:auto;overflow-wrap:anywhere}.gh-story-eyebrow{font:700 12px Nunito,sans-serif;letter-spacing:1.5px;text-transform:uppercase;margin:0 0 20px;color:var(--gh-blue-dark)}.gh-story-title{font:600 clamp(32px,5.5vw,66px)/1.1 Fredoka,sans-serif;letter-spacing:-1px;margin:0 0 18px}.gh-story-number{font:600 clamp(70px,14vw,150px)/1 Fredoka,sans-serif;letter-spacing:-4px;margin:12px 0 18px;color:var(--gh-green-dark)}.gh-story-number.level{color:var(--gh-blue-dark)}.gh-story-copy{font-size:clamp(15px,2vw,20px);line-height:1.65;color:var(--gh-body);max-width:590px;margin:0}.gh-story-note{font-size:12px;line-height:1.6;color:var(--gh-muted);margin:22px 0 0}.gh-story-tag{display:inline-flex;margin-bottom:20px;border-radius:999px;padding:7px 13px;background:white;font:600 13px Fredoka,sans-serif;color:var(--gh-green-dark)}.gh-story-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:12px;width:100%;margin-top:20px}.gh-story-stat{background:rgba(255,255,255,.8);border:1px solid var(--gh-line);border-radius:20px;padding:18px}.gh-story-stat strong{display:block;font:600 clamp(22px,4vw,36px) Fredoka,sans-serif}.gh-story-stat span{font-size:13px;color:var(--gh-body)}.gh-story-list{padding:0;list-style:none;width:100%;margin:12px 0}.gh-story-list li{padding:15px 18px;background:rgba(255,255,255,.8);border-radius:16px;margin:8px 0;font-size:15px;line-height:1.6}.gh-story-detail{margin-top:22px;background:white;color:var(--gh-green-dark);border:1px solid var(--gh-line);border-radius:999px;padding:12px 20px;font:700 14px Nunito,sans-serif;cursor:pointer}.gh-story button:focus-visible{outline:3px solid var(--gh-blue);outline-offset:3px}.gh-story-hint{font-size:11px;color:var(--gh-muted)}
@keyframes gh-story-enter{from{opacity:0;transform:translateY(12px)}to{opacity:1;transform:translateY(0)}}

@media(max-width:600px){.gh-story-frame{padding-left:12px;padding-right:12px;gap:8px}.gh-story-slide{padding:26px 22px;border-radius:24px}.gh-story-number{font-size:clamp(64px,19vw,110px);letter-spacing:-2px}.gh-story-title{font-size:34px}.gh-story-eyebrow{margin-bottom:14px;font-size:10px}.gh-story-note{margin-top:16px}.gh-story-stat{padding:14px}.gh-story-copy{font-size:15px}.gh-story-close{padding:8px 12px}.gh-story-list li{font-size:13px}}
@media(max-height:640px){.gh-story-content{justify-content:flex-start}.gh-story-title{font-size:30px}.gh-story-number{font-size:66px}.gh-story-slide{padding:22px}.gh-story-note{margin-top:12px}.gh-story-eyebrow{margin-bottom:10px}}
@media(prefers-reduced-motion:reduce){.gh-story-slide.is-entering .gh-story-content{animation:none}}
/* Edge-to-edge monthly story; the dashboard remains behind the modal. */
.gh-story{background:var(--gh-blue-bg);transition:background-color .35s ease}
.gh-story[data-tone=mint]{background:var(--gh-mint)}
.gh-story[data-tone=yellow]{background:var(--gh-yellow-bg)}
.gh-story-frame{max-width:none;padding:max(12px,env(safe-area-inset-top)) clamp(18px,4vw,64px) max(14px,env(safe-area-inset-bottom));gap:8px;position:relative;isolation:isolate}
.gh-story-frame:before,.gh-story-frame:after{content:'';position:absolute;pointer-events:none;z-index:-1;border-radius:50%;border:clamp(24px,5vw,72px) solid var(--gh-blue);opacity:.09;width:45vmin;height:45vmin;right:-15vmin;top:18%;animation:gh-story-float 12s ease-in-out infinite alternate}
.gh-story-frame:after{width:30vmin;height:30vmin;right:auto;left:-14vmin;top:auto;bottom:-12vmin;border-color:var(--gh-green);animation-delay:-6s}


.gh-story-top{padding:0 0 4px}
.gh-story-month-form{align-self:flex-start;font-size:11px;gap:6px}
.gh-story-month-form select{background:rgba(255,255,255,.65);padding:5px 10px}
.gh-story-month-form button{padding:6px 13px}
.gh-story-stage{width:100%}
.gh-story-slide,.gh-story-slide[data-tone]{background:transparent;border:0;border-radius:0;padding:clamp(18px,4vh,48px) 0}
.gh-story-slide:before{display:none}
.gh-story-content{max-width:960px;width:100%;align-items:center;text-align:center}
.gh-story-title{font-size:clamp(36px,6.5vw,88px);max-width:950px}
.gh-story-copy{max-width:660px}
.gh-story-grid,.gh-story-list{max-width:700px}
.gh-story-number{font-size:clamp(88px,17vw,190px)}

.gh-story-slide.is-entering .gh-story-content{animation:gh-story-enter .45s cubic-bezier(.2,.7,.2,1) both}
.gh-story-slide.is-entering .gh-story-number,.gh-story-slide.is-entering .gh-story-stat{animation:gh-story-pop .55s .08s cubic-bezier(.2,.7,.2,1) both}
@keyframes gh-story-pop{from{opacity:0;transform:translateY(16px) scale(.94)}to{opacity:1;transform:none}}
@keyframes gh-story-float{from{transform:translateY(-12px) rotate(-12deg)}to{transform:translateY(20px) rotate(12deg)}}
@media(max-width:600px){.gh-story-frame{padding-left:18px;padding-right:18px}.gh-story-title{font-size:clamp(32px,9vw,48px)}.gh-story-brand{font-size:13px}.gh-story-close{font-size:11px}.gh-story-eyebrow{letter-spacing:1px}}
@media(max-height:640px){.gh-story-title{font-size:30px}.gh-story-number{font-size:70px}.gh-story-slide{padding:12px 0}.gh-story-content{justify-content:flex-start}.gh-story-frame{gap:4px}.gh-story-note{margin-top:10px}}
@media(prefers-reduced-motion:reduce){.gh-story{transition:none}.gh-story-frame:before,.gh-story-frame:after,.gh-story-slide.is-entering .gh-story-content,.gh-story-slide.is-entering .gh-story-number,.gh-story-slide.is-entering .gh-story-stat{animation:none}}
.gh-story-slide .gh-story-title{font-size:clamp(26px,3.6vw,46px);margin-bottom:8px}
.gh-story-number{font-variant-numeric:tabular-nums;font-size:clamp(100px,19vw,210px);margin:8px 0;line-height:1;overflow-wrap:normal;max-width:100%}
.gh-story-metric-label{font:600 clamp(18px,2.5vw,28px) Fredoka,sans-serif;margin:0 0 18px;color:var(--gh-green-dark)}
.gh-story-stat strong{font-size:clamp(30px,5vw,56px)}
.gh-story-number.is-missing{opacity:.45}
@media(max-width:600px){.gh-story-number{font-size:clamp(78px,24vw,120px);letter-spacing:-3px}.gh-story-grid{gap:8px}.gh-story-stat{padding:12px}.gh-story-title{letter-spacing:-.5px}}
@media(max-height:700px){.gh-story-number{font-size:76px}.gh-story-slide .gh-story-title{font-size:25px}.gh-story-eyebrow{margin-bottom:8px}.gh-story-metric-label{font-size:18px;margin-bottom:10px}.gh-story-content{justify-content:flex-start}}
.gh-story-close{width:36px;height:36px;padding:0;border:0;background:transparent;font-size:26px;line-height:1}
.gh-story-frame{padding:0;gap:0}
.gh-story-top{padding:max(10px,env(safe-area-inset-top)) clamp(18px,4vw,64px) 8px;background:var(--gh-blue-bg)}
.gh-story-stage{overflow-y:auto;overflow-x:hidden;overscroll-behavior-y:contain;touch-action:pan-y;scroll-snap-type:y proximity;scrollbar-width:none}
.gh-story-stage::-webkit-scrollbar{display:none}
.gh-story-slide,.gh-story-slide[data-tone]{height:auto;min-height:100%;overflow:visible;display:flex;scroll-snap-align:start;padding:40px clamp(18px,4vw,64px) max(70px,env(safe-area-inset-bottom));background:var(--gh-blue-bg)}
.gh-story-slide[data-tone=mint]{background:var(--gh-mint)}
.gh-story-slide[data-tone=yellow]{background:var(--gh-yellow-bg)}
.gh-story-content{min-height:0;justify-content:center}
.gh-story-slide:first-child{padding-bottom:120px}
.gh-story-scroll-hint{position:absolute;bottom:max(18px,env(safe-area-inset-bottom));left:0;right:0;display:flex;flex-direction:column;align-items:center;gap:4px;color:var(--gh-blue-dark);font:800 12px Nunito,sans-serif;pointer-events:none;transition:opacity .25s ease;opacity:1}
.gh-story-scroll-hint.is-dismissed{opacity:0;visibility:hidden}
.gh-story-finger{font-size:38px;line-height:1;animation:gh-story-finger-down 1.5s ease-in-out infinite}
@keyframes gh-story-finger-down{0%,100%{transform:translateY(-5px)}55%{transform:translateY(6px)}}
@media(max-height:700px){.gh-story-slide,.gh-story-slide[data-tone]{padding-top:24px}.gh-story-slide:first-child{padding-bottom:110px}.gh-story-scroll-hint{bottom:12px}.gh-story-finger{font-size:30px}}
@media(prefers-reduced-motion:reduce){.gh-story-finger{animation:none}.gh-story-scroll-hint{transition:none}.gh-story-stage{scroll-snap-type:none}}
.gh-story-stage{overflow:hidden;scroll-snap-type:none;position:relative}
.gh-story-slide,.gh-story-slide[data-tone]{position:absolute;inset:0;height:100%;min-height:0;overflow-y:auto;overscroll-behavior:contain;scroll-snap-align:none;display:block;transition:transform .48s cubic-bezier(.22,.8,.22,1);will-change:transform;scrollbar-width:none}
.gh-story-slide::-webkit-scrollbar{display:none}
.gh-story-content{min-height:100%;height:auto}
.gh-story-slide .gh-story-content{animation:none!important}
.gh-story-slide.is-entering .gh-story-number,.gh-story-slide.is-entering .gh-story-stat{animation:none}
@media(prefers-reduced-motion:reduce){.gh-story-slide,.gh-story-slide[data-tone]{transition:none}}
.gh-story-cover .gh-story-title{font-size:clamp(36px,6vw,76px);max-width:900px}
.gh-story-learning-stats{display:grid;grid-template-columns:1fr 1.5fr;width:100%;max-width:900px;gap:24px;align-items:center;margin:20px 0}
.gh-story-learning-stats .gh-story-number{font-size:clamp(68px,11vw,150px);letter-spacing:-3px}
.gh-story-learning-stats .gh-story-metric-label{font-size:clamp(16px,2vw,24px)}
.gh-story-growth{font:800 18px Nunito,sans-serif;color:var(--gh-green-dark)}
.gh-story-abilities{list-style:none;padding:0;margin:20px 0;width:100%;max-width:700px;text-align:left}
.gh-story-ability{padding:14px 0}.gh-story-ability p{margin:0 0 10px;font-size:17px;font-weight:800;line-height:1.5}.gh-story-ability small{display:block;margin-top:8px;color:var(--gh-muted);font-size:12px}
.gh-story-skill-bar{display:flex;gap:6px}.gh-story-skill-bar>span{flex:1;height:10px;overflow:hidden;border-radius:999px;background:rgba(27,51,60,.12)}
.gh-story-skill-bar i{display:block;height:100%;background:var(--gh-green);transform:scaleX(0);transform-origin:left}
.gh-story-slide.is-active .gh-story-skill-bar i{animation:gh-story-fill .35s .2s ease-out forwards}
.gh-story-slide.is-active .gh-story-skill-bar>span:nth-child(2) i{animation-delay:.5s}
.gh-story-slide.is-active .gh-story-skill-bar>span:nth-child(3) i{animation-delay:.8s}
@keyframes gh-story-fill{to{transform:scaleX(var(--skill-fill,0))}}
@media(max-width:600px){.gh-story-learning-stats{grid-template-columns:1fr;gap:8px;margin:12px 0}.gh-story-learning-stats .gh-story-number{font-size:72px;margin:0}.gh-story-learning-stats .gh-story-metric-label{margin:4px 0 12px}.gh-story-ability p{font-size:15px}}
@media(max-height:700px){.gh-story-learning-stats .gh-story-number{font-size:60px}.gh-story-learning-stats{gap:4px}.gh-story-learning-stats .gh-story-metric-label{font-size:15px}.gh-story-learning-stats~.gh-story-note{margin-top:8px;font-size:11px}}
@media(prefers-reduced-motion:reduce){.gh-story-slide.is-active .gh-story-skill-bar i{animation:none;transform:scaleX(var(--skill-fill,0))}}
.gh-story-abilities{margin:12px 0}.gh-story-ability{padding:11px 0}.gh-story-ability p{margin-bottom:7px}.gh-story-ability small{margin-top:5px}
.gh-story-slide.is-active .is-developing .gh-story-skill-bar i{width:35%;transform:scaleX(1);animation:gh-skill-working 1.8s ease-in-out infinite;opacity:.55}
@keyframes gh-skill-working{0%,100%{transform:translateX(-110%)}50%{transform:translateX(280%)}}
@media(prefers-reduced-motion:reduce){.gh-story-slide.is-active .is-developing .gh-story-skill-bar i{animation:none;transform:none;width:100%;opacity:.2}}
.gh-story-frame{display:block}
.gh-story-top{position:absolute;top:0;left:0;right:0;z-index:20;background:transparent;padding:max(12px,env(safe-area-inset-top)) clamp(18px,4vw,64px) 10px}
.gh-story-stage{height:100%}
.gh-story-slide,.gh-story-slide[data-tone]{padding-top:max(76px,calc(env(safe-area-inset-top) + 64px))}
@media(max-height:700px){.gh-story-slide,.gh-story-slide[data-tone]{padding-top:max(65px,calc(env(safe-area-inset-top) + 56px))}}
.gh-story-skill-panel{position:relative;width:100%;max-width:700px;margin:14px 0;padding:8px 20px;border:1px solid rgba(27,51,60,.12);border-radius:24px;background:rgba(255,255,255,.86);box-shadow:0 12px 30px rgba(27,51,60,.06)}
.gh-story-abilities{position:relative;z-index:1;margin:0;width:100%;max-width:none}
.gh-story-ability{margin:0;padding:15px 0;border-bottom:1px solid rgba(27,51,60,.1)}
.gh-story-ability:last-child{border-bottom:0}
.gh-story-slide.is-active .gh-story-ability .gh-story-skill-bar i{animation-delay:.18s}
.gh-story-slide.is-active .gh-story-ability .gh-story-skill-bar>span:nth-child(2) i{animation-delay:.48s}
.gh-story-slide.is-active .gh-story-ability .gh-story-skill-bar>span:nth-child(3) i{animation-delay:.78s}
.gh-story-slide.is-active .gh-story-ability.is-developing .gh-story-skill-bar i{animation-delay:0s}
.gh-story-confetti{position:absolute;inset:0;pointer-events:none;z-index:2;overflow:visible}
.gh-story-confetti span{position:absolute;bottom:8px;width:8px;height:13px;border-radius:2px;opacity:0;background:var(--piece-color);transform:rotate(var(--angle)) scale(.2)}
.gh-story-confetti .from-left{left:12px;--dx:var(--distance)}
.gh-story-confetti .from-right{right:12px;--dx:calc(0px - var(--distance))}
.gh-story-slide.is-active .gh-story-confetti span{animation:gh-story-corner-burst 1.15s 1.16s cubic-bezier(.13,.7,.3,1) both}
.gh-story-confetti span:nth-child(6n+1){--distance:35px;--rise:115px;--angle:-42deg;--piece-color:#48a7d8}
.gh-story-confetti span:nth-child(6n+2){--distance:75px;--rise:185px;--angle:60deg;--piece-color:#f2b94b}
.gh-story-confetti span:nth-child(6n+3){--distance:125px;--rise:145px;--angle:-22deg;--piece-color:#dc70a3}
.gh-story-confetti span:nth-child(6n+4){--distance:160px;--rise:220px;--angle:38deg;--piece-color:#50ae72}
.gh-story-confetti span:nth-child(6n+5){--distance:95px;--rise:245px;--angle:-60deg;--piece-color:#ee8e55}
.gh-story-confetti span:nth-child(6n){--distance:185px;--rise:155px;--angle:75deg;--piece-color:#7a8bd2}
.gh-story-confetti span:nth-child(2n){animation-delay:1.23s}
.gh-story-confetti span:nth-child(3n){width:6px;height:10px}
@keyframes gh-story-corner-burst{0%{opacity:0;transform:translate(0,0) rotate(0) scale(.2)}15%,75%{opacity:1}100%{opacity:0;transform:translate(var(--dx),calc(0px - var(--rise))) rotate(var(--angle)) scale(1)}}
@media(max-width:600px){.gh-story-skill-panel{padding:4px 16px;border-radius:20px}.gh-story-ability{padding:11px 0}.gh-story-confetti span{width:6px;height:10px}.gh-story-confetti span:nth-child(6n){--distance:125px}.gh-story-confetti span:nth-child(6n+4){--distance:110px}}
@media(prefers-reduced-motion:reduce){.gh-story-slide.is-active .gh-story-confetti span{animation:none;display:none}.gh-story-slide.is-active .gh-story-ability .gh-story-skill-bar i{animation:none;transform:scaleX(var(--skill-fill,0))}}
.gh-story-ability details{width:100%}
.gh-story-ability summary{display:block;position:relative;list-style:none;cursor:pointer;border-radius:10px;padding-right:28px}
.gh-story-ability summary::-webkit-details-marker{display:none}
.gh-story-ability summary::after{content:'+';position:absolute;right:0;top:0;color:var(--gh-green-dark);font:600 24px/1 Fredoka,sans-serif;transition:transform .2s ease}
.gh-story-ability details[open] summary::after{transform:rotate(45deg)}
.gh-story-ability summary:focus-visible{outline:3px solid var(--gh-blue);outline-offset:4px}
.gh-story-skill-title{display:block;margin:0 0 8px;font-size:17px;font-weight:800;line-height:1.5;color:var(--gh-ink)}
.gh-story-skill-status{display:block;margin-top:7px;color:var(--gh-muted);font-size:12px}
.gh-story-skill-detail{padding:12px 2px 2px;margin-top:12px;border-top:1px dashed rgba(27,51,60,.15);animation:gh-story-detail-open .22s ease-out both}
.gh-story-skill-detail p{margin:0 0 9px;font-size:13px;line-height:1.6;color:var(--gh-body)}
.gh-story-skill-detail p strong{color:var(--gh-ink)}
.gh-story-skill-detail .gh-story-skill-rating{color:var(--gh-green-dark);font-weight:800}
@keyframes gh-story-detail-open{from{opacity:0;transform:translateY(-6px)}to{opacity:1;transform:translateY(0)}}
@media(max-width:600px){.gh-story-skill-title{font-size:15px}.gh-story-skill-detail p{font-size:12px}}
@media(prefers-reduced-motion:reduce){.gh-story-skill-detail{animation:none}.gh-story-ability summary::after{transition:none}}
.gh-story-ability{transition:opacity .28s ease,background-color .28s ease,box-shadow .28s ease,transform .28s ease;border-radius:14px}
.gh-story-skill-panel.has-open .gh-story-ability:not(.is-selected){opacity:.48;transform:scale(.985)}
.gh-story-ability.is-selected{position:relative;z-index:3;margin-left:-11px;margin-right:-11px;padding-left:11px;padding-right:11px;background:var(--gh-mint);box-shadow:0 8px 24px rgba(44,132,75,.14);transform:scale(1.015)}
.gh-story-ability.is-selected .gh-story-skill-title{color:var(--gh-green-dark)}
.gh-story-ability.is-selected .gh-story-skill-bar{transform:scaleY(1.18);filter:drop-shadow(0 2px 4px rgba(53,150,74,.22))}
.gh-story-skill-bar{transition:transform .3s ease,filter .3s ease}
@media(prefers-reduced-motion:reduce){.gh-story-ability,.gh-story-skill-bar{transition:none}}
.gh-story-slide.is-active .gh-story-stars-fill{animation:gh-wrapped-stars .6s ease-out both}
@keyframes gh-wrapped-stars{from{clip-path:inset(0 100% 0 0)}to{clip-path:inset(0)}}
@media(prefers-reduced-motion:reduce){.gh-story-slide.is-active .gh-story-stars-fill{animation:none}}
</style>
<style>
/* ===== Jembatan pembuka wrapped =====
   Rekap terbuka otomatis saat halaman dimuat. Tanpa jeda, orang tua langsung
   dilempar ke slide pertama dan sering tidak sadar itu awal sebuah cerita.
   Lapisan ini memberi satu tarikan napas, lalu terangkat. */
.gh-story-bridge{position:absolute;inset:0;z-index:5;display:flex;flex-direction:column;
  align-items:center;justify-content:center;gap:18px;background:var(--gh-cream);
  transition:opacity .5s ease,transform .5s cubic-bezier(.4,0,.2,1)}
.gh-story-bridge[hidden]{display:none!important}
.gh-story-bridge.is-lifting{opacity:0;transform:translateY(-14px);pointer-events:none}
.gh-story-bridge-mark{font:600 clamp(26px,5vw,40px)/1.15 Fredoka,sans-serif;color:var(--gh-ink);
  text-align:center;opacity:0;animation:gh-bridge-rise .5s .05s cubic-bezier(.2,.7,.2,1) both}
.gh-story-bridge-mark small{display:block;margin-top:8px;font:700 12px Nunito,sans-serif;
  letter-spacing:1.6px;text-transform:uppercase;color:var(--gh-muted)}
.gh-story-bridge-track{width:min(230px,56vw);height:5px;border-radius:999px;
  background:var(--gh-line);overflow:hidden;opacity:0;
  animation:gh-bridge-rise .4s .22s cubic-bezier(.2,.7,.2,1) both}
.gh-story-bridge-fill{display:block;height:100%;width:100%;border-radius:999px;
  background:linear-gradient(90deg,var(--gh-green),var(--gh-blue));
  transform:translateX(-100%);animation:gh-bridge-fill 1.05s .22s cubic-bezier(.3,.6,.3,1) both}
.gh-story-bridge-note{font:700 12px Nunito,sans-serif;color:var(--gh-muted);opacity:0;
  animation:gh-bridge-rise .4s .34s cubic-bezier(.2,.7,.2,1) both}
@keyframes gh-bridge-rise{from{opacity:0;transform:translateY(10px)}to{opacity:1;transform:none}}
@keyframes gh-bridge-fill{from{transform:translateX(-100%)}to{transform:translateX(0)}}
@media(prefers-reduced-motion:reduce){
  .gh-story-bridge,.gh-story-bridge-mark,.gh-story-bridge-track,
  .gh-story-bridge-fill,.gh-story-bridge-note{animation:none;transition:none}
  .gh-story-bridge-fill{transform:none}
}
/* Petunjuk gulir kini dipanggil saat DIAM, bukan sekali di awal. */
.gh-story-scroll-hint{opacity:0;visibility:hidden}
.gh-story-scroll-hint.is-showing{opacity:1;visibility:visible}
</style>
<style>
/* Subteks sampul: dua angka pokok (jumlah pertemuan & lama belajar) naik ke
   slide pertama, supaya tidak perlu slide tersendiri hanya untuk itu. */
.gh-story-cover-sub{margin:20px 0 0;font:700 clamp(15px,2.3vw,23px)/1.5 Nunito,sans-serif;
  color:var(--gh-blue-dark)}
.gh-story-cover .gh-story-note{margin-top:14px;max-width:580px}
@media(max-height:700px){.gh-story-cover-sub{margin-top:12px;font-size:15px}
  .gh-story-cover .gh-story-note{margin-top:10px}}
</style>
<style>
/* Detak: angka membesar sekejap lalu kembali — supaya terasa "mendarat",
   bukan sekadar berhenti. Dipakai bersamaan oleh level CEFR dan kosakata. */
.gh-story-slide .gh-story-learning-stats .gh-story-number.is-detak{
  animation:gh-detak .46s cubic-bezier(.34,1.56,.64,1) both}
@keyframes gh-detak{
  0%{transform:scale(1)}
  38%{transform:scale(1.14)}
  62%{transform:scale(.97)}
  100%{transform:scale(1)}}
@media(prefers-reduced-motion:reduce){
  .gh-story-slide .gh-story-learning-stats .gh-story-number.is-detak{animation:none}}
</style>
<style>
/* Warna tiap tingkat CEFR. Dipakai saat angkanya menaiki tangga A0 ke
   tingkat murid, jadi naiknya terasa sekaligus lewat warna, bukan huruf saja. */
.gh-story-number.level{transition:color .18s ease}
.gh-story-number.gh-cefr-a0{color:var(--gh-muted)}
.gh-story-number.gh-cefr-a1{color:var(--gh-green)}
.gh-story-number.gh-cefr-a2{color:var(--gh-green-dark)}
.gh-story-number.gh-cefr-b1{color:var(--gh-blue)}
.gh-story-number.gh-cefr-b2{color:var(--gh-blue-dark)}
.gh-story-number.gh-cefr-c1{color:var(--gh-yellow)}
.gh-story-number.gh-cefr-c2{color:var(--gh-yellow-dark)}
@media(prefers-reduced-motion:reduce){.gh-story-number.level{transition:none}}
</style>
<style>
/* Slide rekap penutup: angka dan label tanpa kartu. */
.gh-rekap-table{width:100%;max-width:640px;margin:26px 0 4px;border-collapse:collapse;table-layout:fixed;text-align:left}
.gh-rekap-table th,.gh-rekap-table td{padding:18px 12px;border-bottom:1px solid rgba(36,86,64,.14);overflow-wrap:anywhere}
.gh-rekap-table thead th{padding:10px 12px;font-size:10px;letter-spacing:1.4px;text-transform:uppercase;color:var(--gh-green-dark);font-weight:800;background:rgba(49,114,80,.08);border-bottom:2px solid rgba(36,86,64,.23)}
.gh-rekap-table th:first-child{width:49%}
.gh-rekap-table tbody th{font-size:14px;line-height:1.5;font-weight:700;color:var(--gh-body)}
.gh-rekap-table td,.gh-rekap-table thead th:last-child{text-align:right}
.gh-rekap-table td{font:600 clamp(26px,7vw,40px)/1.1 Fredoka,sans-serif;color:var(--gh-green-dark);letter-spacing:-.7px;font-variant-numeric:tabular-nums}
.gh-rekap-table tbody tr:nth-child(even){background:rgba(255,255,255,.35)}

.gh-rekap-table tbody tr:last-child th,.gh-rekap-table tbody tr:last-child td{border-bottom:0}
.gh-story-slide.is-active .gh-rekap-table tbody tr{animation:gh-recap-row-in .4s ease-out both}
.gh-story-slide.is-active .gh-rekap-table tbody tr:nth-child(2){animation-delay:70ms}
.gh-story-slide.is-active .gh-rekap-table tbody tr:nth-child(3){animation-delay:140ms}
.gh-story-slide.is-active .gh-rekap-table tbody tr:nth-child(4){animation-delay:210ms}
.gh-story-slide.is-active .gh-rekap-table tbody tr:nth-child(5){animation-delay:280ms}
@keyframes gh-recap-row-in{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:none}}
@media(prefers-reduced-motion:reduce){.gh-story-slide.is-active .gh-rekap-table tbody tr{animation:none}}
.gh-recap-rating-block{width:100%;margin-top:24px;text-align:center}
.gh-recap-rating-label{margin:0 0 8px;font:800 14px Nunito,sans-serif;color:var(--gh-muted)}
.gh-recap-month-rating{display:inline-flex;flex-direction:column;align-items:center;gap:10px}
.gh-recap-month-stars{display:inline-block;position:relative;font:clamp(32px,9vw,42px)/1.2 Nunito,sans-serif;letter-spacing:2px;color:#bcc8bf;white-space:nowrap}
.gh-recap-month-stars-fill{position:absolute;left:0;top:0;overflow:hidden;color:#cb941d}
.gh-recap-month-rating-value{font:600 clamp(34px,10vw,46px)/1.2 Fredoka,sans-serif;letter-spacing:0}
.gh-recap-month-rating-value small{font:700 16px Nunito,sans-serif;color:var(--gh-muted)}
.gh-recap-rating-row{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);align-items:center;gap:20px;width:100%;max-width:640px;margin-top:24px;padding:12px 0}
.gh-recap-rating-row .gh-recap-rating-block{width:auto;margin:0;text-align:left}
.gh-recap-rating-row .gh-recap-month-rating{align-items:flex-start}
.gh-recap-rating-row .gh-recap-month-stars{font-size:clamp(21px,6vw,32px);letter-spacing:1px}
.gh-recap-rating-row .gh-recap-month-rating-value{font-size:clamp(28px,8vw,40px)}
.gh-recap-rating-row .gh-rating-stamp-wrap{width:100%;margin:0;justify-content:flex-end}
.gh-recap-rating-row .gh-rating-stamp{min-width:0;width:calc(100% - 8px);padding:13px 8px;font-size:clamp(16px,4.6vw,25px);letter-spacing:1px}
.gh-recap-month-unrated{font:700 13px Nunito,sans-serif;letter-spacing:0;color:var(--gh-muted)}
.gh-rekap-blok{width:100%;max-width:640px;margin-top:18px;padding-top:14px;
  border-top:1px solid var(--gh-line)}
.gh-rekap-label{margin:0 0 6px;font:700 11px Nunito,sans-serif;letter-spacing:1.4px;
  text-transform:uppercase;color:var(--gh-muted)}
.gh-rekap-blok .gh-story-copy{font-size:clamp(14px,1.8vw,17px)}

@media(max-height:700px){.gh-rekap-grid{margin-top:14px;gap:16px}.gh-rekap-blok{margin-top:13px}}

/* Keep the recap action within the screen, especially on short phones. */
.gh-story-slide[data-story-recap]{padding-top:18px;padding-bottom:24px}
[data-story-closing] .gh-recap-rating-row{margin:0 auto 10px;padding:8px 0}
[data-story-recap] .gh-story-closing-actions{margin-top:10px}
@media(max-height:700px){
 .gh-story-slide[data-story-recap]{padding-top:12px;padding-bottom:18px}
 [data-story-recap] .gh-rekap-table{margin-top:10px}
 [data-story-recap] .gh-rekap-table th,[data-story-recap] .gh-rekap-table td{padding:10px 12px}
 [data-wrapped-share-slide] .gh-recap-month-rating{gap:6px}
}
</style>
<style>@media(max-height:600px){.gh-story-slide[data-story-closing] .gh-recap-rating-row{padding:0;margin-bottom:6px}.gh-story-slide[data-story-closing] .gh-story-closing-note{font-size:20px;line-height:1.25}.gh-story-slide[data-story-closing] .gh-story-closing{margin-top:12px}.gh-story-slide[data-story-closing] .gh-story-closing-logo{width:85px;height:40px;margin-top:8px}.gh-story-slide[data-story-closing] .gh-story-closing-actions{gap:6px;margin-top:10px}.gh-story-slide[data-story-closing] .gh-story-return,.gh-story-slide[data-story-closing] .gh-wrapped-share-button{padding:9px 12px;font-size:11px}}</style>
<style>.gh-story-more-reports{max-width:340px;margin:12px auto 0;text-align:center;font-size:12px;line-height:1.6;color:var(--gh-muted)}.gh-story-more-reports a{color:var(--gh-green-dark);text-decoration:underline;text-underline-offset:3px;font-weight:700}@media(max-height:600px){.gh-story-more-reports{margin-top:8px;font-size:11px;line-height:1.45}.gh-story-slide[data-story-closing]{padding-top:0;padding-bottom:0}.gh-story-slide[data-story-closing] .gh-story-content{min-height:0;height:100%}}</style>
<style>
@keyframes gh-story-piece-in{from{opacity:0;transform:translateY(12px) scale(.985)}to{opacity:1;transform:translateY(0) scale(1)}}
.gh-story-slide.is-entering .gh-story-piece{animation:gh-story-piece-in .46s cubic-bezier(.22,.7,.25,1) var(--gh-piece-delay,0ms) both}
@media(prefers-reduced-motion:reduce){.gh-story-slide.is-entering .gh-story-piece{animation:none!important}}
</style>
<dialog class="gh-story" id="gh-parent-story" aria-labelledby="gh-story-label">
    <div class="gh-story-bridge" data-story-bridge hidden aria-hidden="true">
        <div class="gh-story-bridge-mark">Rekap {{ $recapLabel }}<small>Grovehill &amp; Co</small></div>
        <div class="gh-story-bridge-track"><span class="gh-story-bridge-fill"></span></div>
        <p class="gh-story-bridge-note">Menyiapkan cerita belajar {{ $storyName }}…</p>
    </div>
    <div class="gh-story-frame">
        <div class="gh-story-top"><div class="gh-story-brand" id="gh-story-label">Grovehill &amp; Co</div><div class="gh-story-header-actions"><button class="gh-story-info" type="button" data-story-info aria-label="Informasi dan cara menggunakan slide ini" aria-haspopup="dialog" aria-controls="gh-story-help"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 11v6m0-10v.1"/></svg></button><button class="gh-story-close" type="button" data-story-close aria-label="Tutup story dan lihat dashboard">×</button></div></div>

        <div class="gh-story-stage" tabindex="0" role="region" aria-label="Rekap perkembangan, geser ke atas untuk halaman berikutnya">
            <section class="gh-story-slide gh-story-cover-slide" data-tone="blue" aria-label="Cerita belajar" data-section="ringkasan">
                @include('parent.cover-art')
                <div class="gh-story-content gh-story-cover"><h2 class="gh-story-title">Perkembangan les<br>{{ $storyName }} bulan {{ $recapLabel }}.</h2>
                </div>
            </section>
            <section class="gh-story-slide gh-story-fox-slide" data-tone="mint" aria-label="Level CEFR dan kosakata" data-section="kemampuan">
                @include('parent.fox-parade')
                <div class="gh-story-content">
                    <h2 class="gh-story-title">Level dan kosakata<br>{{ $storyName }}.</h2>
                    <div class="gh-story-learning-stats">
                        <div><div class="gh-story-number level gh-cefr-{{ strtolower($cefr ?? '') }}"@if($cefr) data-cefr="{{ $cefr }}" data-cefr-sebelum="{{ $cefrBefore ?? '' }}"@endif>{{ $cefr ?? '—' }}</div><p class="gh-story-metric-label">Level CEFR</p></div>
                        <div><div class="gh-story-number"@if(! is_null($storyVocabularyAngka)) data-hitung="{{ (int) $storyVocabularyAngka }}" data-dari="{{ $previousVocabulary ?? 0 }}" data-akhiran="{{ $storyVocabularyPlus }}"@endif>{{ $storyVocabulary ?? '—' }}</div><p class="gh-story-metric-label">Total perkiraan kosakata</p></div>
                    </div>
                    @if(isset($vocabularyChange))
                        <p class="gh-story-growth gh-progress-vocabulary">{{ $vocabularyChange > 0 ? '+' : '' }}{{ number_format($vocabularyChange, 0, ',', '.') }} kosakata<span>Dari {{ number_format($previousVocabulary,0,',','.') }} bulan sebelumnya</span></p>
                    @endif
                    @if(!$cefr || $storyVocabulary === null)<p class="gh-story-note">{{ !$cefr ? 'Level CEFR belum dicatat untuk bulan ini. ' : '' }}{{ $storyVocabulary === null ? 'Total kosakata bulan ini belum dicatat.' : '' }}</p>@endif
                    @if($profile->vocabulary_is_lower_bound ?? false)<p class="gh-story-note">Tanda + menunjukkan perkiraan lebih dari angka tersebut.</p>@endif
                </div>
            </section>
            @include('parent.monthly-bloom')
            @include('parent.monthly-progress')
            <section class="gh-story-slide" data-tone="cream" aria-label="Rekap lengkap" data-section="ringkasan" data-story-recap>
                <div class="gh-story-content">
                    <h2 class="gh-story-title">Perkembangan<br>{{ $storyName }} bulan ini.</h2>

                    <table class="gh-rekap-table" aria-label="Rekap perkembangan {{ $storyName }}">
                        <thead><tr><th scope="col">Informasi</th><th scope="col">Hasil</th></tr></thead>
                        <tbody>
                            <tr><th scope="row">Level CEFR</th><td class="gh-cefr-{{ strtolower($cefr ?? '') }}">{{ $cefr ?? '—' }}</td></tr>
                            <tr><th scope="row">Perkiraan kosakata</th><td>{{ $storyVocabulary ?? '—' }}</td></tr>
                            @if($storyAchievementCount)<tr><th scope="row">Skill tercapai</th><td>{{ $storyAchievementCount }}</td></tr>@endif

                        </tbody>
                    </table>
                    @include('parent.combined-chart')

                    @php
                        $ghCatatan = $latestReport?->instructor_note ?: ($profile->summary ?? null);
                    @endphp
                    @if($ghCatatan)
                        <div class="gh-rekap-blok">
                            <p class="gh-rekap-label">Catatan instruktur</p>
                            <p class="gh-story-copy">“{{ \Illuminate\Support\Str::limit($ghCatatan, 340) }}”</p>
                            @if($latestReport?->published_on)<p class="gh-story-note">{{ $latestReport->published_on->translatedFormat('d M Y') }}.</p>@endif
                        </div>
                    @endif

                    @if($storyNext)
                        <div class="gh-rekap-blok">
                            <p class="gh-rekap-label">Langkah berikutnya</p>
                            <p class="gh-story-copy">{{ \Illuminate\Support\Str::limit($storyNext, 290) }}</p>
                            <p class="gh-story-note">Dari {{ $latestReport?->recommendation ? 'rekomendasi laporan bulan ini' : 'rencana belajar aktif' }}.</p>
                        </div>
                    @endif

                </div>
            </section>
            <section class="gh-story-slide gh-story-closing-slide" data-tone="cream" aria-label="Ucapan penutup" data-section="ringkasan" data-story-closing data-wrapped-share-slide>
                <div class="gh-story-content">
                    <div class="gh-recap-rating-row">
                    <div class="gh-recap-rating-block"><p class="gh-recap-rating-label">Rating</p>
                                @if(($monthlyBloom['average'] ?? null) !== null)
                                    <span class="gh-recap-month-rating" aria-label="{{ number_format($monthlyBloom['average'],2,',','.') }} dari 5 bintang">
                                        <span class="gh-recap-month-stars" aria-hidden="true"><span>★★★★★</span><span class="gh-recap-month-stars-fill" style="width:{{ min(100,max(0,$monthlyBloom['average']/5*100)) }}%">★★★★★</span></span>
                                        <span class="gh-recap-month-rating-value">{{ number_format($monthlyBloom['average'],2,',','.') }} <small>/ 5</small></span>
                                    </span>
                                @else
                                    <span class="gh-recap-month-unrated">Belum dinilai</span>
                                @endif
                            
                    </div>
                    @include('parent.rating-stamp')
                    </div>

                    <div class="gh-story-closing">
                        <p class="gh-story-closing-note">Makasih sudah menemani {{ $storyName }} belajar. Semoga makin pede pakai bahasa Inggris! Kita lanjut pelan-pelan, dukunganmu berarti banget.</p>
                        <img class="gh-story-closing-logo" src="{{ asset('grovehill/grovehill-logo-web.webp') }}" width="112" height="56" alt="Grovehill and Co">
                    </div>
                    <div class="gh-story-closing-actions" data-html2canvas-ignore>
                    <button type="button" class="gh-wrapped-share-button" data-wrapped-share data-html2canvas-ignore data-period="{{ $recapLabel }}" data-filename="rekap-{{ \Illuminate\Support\Str::slug($storyName) }}-{{ $recapPeriod->format('Y-m') }}.png">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 16V3m-4 4 4-4 4 4M5 12v7a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2v-7"/></svg><span>Bagikan</span>
                    </button>
                        <a class="gh-story-return gh-wrapped-print-link" href="{{ route('parent.wrapped.print', ['month'=>$recapPeriod->format('Y-m')]) }}" target="_blank" rel="noopener" data-html2canvas-ignore><svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M7 8V3h10v5M7 17H4V9h16v8h-3M7 14h10v7H7zM17 11h.01"/></svg>Cetak / PDF</a>
                        <button type="button" class="gh-story-return" data-story-close>Kembali ke dashboard</button>
                    </div>
                    <p class="gh-story-more-reports" data-html2canvas-ignore>Untuk informasi lebih lengkap, jelajahi halaman <a href="{{ route('parent.bloom') }}">Skill</a>, <a href="{{ route('parent.plan') }}">Rencana Belajar</a>, dan <a href="{{ route('parent.reports') }}">Laporan</a>.</p>
                </div>
            </section>
        </div>
    </div>
    <div class="gh-story-scroll-hint" aria-hidden="true"><span class="gh-story-finger">👇</span><span>Scroll ke bawah untuk lanjut lihat info</span><span>↓</span></div>
</dialog>
<script>
(() => {
    const dialog = document.getElementById('gh-parent-story');
    const launch = document.querySelector('[data-story-launch]');
    if (!dialog || typeof dialog.showModal !== 'function') return;
    const slides = [...dialog.querySelectorAll('.gh-story-slide')];
    const stage = dialog.querySelector('.gh-story-stage');
    const hint = dialog.querySelector('.gh-story-scroll-hint');
    const bridge = dialog.querySelector('[data-story-bridge]');
    const DIAM_MS = 4500;            // diam selama ini -> petunjuk gulir muncul
    const JEMBATAN_MS = 1250;        // lama lapisan pembuka bertahan
    let diamTimer = null, jembatanTimer = null, angkatTimer = null;
    let previousOverflow = '', current = 0, lockedUntil = 0, touch = null;
    let wheelTimer, wheelUsed = false, wheelTotal = 0;
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    // Stagger content without replacing the counters, grade stamps, chart or mascot animations.
    slides.forEach(slide => {
        const content = slide.querySelector('.gh-story-content');
        if (!content) return;
        const reveal = (element, delay) => {
            element.classList.add('gh-story-piece');
            element.style.setProperty('--gh-piece-delay', `${delay}ms`);
        };
        [...content.children].filter(element => !element.matches('style,script,dialog,.gh-progress-vocabulary,.gh-bloom-swipe-hint'))
            .forEach((element, index) => {
                const delay = Math.min(index * 65, 260);
                if (element.matches('.gh-story-closing-actions,.gh-story-learning-stats,.gh-progress-counts')) {
                    [...element.children].forEach((child, childIndex) => reveal(child, delay + childIndex * 45));
                } else {
                    reveal(element, delay);
                }
            });
        slide.querySelectorAll('.gh-monthly-bloom-list,.gh-progress-list').forEach(list => {
            [...list.children].forEach((row, index) => reveal(row, 100 + Math.min(index * 45, 180)));
        });
    });
    function show(index, reset = false) {
        const target = Math.max(0, Math.min(slides.length - 1, index));
        if (!reset && (target === current || performance.now() < lockedUntil)) return;
        current = target;
        lockedUntil = reset ? 0 : performance.now() + (reduced.matches ? 100 : 520);
        slides.forEach((slide, i) => {
            slide.style.transform = `translateY(${(i - current) * 100}%)`;
            slide.inert = i !== current;
            slide.classList.toggle('is-active', i === current);
            slide.classList.remove('is-entering');
            slide.setAttribute('aria-hidden', i === current ? 'false' : 'true');
            if (i === current) slide.scrollTop = 0;
        });
        /* Animasi masuk diputar ULANG tiap kali slide dibuka. Kelasnya dilepas
           dulu lalu dipasang lagi sesudah reflow — tanpa itu, browser
           menganggap animasinya sudah pernah jalan dan tidak mengulangnya. */
        if (!reduced.matches) {
            const aktif = slides[current];
            void aktif.offsetWidth;
            aktif.classList.add('is-entering');
            jalankanAngka(aktif);
        } else {
            jalankanAngka(slides[current]);
        }
        hint.hidden = current === slides.length - 1;
        stage.dataset.page = String(current + 1);
        mulaiDiam();
    }
    function canReadMore(direction) {
        const slide = slides[current];
        return direction > 0 ? slide.scrollTop + slide.clientHeight < slide.scrollHeight - 3 : slide.scrollTop > 3;
    }
    /* Angka kosakata naik dari 0 ke angka bulan ini, lalu BERDETAK sekali
       bersama level CEFR. Diputar ulang tiap kali slide itu dibuka, sama
       seperti animasi masuk — bukan sekali lalu mati. */
    const LAMA_HITUNG = 1100;
    const TANGGA_CEFR = ['A0', 'A1', 'A2', 'B1', 'B2', 'C1', 'C2'];
    function jalankanAngka(slide) {
        const angka = [...slide.querySelectorAll('.gh-story-learning-stats .gh-story-number')];
        if (!angka.length) return;
        const detak = () => angka.forEach(el => {
            el.classList.remove('is-detak');
            void el.offsetWidth;                 // reflow: detak bisa diulang
            el.classList.add('is-detak');
        });
        // Keduanya berjalan bersamaan dan berdetak SEKALI, setelah yang terakhir
        // selesai — supaya angka dan level mendarat berbarengan.
        let tertunda = 0;
        const selesai = () => { tertunda -= 1; if (tertunda <= 0) detak(); };

        const pencacah = slide.querySelector('[data-hitung]');
        const tingkat = slide.querySelector('[data-cefr]');

        if (reduced.matches) {
            if (pencacah) pencacah.textContent =
                (parseInt(pencacah.dataset.hitung, 10) || 0) + (pencacah.dataset.akhiran || '');
            return;
        }
        if (!pencacah && !tingkat) { setTimeout(detak, 160); return; }

        if (pencacah) {
            tertunda += 1;
            const tujuan = parseInt(pencacah.dataset.hitung, 10) || 0;
            const akhiran = pencacah.dataset.akhiran || '';
            const mulai = performance.now();
            const langkah = (waktu) => {
                const t = Math.min(1, (waktu - mulai) / LAMA_HITUNG);
                const laju = 1 - Math.pow(1 - t, 3);   // cepat di awal, melambat di ujung
                // Tanda + ditahan sampai selesai supaya angkanya tidak berkedip.
                pencacah.textContent = Math.round((parseInt(pencacah.dataset.dari, 10) || 0) + (tujuan-(parseInt(pencacah.dataset.dari, 10) || 0))*laju) + (t === 1 ? akhiran : '');
                if (t < 1) requestAnimationFrame(langkah); else selesai();
            };
            requestAnimationFrame(langkah);
        }

        if (tingkat) {
            const akhir = TANGGA_CEFR.indexOf((tingkat.dataset.cefr || '').toUpperCase());
            if (akhir > 0 && tingkat.dataset.cefrSebelum !== tingkat.dataset.cefr) {
                tertunda += 1;
                const pasang = (n) => {
                    const kode = TANGGA_CEFR[n];
                    tingkat.textContent = kode;
                    tingkat.className = tingkat.className.replace(/\s*gh-cefr-[a-z0-9]+/g, '')
                        + ' gh-cefr-' + kode.toLowerCase();
                };
                // Waktunya dibagi rata sepanjang LAMA_HITUNG, jadi tingkat berapa pun
                // selesai bersamaan dengan hitungan kosakata.
                const jeda = LAMA_HITUNG / akhir;
                let i = 0;
                pasang(0);
                const jam = setInterval(() => {
                    pasang(++i);
                    if (i >= akhir) { clearInterval(jam); selesai(); }
                }, jeda);
            }
        }
        if (tertunda === 0) setTimeout(detak, 160);
    }

    /* Petunjuk gulir muncul saat orang tua DIAM, bukan sekali di awal lalu
       hilang selamanya. Alasannya: isi laporan panjang, dan banyak yang
       berhenti di satu slide tanpa sadar masih ada lanjutannya di bawah. */
    function masihAdaLagi() {
        return current < slides.length - 1;
    }
    function sembunyikanPetunjuk() { hint.classList.remove('is-showing'); }
    function mulaiDiam() {
        clearTimeout(diamTimer);
        sembunyikanPetunjuk();
        if (!dialog.open) return;
        if (bridge && !bridge.hidden) return;      // jembatan masih menutup layar
        if (!masihAdaLagi()) return;               // sudah mentok: tak ada yang perlu ditunjuk
        diamTimer = setTimeout(() => {
            if (dialog.open && masihAdaLagi()) hint.classList.add('is-showing');
        }, DIAM_MS);
    }
    function jalankanJembatan() {
        clearTimeout(jembatanTimer); clearTimeout(angkatTimer);
        if (!bridge) { mulaiDiam(); return; }
        if (reduced.matches) { bridge.hidden = true; mulaiDiam(); return; }
        bridge.hidden = false;
        bridge.classList.remove('is-lifting');
        void bridge.offsetWidth;                   // paksa reflow: animasi mulai dari nol
        jembatanTimer = setTimeout(() => {
            bridge.classList.add('is-lifting');
            angkatTimer = setTimeout(() => { bridge.hidden = true; mulaiDiam(); }, 520);
        }, JEMBATAN_MS);
    }

    function open() {
        if (dialog.open) return;
        previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        dialog.showModal();
        show(0, true);
        wheelUsed = false; wheelTotal = 0;
        jalankanJembatan();
        stage.focus({preventScroll:true});
    }
    function close(section) { dialog.close(); if (section) { window.location.hash = section; document.getElementById(section)?.scrollIntoView({block:'start', behavior:'instant'}); } }
    dialog.addEventListener('close', () => {
        document.body.style.overflow = previousOverflow;
        clearTimeout(diamTimer); clearTimeout(jembatanTimer); clearTimeout(angkatTimer);
        sembunyikanPetunjuk();
    });
    if (launch) { launch.hidden = false; launch.addEventListener('click', open); }
    dialog.querySelectorAll('[data-story-close]').forEach(button => button.addEventListener('click', () => close('ringkasan')));
    const skillDetails = [...dialog.querySelectorAll('.gh-story-ability details')];
    skillDetails.forEach(entry => entry.addEventListener('toggle', () => {
        if (entry.open) skillDetails.forEach(other => { if (other !== entry) other.open = false; });
        const panel = entry.closest('.gh-story-skill-panel');
        panel?.classList.toggle('has-open', skillDetails.some(item => item.open));
        skillDetails.forEach(item => item.closest('.gh-story-ability')?.classList.toggle('is-selected', item.open));
        if (!entry.open) return;
        requestAnimationFrame(() => requestAnimationFrame(() => {
            if (!entry.open || !dialog.open) return;
            const slide = entry.closest('.gh-story-slide');
            const row = entry.closest('.gh-story-ability');
            const rect = row.getBoundingClientRect(), viewport = slide.getBoundingClientRect();
            const inset = rect.height > slide.clientHeight - 120 ? 82 : (slide.clientHeight - rect.height) / 2;
            slide.scrollTo({top:slide.scrollTop + rect.top - viewport.top - inset,
                behavior:reduced.matches ? 'instant' : 'smooth'});
        }));
    }));
    // Consume one wheel gesture, including its momentum, before accepting another.
    stage.addEventListener('wheel', event => {
        if (event.ctrlKey || Math.abs(event.deltaX) > Math.abs(event.deltaY)) return;
        const delta = event.deltaY * (event.deltaMode === 1 ? 16 : event.deltaMode === 2 ? stage.clientHeight : 1);
        const direction = Math.sign(delta);
        clearTimeout(wheelTimer);
        wheelTimer = setTimeout(() => { wheelUsed = false; wheelTotal = 0; }, 220);
        if (wheelUsed || performance.now() < lockedUntil) { event.preventDefault(); return; }
        if (canReadMore(direction)) return;
        event.preventDefault();
        wheelTotal += delta;
        if (Math.abs(wheelTotal) >= 40) { wheelUsed = true; show(current + Math.sign(wheelTotal)); }
    }, {passive:false});
    stage.addEventListener('touchstart', event => {
        const point = event.touches[0];
        touch = event.touches.length === 1 && !event.target.closest('button:not([data-bloom-popup-open]),a')
            ? {x:point.clientX,y:point.clientY,handled:false,up:canReadMore(1),down:canReadMore(-1)} : null;
    }, {passive:true});
    stage.addEventListener('touchmove', event => {
        if (!touch || event.touches.length !== 1) return;
        const point = event.touches[0], dx = point.clientX - touch.x, dy = touch.y - point.clientY;
        if (Math.abs(dy) <= Math.abs(dx)) return;
        // Long content remains readable; a fresh gesture at its edge turns the page.
        if (dy > 0 ? touch.up : touch.down) return;
        event.preventDefault();
        if (!touch.handled && Math.abs(dy) > 50) { touch.handled = true; show(current + Math.sign(dy)); }
    }, {passive:false});
    stage.addEventListener('touchend', () => { touch = null; }, {passive:true});
    stage.addEventListener('touchcancel', () => { touch = null; }, {passive:true});
    stage.addEventListener('keydown', event => {
        if (event.target.closest('button,a,input,select,textarea,summary,details') || event.repeat) return;
        const direction = ['ArrowDown','PageDown',' '].includes(event.key) ? 1 : ['ArrowUp','PageUp'].includes(event.key) ? -1 : 0;
        if (!direction) return;
        event.preventDefault();
        if (canReadMore(direction)) slides[current].scrollBy({top:direction * stage.clientHeight * .7,behavior:'instant'});
        else show(current + direction);
    });
    /* Setiap tanda aktivitas menyembunyikan petunjuk dan menghitung diam dari
       nol. Dipasang terpisah dari penangan geser supaya logika halaman tidak
       bercampur dengan logika petunjuk. */
    ['wheel', 'touchstart', 'pointerdown', 'keydown'].forEach(nama =>
        stage.addEventListener(nama, mulaiDiam, {passive: true}));
    slides.forEach(slide => slide.addEventListener('scroll', mulaiDiam, {passive: true}));

    // The story is the default entry; section links and report returns remain direct.
    if (!window.location.hash) open();
})();
</script>

@include('parent.share')

@include('parent.story-help')
