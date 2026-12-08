<x-layouts.app title="Panduan praktik - Grovehill LMS" pageTitle="Panduan Praktik">
 @php
  $english=$language==='en';
  $field=static fn($obj,$key)=>$english && trim((string)$obj->{$key.'_en'})!=='' ? $obj->{$key.'_en'} : $obj->{$key};
  $render=static function($text) { return nl2br(preg_replace_callback('/\[\[pustaka\|(\d+)\|([^\]]+)\]\]/u',static fn($m)=>'<a href="'.e(route('portal.library.show',(int)$m[1])).'" class="gh-guide-reference">'.$m[2].'</a>',e((string)$text))); };
 @endphp
 <article class="gh-guide mx-auto max-w-3xl px-4 py-6 sm:px-6" data-library-guide-flow data-guide-id="{{ $guide->id }}" data-user-id="{{ $student->id }}" data-save-url="{{ route('portal.library.guide.save',$item->id) }}" data-language="{{ $language }}">
  <input type="hidden" data-guide-csrf value="{{ csrf_token() }}">
  <script type="application/json" data-guide-state>@json($guideState)</script>
  <header class="gh-guide-head"><p class="gh-guide-eyebrow">{{ $english?'Practice guide':'Panduan praktik' }}</p><h1>{{ $field($guide,'title') }}</h1><p>{{ $item->judulBahasa($language) }}</p>@if($field($guide,'introduction'))<div class="gh-guide-intro">{!! $render($field($guide,'introduction')) !!}</div>@endif</header>
  <div class="gh-guide-toolbar"><span role="status" aria-live="polite" data-guide-save-status>{{ $english?'Not started':'Belum dimulai' }}</span></div>
  <div class="gh-guide-warning" data-guide-conflict hidden><p data-guide-conflict-text></p><div><button type="button" data-guide-keep>{{ $english?'Keep my answer':'Lanjutkan jawaban saya' }}</button><button type="button" data-guide-use-server>{{ $english?'Use saved answer':'Pakai jawaban tersimpan' }}</button><button type="button" data-guide-reload hidden>{{ $english?'Reload guide':'Muat ulang panduan' }}</button></div></div>
  @foreach($guide->steps as $step)
   <section class="gh-guide-step" data-guide-step="{{ $step->id }}">
    <label class="gh-guide-instructions" for="guide-answer-{{ $step->id }}"><strong>{{ $loop->iteration }}.</strong> {!! $render($field($step,'instructions')) !!}</label>
    @unless($loop->first)
     <div class="gh-guide-carry"><p data-guide-source="{{ $guide->steps[$loop->index-1]->id }}"></p></div>
    @endunless
    <textarea id="guide-answer-{{ $step->id }}" data-guide-answer="{{ $step->id }}" maxlength="5000" rows="1" placeholder="{{ $field($step,'placeholder') }}" autocomplete="off">{{ ((array)$guideState['answers'])[(string)$step->id] ?? '' }}</textarea>
    <p class="gh-guide-note" data-guide-input-note role="status" hidden>{{ $english?'Extra spacing was reduced. Maximum: 5,000 characters, 50 lines, one blank line, and three consecutive spaces.':'Spasi atau baris berlebihan dirapikan. Batas: 5.000 karakter, 50 baris, satu baris kosong, dan tiga spasi beruntun.' }}</p>
    <p class="gh-guide-error" data-guide-step-error hidden>{{ $english?'Write an answer before marking this part complete.':'Isi jawaban sebelum menandai bagian ini selesai.' }}</p>
   </section>
  @endforeach
  <noscript><p>Aktifkan JavaScript agar jawaban dapat tersimpan otomatis.</p></noscript>
 </article>
 <a class="gh-guide-back-fab" href="{{ $articleBackUrl }}" aria-label="{{ $english?'Back to the main article':'Kembali ke artikel utama' }}" title="{{ $english?'Back to the main article':'Kembali ke artikel utama' }}"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10.5 19.5 3 12m0 0 7.5-7.5M3 12h18"/></svg></a>
 <a class="gh-guide-print-fab" href="{{ route('portal.library.guide.print',['item'=>$item->id,'bahasa'=>$language,'auto'=>1]) }}" aria-label="{{ $english?'Print or save practice guide as PDF':'Cetak atau simpan panduan sebagai PDF' }}" title="{{ $english?'Print / Save PDF':'Cetak / Simpan PDF' }}">
        <svg fill="none" viewBox="0 0 24 24" stroke-width="1.9" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M6.72 13.829c-.24.03-.48.062-.72.096m.72-.096a42.415 42.415 0 0 1 10.56 0m-10.56 0L6.34 18m10.94-4.171c.24.03.48.062.72.096m-.72-.096L17.66 18m0 0 .229 2.523a1.125 1.125 0 0 1-1.12 1.227H7.231c-.662 0-1.18-.568-1.12-1.227L6.34 18m11.318 0h1.091A2.25 2.25 0 0 0 21 15.75V9.456c0-1.081-.768-2.015-1.837-2.175a48.055 48.055 0 0 0-1.913-.247M6.34 18H5.25A2.25 2.25 0 0 1 3 15.75V9.456c0-1.081.768-2.015 1.837-2.175a48.041 48.041 0 0 1 1.913-.247m10.5 0a48.536 48.536 0 0 0-10.5 0m10.5 0V3.375c0-.621-.504-1.125-1.125-1.125h-8.25c-.621 0-1.125.504-1.125 1.125v3.659M18 10.5h.008v.008H18V10.5Zm-3 0h.008v.008H15V10.5Z" />
        </svg>
 </a>
 <style>
        /* Reading controls slide away without moving the article layout. */
        body.gh-article-reader > header.gh-nav,
        body.gh-article-reader .gh-bottom-nav {
            transition:transform .24s cubic-bezier(.22,.61,.36,1), visibility 0s;
            will-change:transform;
        }
        body.gh-article-reader .gh-guide-back-fab,
        body.gh-article-reader .gh-guide-print-fab {
            transition:opacity .20s ease, transform .20s ease, visibility 0s;
        }
        body.gh-article-reader.gh-reading-down > header.gh-nav {
            transform:translateY(-100%);
            visibility:hidden;
            transition-delay:0s,.24s;
        }
        body.gh-article-reader.gh-reading-down .gh-bottom-nav {
            transform:translateY(100%);
            visibility:hidden;
            transition-delay:0s,.24s;
        }
        body.gh-article-reader.gh-reading-down .gh-guide-back-fab,
        body.gh-article-reader.gh-reading-down .gh-guide-print-fab {
            opacity:0;
            pointer-events:none;
            visibility:hidden;
            transition-delay:0s,0s,.20s;
        }
        @media (prefers-reduced-motion:reduce) {
            body.gh-article-reader > header.gh-nav,
            body.gh-article-reader .gh-bottom-nav,
            body.gh-article-reader .gh-guide-back-fab,
            body.gh-article-reader .gh-guide-print-fab {
                transition:none !important;
            }
        }

 .gh-guide-back-fab{position:fixed;right:16px;bottom:calc(148px + env(safe-area-inset-bottom,0px));z-index:35;width:56px;height:56px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:var(--gh-paper,#fff);color:var(--gh-ink,#173157);border:1px solid var(--gh-line,#ddd);box-shadow:0 10px 24px #0003}.gh-guide-back-fab:active{transform:scale(.94)}.gh-guide-back-fab:focus-visible{outline:3px solid var(--gh-blue,#4285c5);outline-offset:3px}
 .gh-guide-print-fab{position:fixed;right:16px;bottom:calc(82px + env(safe-area-inset-bottom,0px));z-index:35;width:56px;height:56px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;background:var(--gh-ink,#173157);color:#fff;box-shadow:0 10px 24px #0003}.gh-guide-print-fab svg{width:24px;height:24px}.gh-guide-print-fab:active{transform:scale(.94)}.gh-guide-print-fab:focus-visible{outline:3px solid var(--gh-blue,#4285c5);outline-offset:3px}
 .gh-guide{padding-bottom:110px}.gh-guide [hidden]{display:none!important}.gh-guide-head h1{font-size:25px;line-height:1.3;margin:4px 0 8px}.gh-guide-head>p:not(.gh-guide-eyebrow){font-size:13px;color:var(--gh-muted)}.gh-guide-eyebrow{font-size:11px;font-weight:700;color:var(--gh-muted);margin:0 0 5px}.gh-guide-intro,.gh-guide-instructions{font-size:14px;line-height:1.75;margin:14px 0;color:var(--gh-body)}.gh-guide-toolbar{display:flex;justify-content:space-between;gap:12px;flex-wrap:wrap;font-size:11px;color:var(--gh-muted);margin:20px 0 12px}.gh-guide-steps{display:flex;gap:7px;overflow:auto;padding:2px 0 10px}.gh-guide-steps button{flex:none;width:32px;height:32px;border:1px solid var(--gh-line);border-radius:50%;background:var(--gh-paper,#fff);font-size:12px;font-weight:700;cursor:pointer}.gh-guide-steps button[aria-current=step]{background:var(--gh-ink);color:#fff;border-color:var(--gh-ink)}.gh-guide-steps button[data-completed=true]:not([aria-current=step]){border-color:var(--gh-green-dark);color:var(--gh-green-dark)}.gh-guide-steps button:disabled{opacity:.4;cursor:default}.gh-guide-step{border-top:1px solid var(--gh-line);padding-top:16px;margin-top:7px}.gh-guide-step h2{font-size:19px;line-height:1.4;margin:0 0 8px}.gh-guide-step label{display:block;font-size:14px;font-weight:600;line-height:1.7;margin:16px 0 8px}.gh-guide-step textarea{width:100%;border:1px solid var(--gh-line);border-radius:12px;padding:12px;font:inherit;font-size:14px;line-height:1.7;color:var(--gh-ink);background:var(--gh-paper,#fff);resize:none;min-height:0;overflow:hidden}.gh-guide-step textarea:focus{outline:2px solid var(--gh-blue);outline-offset:2px}.gh-guide-note{font-size:11px;line-height:1.6;color:var(--gh-muted);margin:8px 0}.gh-guide-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:8px}.gh-guide-actions button,.gh-guide-warning button{padding:10px 13px;border:1px solid var(--gh-line);border-radius:9px;font-size:12px;font-weight:600;background:var(--gh-paper,#fff);cursor:pointer}.gh-guide-actions [data-guide-complete]{background:var(--gh-ink);color:white;border-color:var(--gh-ink)}.gh-guide-actions button:disabled{opacity:.4}.gh-guide-reference{text-decoration:underline;text-underline-offset:3px;color:var(--gh-blue-dark)}.gh-guide-warning{padding:12px;border:1px solid #e4c891;background:#fff9ed;border-radius:10px;font-size:12px;line-height:1.6;margin:12px 0}.gh-guide-warning div{display:flex;gap:8px;flex-wrap:wrap;margin-top:8px}.gh-guide-error{font-size:12px;color:#b42318}.gh-guide-finished{font-size:13px;line-height:1.6;padding:12px 0;color:var(--gh-green-dark)}.gh-guide-back{display:inline-block;font-size:12px;font-weight:600;margin-top:24px}.gh-guide-state-pending{color:#956716}.gh-guide-state-error{color:#b42318}
 </style>
 <style>[data-library-guide-flow] [data-guide-step],[data-library-guide-flow] [data-guide-step][hidden]{display:block!important} .gh-guide-step{margin-top:24px;padding-top:18px}.gh-guide-step label.gh-guide-instructions{font-weight:400;margin:0 0 12px}.gh-guide-carry{border-left:3px solid var(--gh-line);padding:8px 12px;margin:0 0 12px;font-size:13px;line-height:1.65;overflow-wrap:anywhere}.gh-guide-carry span{font-size:11px;color:var(--gh-muted)}.gh-guide-carry p{white-space:pre-wrap;margin:5px 0 0}.gh-guide-step textarea{box-sizing:border-box}.gh-guide-actions button[data-completed=true]{background:var(--gh-paper,#fff);color:var(--gh-green-dark);border-color:var(--gh-green-dark)}</style>
 <script src="{{ asset('grovehill/library-guide-flow.js') }}?v=20261009-reader" defer></script>
</x-layouts.app>
