@php
 $language = grovehill_bahasa_pustaka();
 $guideField=static fn($obj,$key)=>$language==='en'&&trim((string)$obj->{$key.'_en'})!==''?$obj->{$key.'_en'}:$obj->{$key};
 $websiteUrl = 'https://grovehill.co.id';
 $websiteQr = null;
 try {
  $websiteQr=(new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(
   new \BaconQrCode\Renderer\RendererStyle\RendererStyle(240,4),new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
  )))->writeString($websiteUrl,\BaconQrCode\Encoder\Encoder::DEFAULT_BYTE_MODE_ECODING,\BaconQrCode\Common\ErrorCorrectionLevel::M());
  $websiteQr=preg_replace('/^<\?xml[^>]*\?>\s*/','',$websiteQr);
 } catch (\Throwable $e) { $websiteQr=null; }

 $printArticles = $printArticles ?? collect([['item'=>$item,'label'=>null,'qr'=>$qr ?? null,'address'=>$alamat ?? url('/portal/perpustakaan/'.$item->id)]]);
 $cetak = ($cetak ?? config('grovehill_info.cetak')) + ['nama'=>'Grovehill & Co','tagline'=>'English Course','lokasi'=>'','telepon'=>'','email'=>'info@example.com','situs'=>'grovehill.co.id'];
 $printTitle = $printTitle ?? $item->judulBahasa($language);
 $backUrl = $backUrl ?? route('portal.library.show',$item->id);
 $clean = static function($text) {
  $safe=e((string)$text);
  $safe=preg_replace('/\[\[\s*pustaka\s*\|\s*\d+\s*\|\s*([^\]]+?)\s*\]\]/u','<span class="reference">$1</span>',$safe);
  return preg_replace('/\[\[\s*lihat\s*\|\s*\d+\s*(?:\|\s*([^\]]*?))?\s*\]\]/u','<span class="reference">$1</span>',$safe);
 };
@endphp
<!DOCTYPE html><html lang="{{ $language }}"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>{{ $printTitle }} — Cetak</title>
<style>
@page{size:A4;margin:0}*{box-sizing:border-box}html,body{margin:0;padding:0;background:#eee;color:#18202c;font-family:Arial,Helvetica,sans-serif;font-size:9pt;line-height:1.45}
.paper{width:210mm;height:297mm;padding:14mm 15mm 12mm;background:white;display:flex;flex-direction:column;break-after:page;page-break-after:always;margin:12px auto;box-shadow:0 2px 12px #0002}.paper:last-child{break-after:auto;page-break-after:auto}.paper-header{flex:none;border-bottom:1px solid #89929d;padding-bottom:7pt;margin-bottom:9pt}.letterhead{display:flex;gap:12pt;align-items:center;margin-bottom:9pt;padding-bottom:7pt;border-bottom:2px solid #253449}.letterhead img{width:66pt;height:28pt;object-fit:contain}.brand{font-size:13pt;font-weight:bold}.contact{font-size:7pt;color:#576271;line-height:1.4}.eyebrow{font-size:7pt;color:#576271;margin-bottom:3pt}.paper h1{font-size:14pt;line-height:1.25;margin:0 0 5pt}.summary{font-size:8.5pt;margin:4pt 0 0;color:#465263}.meta{font-size:7pt;color:#576271}.continuation{display:flex;align-items:center;justify-content:space-between;gap:10pt;font-size:8pt}.continuation strong{font-size:9pt}.column-grid{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:8mm;flex:1;min-height:0;overflow:visible}.column{min-width:0;min-height:0;font-size:9pt;line-height:1.45;overflow:visible}.column>p{text-align:justify;text-align-last:left}.column>*{margin:0 0 6pt;overflow-wrap:anywhere}.column h2,.column h3{font-size:10pt;line-height:1.3;font-weight:bold;margin:4pt 0 5pt;letter-spacing:0;text-transform:none}.column ul{padding-left:13pt;margin:0 0 4pt}.column li{margin:0}.column .quote,.column .question{padding:6pt 7pt;border-left:2px solid #788798;background:#f5f6f8;font-size:9pt;line-height:1.45}.column .source{font-size:8pt;color:#576271;margin-top:3pt}.reference{font-style:italic;font-weight:600}.column figure img{max-width:100%;max-height:100mm;object-fit:contain}.column figcaption{font-size:7.5pt;color:#576271}.paper-footer{flex:none;display:flex;justify-content:space-between;align-items:flex-end;gap:10pt;border-top:1px solid #bcc2ca;padding-top:5pt;margin-top:7pt;font-size:7pt;color:#576271;line-height:1.35}.footer-info{min-width:0;overflow-wrap:anywhere}.footer-page{white-space:nowrap;text-align:right}.footer-qr svg{width:17mm;height:17mm}.footer-qr{display:flex;align-items:center;gap:5pt}.toolbar{position:fixed;z-index:20;bottom:14px;left:50%;transform:translateX(-50%);display:flex;gap:8px;background:#fff;padding:8px;border:1px solid #ddd;border-radius:12px;box-shadow:0 4px 15px #0002}.toolbar a,.toolbar button{font:600 12px Arial;padding:10px 14px;border:0;border-radius:7px;text-decoration:none;cursor:pointer;background:#edf0f4;color:#18202c}.toolbar button{background:#173157;color:white}.toolbar button:disabled{opacity:.5}.loading{position:fixed;inset:0;background:#eee;display:grid;place-items:center;z-index:15}.siap .loading{display:none}.preview{overflow:auto;padding-bottom:70px}body:not(.siap) .preview{visibility:hidden}.print-error{padding:20px;color:#a12626}
.document-ending{flex:none;width:100%;border-top:1px solid #89929d;padding-top:7pt;margin-top:10pt;font-size:8pt;line-height:1.4;break-inside:avoid}.ending-heading{display:flex;align-items:center;justify-content:space-between;gap:10pt;margin-bottom:6pt}.ending-heading h2{font-size:10pt;margin:0 0 4pt}.ending-qr{display:flex;flex-direction:column;align-items:center;text-align:center;flex:none;font-size:6.5pt;line-height:1.3}.ending-qr svg{display:block;width:23mm;height:23mm}.ending-info p{margin:4pt 0}.document-ending a{color:inherit;text-decoration:none;overflow-wrap:anywhere}.ending-contact,.ending-copyright{font-size:7pt;color:#576271}.paper.ending-only .document-ending{margin-top:8pt}.paper.ending-only .paper-footer{margin-top:auto}
@media print{.column>p{text-align:justify;text-align-last:left}html,body{background:white}.toolbar,.loading{display:none!important}.preview{padding:0;overflow:visible;visibility:visible!important}.paper{margin:0;box-shadow:none}*{-webkit-print-color-adjust:exact;print-color-adjust:exact}}
@media(prefers-reduced-motion:no-preference){.loading{transition:opacity .2s}}
.practice-print-part{break-inside:avoid;margin-bottom:10pt}.practice-print-part>p{margin:0 0 5pt;text-align:justify;text-align-last:left}.practice-answer-lines>div{height:17pt;border-bottom:0.5pt solid #aab1ba}.practice-answer-lines{margin-bottom:4pt}
</style></head><body>
<div class="loading" role="status">Menyiapkan cetakan dua kolom A4…</div><div class="preview" data-print-preview></div>
@foreach($printArticles as $entry)
 @php($article=$entry['item'])
 <template data-article>
  <header data-first-header class="paper-header">
   <div class="letterhead"><img src="{{ asset('grovehill/grovehill-logo-mono.png') }}" alt="{{ $cetak['nama'] }}"><div><div class="brand">{{ $cetak['nama'] }}</div><div class="contact">{{ $cetak['tagline'] }}<br>{{ $cetak['lokasi'] }}<br>{{ $cetak['telepon'] }} · {{ $cetak['email'] }}</div></div></div>
   @if($entry['label'] ?? null)<div class="eyebrow">{{ $entry['label'] }}</div>@endif
   <h1>{{ isset($printGuide)?$printTitle:$article->judulBahasa($language) }}</h1>
   @if(!empty($entry['meeting_numbers']))<div class="meta" style="font-size:8pt;font-weight:bold;margin-bottom:4pt">Pertemuan ke-{{ implode(', ', $entry['meeting_numbers']) }}</div>@endif
   @if(isset($printGuide))<p class="summary">{{ $language==='en'?'Follow each numbered direction and write your answer on the five lines provided. Earlier answers are your reference for the next part.':'Ikuti arahan bernomor dan tulis jawaban pada lima garis yang tersedia. Gunakan jawaban sebelumnya sebagai rujukan untuk bagian berikutnya.' }}</p><div class="meta">{{ $language==='en'?'Name: ____________________   Date: __________':'Nama: ____________________   Tanggal: __________' }}</div>@else
   <div class="meta">{{ $article->category }}@if($article->subcategory) · {{ $article->subcategory }}@endif @if($article->level) · {{ $article->level }}@endif</div>
   @if($article->ringkasBahasa($language))<p class="summary">{{ $article->ringkasBahasa($language) }}</p>@endif
   @unless($article->bahasaTersedia($language))<p class="summary">{{ $language==='en'?'English version is not yet available; the original text is shown.':'Versi Indonesia belum tersedia; teks asli ditampilkan.' }}</p>@endunless
   @endif
  </header>
  <header data-next-header class="paper-header continuation"><strong>{{ isset($printGuide)?$printTitle:$article->judulBahasa($language) }}</strong><span>{{ $cetak['nama'] }}</span></header>
  <div data-blocks>
  @if(isset($printGuide))
   @foreach($printGuide->steps as $step)
    <section class="practice-print-part" data-print-keep><p><strong>{{ $loop->iteration }}.</strong> {!! $clean($guideField($step,'instructions')) !!}</p><div class="practice-answer-lines" aria-label="{{ $language==='en'?'Five answer lines':'Lima garis jawaban' }}">@for($line=0;$line<5;$line++)<div></div>@endfor</div></section>
   @endforeach
  @else
  @foreach($article->blokBahasa($language) as $block)
   @php($type=$block['type']??'paragraph')
   @if($type==='heading')<h2>{!! $clean($block['text']??'') !!}</h2>
   @elseif($type==='subheading')<h3>{!! $clean($block['text']??'') !!}</h3>
   @elseif($type==='paragraph')<p>{!! $clean($block['text']??'') !!}</p>
   @elseif($type==='list')<ul>@foreach($block['items']??[] as $li)<li>{!! $clean($li) !!}</li>@endforeach</ul>
   @elseif($type==='quote')<div class="quote"><div>{!! $clean($block['text']??'') !!}</div>@if($block['source']??null)<div class="source">— {!! $clean($block['source']) !!}</div>@endif</div>
   @elseif($type==='question')<div class="question"><strong>{{ $language==='en'?'Think:':'Pikirkan:' }}</strong> {!! $clean($block['text']??'') !!}</div>
   @elseif($type==='image' && !empty($block['url']))<figure><img src="{{ $block['url'] }}" alt="{{ $block['caption']??'' }}">@if($block['caption']??null)<figcaption>{{ $block['caption'] }}</figcaption>@endif</figure>
   @endif
  @endforeach
  @endif
  </div>
  <footer data-footer class="paper-footer"><div class="footer-info">{{ $cetak['nama'] }} · {{ $cetak['situs'] }}<br><a href="{{ $entry['address'] }}">{{ $entry['address'] }}</a></div><div class="footer-page"></div></footer>

 </template>
@endforeach
<template data-document-ending>
<section class="document-ending">
 <div class="ending-heading"><div><h2>Tentang {{ $cetak['nama'] }}</h2><a href="{{ $websiteUrl }}">{{ $websiteUrl }}</a></div>@if($websiteQr)<div class="ending-qr" data-qr-url="{{ $websiteUrl }}">{!! $websiteQr !!}<span>Pindai untuk membuka website.</span></div>@endif</div>
 <div class="ending-info">
  <p>Bimbingan belajar bahasa Inggris di [Kota], Sulawesi Utara, melalui Les Privat dan Les Classroom. Materi cetak ini dapat digunakan untuk membaca kembali penjelasan, membahas contoh, dan berlatih bersama instruktur.</p>
  <p><strong>Website dan Pustaka:</strong> <a href="{{ $websiteUrl }}">{{ $websiteUrl }}</a> · <a href="{{ $websiteUrl }}/portal/perpustakaan">{{ $websiteUrl }}/portal/perpustakaan</a>. Masuk ke akun pelajar untuk membuka materi dan latihan.</p>
  <p><strong>Pendaftaran:</strong> <a href="{{ $websiteUrl }}/daftar">{{ $websiteUrl }}/daftar</a>. Pilih program, lengkapi data pendaftar dan nomor WhatsApp aktif, lalu tunggu konfirmasi.</p>
  <p class="ending-contact">{{ $cetak['lokasi'] }} · {{ $cetak['telepon'] }} · {{ $cetak['email'] }}</p>
  <p class="ending-copyright">© {{ date('Y') }} {{ $cetak['nama'] }}. Materi disediakan untuk keperluan belajar dan tidak untuk diperjualbelikan.</p>
 </div>
</section>
</template>
<div class="toolbar"><a href="{{ $backUrl }}">← Kembali</a><button data-print-button disabled type="button">Cetak / Simpan PDF</button></div>
<script src="{{ asset('grovehill/print-two-columns.js') }}?v=20261009-guideprint"></script>
</body></html>
