<style>
.gh-story-cover-slide{overflow:hidden!important}
.gh-story-cover-slide .gh-story-content{position:relative;z-index:1}
.gh-cover-art{position:absolute;inset:0;overflow:hidden;pointer-events:none;contain:paint;z-index:0}
.gh-cover-art:before{content:'';position:absolute;inset:20% 4%;background:radial-gradient(ellipse,rgba(230,244,253,.94),rgba(230,244,253,0) 70%)}
.gh-cover-paper{position:absolute;width:clamp(210px,65vw,430px);aspect-ratio:1;border-radius:47% 53% 67% 33%/36% 42% 58% 64%;animation:gh-cover-paper-drift 16s ease-in-out infinite alternate;animation-play-state:paused}
.gh-cover-paper-one{right:-27%;top:-18%;background:#77b6d0;opacity:.35;transform:rotate(-24deg)}
.gh-cover-paper-one:after{content:'';position:absolute;inset:15%;border:1px solid rgba(25,66,92,.45);border-radius:inherit}
.gh-cover-paper-two{left:-30%;bottom:-22%;background:#86ba99;opacity:.4;animation-delay:-8s;transform:rotate(24deg)}
.gh-cover-paper-two:before,.gh-cover-paper-two:after{content:'';position:absolute;inset:10%;border:2px solid rgba(255,255,255,.6);border-radius:inherit}
.gh-cover-paper-two:after{inset:20%}
.gh-cover-orbit{position:absolute;width:clamp(120px,38vw,240px);aspect-ratio:1;border:1px solid rgba(50,85,114,.22);border-radius:50%;left:5%;top:7%;animation:gh-cover-orbit-turn 34s linear infinite;animation-play-state:paused}
.gh-cover-orbit:before{content:'';position:absolute;inset:13%;border:1px dashed rgba(50,85,114,.2);border-radius:50%}
.gh-cover-orbit:after{content:'';position:absolute;width:14px;height:14px;border-radius:50%;background:#d7ae54;top:12%;right:10%;box-shadow:0 0 0 6px rgba(215,174,84,.1)}
.gh-cover-wave{position:absolute;right:-10%;bottom:12%;width:55%;height:16%;border:1px solid rgba(50,85,114,.2);border-left:0;border-right:0;border-radius:50%;transform:rotate(-24deg);animation:gh-cover-wave-sway 12s ease-in-out infinite alternate;animation-play-state:paused}
.gh-cover-wave:before,.gh-cover-wave:after{content:'';position:absolute;inset:12px 0;border:1px solid rgba(50,85,114,.15);border-left:0;border-right:0;border-radius:50%}
.gh-cover-wave:after{inset:24px 0}
.gh-cover-spark{position:absolute;width:32px;height:32px;background:#d2a33b;opacity:.65;clip-path:polygon(50% 0,60% 38%,100% 50%,60% 62%,50% 100%,40% 62%,0 50%,40% 38%);animation:gh-cover-spark-breathe 5s ease-in-out infinite;animation-play-state:paused}
.gh-cover-spark-one{left:15%;bottom:20%;transform:rotate(12deg)}
.gh-cover-spark-two{right:12%;top:24%;width:20px;height:20px;animation-delay:-2.5s}
.gh-cover-dots{position:absolute;left:12%;top:28%;width:44px;height:44px;background-image:radial-gradient(circle,#356979 1.5px,transparent 2px);background-size:11px 11px;opacity:.3;transform:rotate(-12deg)}
.gh-story-cover-slide.is-active .gh-cover-art>*{animation-play-state:running}
@keyframes gh-cover-paper-drift{from{translate:0 0;rotate:-5deg}to{translate:14px 18px;rotate:9deg}}
@keyframes gh-cover-orbit-turn{to{rotate:360deg}}
@keyframes gh-cover-wave-sway{from{translate:0 0}to{translate:-12px -14px}}
@keyframes gh-cover-spark-breathe{0%,100%{scale:.82;opacity:.45}50%{scale:1.12;opacity:.75}}
@media(min-width:720px){.gh-cover-paper-one{right:-6%;top:-25%}.gh-cover-paper-two{left:-4%;bottom:-30%}.gh-cover-wave{width:35%}}
@media(prefers-reduced-motion:reduce){.gh-cover-art>*{animation:none!important}}
</style>
<div class="gh-cover-art" aria-hidden="true">
 <span class="gh-cover-paper gh-cover-paper-one"></span>
 <span class="gh-cover-paper gh-cover-paper-two"></span>
 <span class="gh-cover-orbit"></span>
 <span class="gh-cover-wave"></span>
 <span class="gh-cover-spark gh-cover-spark-one"></span>
 <span class="gh-cover-spark gh-cover-spark-two"></span>
 <span class="gh-cover-dots"></span>
</div>
