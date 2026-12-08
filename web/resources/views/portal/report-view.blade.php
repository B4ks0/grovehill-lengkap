<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=yes">
<title>Laporan {{ $report->period_month }} {{ $report->period_year }} — {{ $student->name }}</title>
<link href="https://fonts.googleapis.com/css2?family=Source+Sans+3:ital,wght@0,400;0,700;0,900;1,700;1,900&display=swap" rel="stylesheet">
<script>
(() => {
    try {
        if (sessionStorage.getItem('ghReportEntryLoading')) {
            document.documentElement.classList.add('entry-loading-pending');
        }
    } catch (error) {}
})();
</script>
<style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }
:root {
  --ink: #0c0c0c; --line: #0c0c0c; --fill: #d9d9d9; --fill-light: #ececec;
  --bar: #0c0c0c; --bar-text: #ffffff; --paper: #ffffff; --note-grey: #5a5a5a;
  --font: 'Helvetica Neue', Helvetica, Arial, sans-serif;
}
html, body { height: 100%; overflow: hidden; scrollbar-width: none; -ms-overflow-style: none; }
html::-webkit-scrollbar,
body::-webkit-scrollbar,
.content-scroll::-webkit-scrollbar,
.mobile-reader::-webkit-scrollbar,
*::-webkit-scrollbar { display: none; width: 0; height: 0; }
body { background: #e6e6e6; font-family: var(--font); color: var(--ink); line-height: 1.35; -webkit-font-smoothing: antialiased; }

/* ── Fixed header ── */
.controls {
    position: fixed; top: 0; left: 0; right: 0; z-index: 200;
    background: #fff; border-bottom: 1px solid #ddd;
    padding: 10px 16px;
    display: flex; align-items: center; gap: 10px;
}
.controls-title { font-size: 13px; font-weight: 700; flex: 1; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
.btn { width: 36px; height: 36px; padding: 0; border: none; border-radius: 999px; cursor: pointer; font-size: 12px; font-family: var(--font); font-weight: 600; flex-shrink: 0; display: inline-flex; align-items: center; justify-content: center; }
.btn svg { width: 18px; height: 18px; }
.btn-print { background: var(--ink); color: #fff; position: relative; overflow: hidden; text-indent: -999px; }
.btn-print::before { content: ''; position: absolute; left: 9px; top: 13px; width: 18px; height: 11px; border: 2px solid currentColor; border-radius: 2px; }
.btn-print::after { content: ''; position: absolute; left: 12px; top: 8px; width: 12px; height: 8px; border: 2px solid currentColor; border-bottom: 0; border-radius: 1px 1px 0 0; }
.btn-back  { background: #eee; color: #555; text-decoration: none; }
.btn-reader { width: 74px; gap: 6px; padding: 0 8px; margin-left: auto; background: #eef2ff; color: #334155; }
.btn-reader.is-active { background: #d1fae5; color: #065f46; }
.btn-reader:disabled { cursor: wait; opacity: .85; }
.reader-switch { width: 30px; height: 16px; border-radius: 999px; border: 1px solid #cbd5e1; background: #fff; padding: 2px; display: inline-flex; align-items: center; justify-content: flex-start; transition: background .18s ease, border-color .18s ease; }
.reader-knob { width: 10px; height: 10px; border-radius: 999px; background: #64748b; transition: transform .18s ease, background .18s ease; }
.reader-state { min-width: 20px; font-size: 10px; font-weight: 900; letter-spacing: .4px; line-height: 1; text-align: left; }
.btn-reader.is-active .reader-switch { background: #10b981; border-color: #059669; }
.btn-reader.is-active .reader-knob { transform: translateX(14px); background: #fff; }
.zoom-controls { display: flex; align-items: center; gap: 4px; }
.btn-zoom { width: 34px; height: 34px; padding: 0; border: 1px solid #ddd; border-radius: 999px; background: #f5f5f5; cursor: pointer; font-size: 14px; font-weight: 700; line-height: 1; display: inline-flex; align-items: center; justify-content: center; }
.btn-zoom:hover { background: #e8e8e8; }
.zoom-pct { font-size: 12px; font-weight: 700; color: #555; min-width: 38px; text-align: center; }
#btn-zoom-out, #btn-zoom-fit { font-size: 0; }
#btn-zoom-out::before { content: '-'; font-size: 18px; line-height: 1; }
#btn-zoom-fit::before { content: ''; width: 13px; height: 13px; border: 2px solid currentColor; border-radius: 3px; }

.mode-loading {
    position: fixed;
    inset: 0;
    z-index: 150;
    display: grid;
    place-items: center;
    background: #fff;
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
    transition: opacity .32s ease, visibility 0s linear .32s;
}
.mode-loading.is-visible {
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
    transition: opacity .32s ease, visibility 0s;
}
body.mode-switching {
    background: #fff !important;
    overflow: hidden !important;
}
body.mode-switching .content-scroll,
body.mode-switching .mobile-reader {
    visibility: hidden !important;
}
html.entry-loading-pending,
html.entry-loading-pending body {
    background: #fff !important;
    overflow: hidden !important;
}
html.entry-loading-pending .controls,
html.entry-loading-pending .content-scroll,
html.entry-loading-pending .mobile-reader {
    visibility: hidden !important;
}
html.entry-loading-pending .mode-loading {
    z-index: 2147483647;
    opacity: 1;
    visibility: visible;
    pointer-events: auto;
    transition: none;
}
body.entry-loading-cover .mode-loading {
    z-index: 2147483647;
}
.mode-squircle {
    width: 54px;
    height: 54px;
    border-radius: 18px;
    background: var(--gh-loader-green, #54b948);
    animation: squircle-spin .9s linear infinite, squircle-color 1.5s steps(1, end) infinite;
}
@keyframes squircle-spin {
    to { transform: rotate(360deg); }
}
@keyframes squircle-color {
    0%, 33% { background: #54b948; }
    34%, 66% { background: #29a9df; }
    67%, 100% { background: #f5b61e; }
}

/* ── PDF Viewer canvas ── */
.content-scroll {
    position: fixed; top: 48px; left: 0; right: 0; bottom: 0;
    overflow: hidden; background: #e0e0e0;
    cursor: grab; user-select: none; -webkit-user-select: none;
    touch-action: none;
}
.content-scroll.dragging { cursor: grabbing; }
.pages-wrapper {
    display: flex; flex-direction: column; gap: 20px; align-items: center;
    padding: 20px 20px 40px;
    transform-origin: 0 0; will-change: transform;
}
.page { width: 210mm; min-height: 297mm; background: var(--paper); padding: 10mm 11mm 8mm; box-shadow: 0 4px 20px rgba(0,0,0,0.18); position: relative; }

@media (max-width: 560px) {
  .controls { padding: 7px 8px; gap: 7px; }
  .controls-title { display: none; }
  .btn { width: 34px; height: 34px; }
  .btn-reader { width: 74px; }
  .btn-zoom { width: 32px; height: 32px; }
  .zoom-pct { min-width: 34px; font-size: 11px; }
  .pages-wrapper { padding: 20px 0 40px; }
}

/* Mobile reading mode */
html.reader-mode,
body.reader-mode { height: auto; overflow-y: auto; overflow-x: hidden; }
body.reader-mode { background: #f8fafc; }
body.reader-mode .content-scroll { display: none; }
body.reader-mode .zoom-controls { display: none; }
.mobile-reader { display: none; min-height: 100vh; padding: 68px 14px 26px; background: #f8fafc; }
body.reader-mode .mobile-reader { display: block; }
.reader-shell { max-width: 720px; margin: 0 auto; }
.reader-kicker { font-size: 11px; font-weight: 900; text-transform: uppercase; letter-spacing: .5px; color: #64748b; }
.reader-title { margin-top: 6px; font-size: 24px; line-height: 1.12; font-weight: 900; color: #0f172a; }
.reader-sub { margin-top: 6px; font-size: 13px; line-height: 1.5; color: #64748b; }
.reader-card { margin-top: 12px; background: #fff; border: 1px solid #e2e8f0; border-radius: 12px; padding: 14px; box-shadow: 0 1px 4px rgba(15,23,42,.06); }
.reader-card h2 { font-size: 14px; font-weight: 900; color: #0f172a; margin-bottom: 10px; }
.reader-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
.reader-field { border-top: 1px solid #f1f5f9; padding-top: 9px; }
.reader-label { display: block; font-size: 10px; font-weight: 900; color: #94a3b8; text-transform: uppercase; letter-spacing: .4px; }
.reader-value { display: block; margin-top: 3px; font-size: 13px; line-height: 1.45; color: #1e293b; font-weight: 700; word-break: break-word; }
.reader-score-grid { display: grid; grid-template-columns: repeat(2, minmax(0,1fr)); gap: 8px; }
.reader-score { display: flex; align-items: center; justify-content: space-between; gap: 10px; border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px; }
.reader-score span:first-child { font-size: 12px; color: #64748b; font-weight: 800; }
.reader-score span:last-child { font-size: 16px; color: #0f172a; font-weight: 900; }
.reader-body { font-size: 13px; line-height: 1.7; color: #334155; white-space: pre-wrap; }
.reader-cando { display: flex; flex-direction: column; gap: 9px; }
.reader-cando-item { border: 1px solid #e2e8f0; border-radius: 10px; padding: 10px; }
.reader-cando-head { display: flex; align-items: center; justify-content: space-between; gap: 10px; font-size: 12px; font-weight: 900; color: #0f172a; }
.reader-pill { display: inline-flex; align-items: center; justify-content: center; border-radius: 999px; padding: 3px 8px; font-size: 10px; font-weight: 900; background: #e2e8f0; color: #475569; }
.reader-pill.ok { background: #d1fae5; color: #065f46; }
.reader-cando-desc { margin-top: 6px; font-size: 12px; line-height: 1.55; color: #475569; }
/* ---- Akordeon can-do: satu terbuka, yang lain menutup sendiri ---- */
.reader-cando-item { padding: 0; overflow: hidden; transition: border-color .2s ease, box-shadow .2s ease; }
.reader-cando-item.open { border-color: #cbd5e1; box-shadow: 0 2px 8px rgba(15,23,42,.07); }
.reader-cando-head { width: 100%; margin: 0; padding: 10px; background: none; border: 0;
  font-family: inherit; text-align: left; cursor: pointer; -webkit-tap-highlight-color: transparent; }
.reader-cando-head:focus-visible { outline: 2px solid #0f766e; outline-offset: -2px; border-radius: 10px; }
.reader-cando-right { display: inline-flex; align-items: center; gap: 8px; flex-shrink: 0; }
.reader-cando-caret { width: 14px; height: 14px; color: #94a3b8; flex-shrink: 0;
  transition: transform .3s cubic-bezier(.4,0,.2,1); }
.reader-cando-item.open .reader-cando-caret { transform: rotate(180deg); }
/* Tinggi otomatis TETAP bisa dianimasikan lewat grid 0fr -> 1fr. */
.reader-cando-panel { display: grid; grid-template-rows: 0fr;
  transition: grid-template-rows .32s cubic-bezier(.4,0,.2,1); }
.reader-cando-item.open .reader-cando-panel { grid-template-rows: 1fr; }
.reader-cando-panel > div { overflow: hidden; }
.reader-cando-inner { padding: 0 10px 10px; }
.reader-cando-inner .reader-cando-desc { margin-top: 0; }
.reader-cando-inner .reader-cando-desc + .reader-cando-desc { margin-top: 6px; }
@media (prefers-reduced-motion: reduce) {
  .reader-cando-panel, .reader-cando-caret, .reader-cando-item { transition: none; }
}
@media (min-width: 640px) {
  .reader-score-grid { grid-template-columns: repeat(4, minmax(0,1fr)); }
}

/* ── Report styles (same as Django template) ── */
.wordmark { font-family: 'Source Sans 3', 'Helvetica Neue', Helvetica, Arial, sans-serif; font-weight: 700; font-style: italic; font-size: 38pt; letter-spacing: -0.5px; line-height: 1; display: inline-flex; align-items: flex-start; gap: 2px; }
.wordmark sup { font-size: 9pt; font-weight: 700; transform: translateY(2px); }
.report-subtitle { font-size: 13pt; font-weight: 700; margin-top: 3mm; letter-spacing: -0.2px; }
.brand-tagline { font-family: 'Source Sans 3', sans-serif; font-size: 8.5pt; font-weight: 500; font-style: italic; letter-spacing: 0.8px; color: #4a4a4a; margin-top: 1mm; padding-left: 1mm; }
.brand-contact { display: flex; flex-direction: column; gap: 0.8mm; font-size: 7.5pt; color: #555; text-align: left; min-width: 70mm; }
.brand-contact .bc-row { display: flex; align-items: flex-start; gap: 1.5mm; line-height: 1.25; justify-content: flex-end; }
.brand-contact .bc-row span { text-align: right; }
.brand-contact .bc-ico { width: 10px; height: 10px; flex-shrink: 0; color: #555; margin-top: 1px; }
.header-right { display: flex; flex-direction: column; align-items: flex-end; gap: 3mm; }
.header-row { display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 3mm; }
.program-box { border: 1px solid var(--line); padding: 1.8mm 8mm; font-size: 9pt; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; background: var(--fill); min-width: 55mm; text-align: center; margin-top: 8mm; }
.note-block { font-size: 7pt; line-height: 1.5; color: var(--note-grey); margin: 1mm 0 3mm; text-align: justify; display: flex; gap: 4mm; }
.note-block .lbl { font-weight: 700; color: var(--ink); font-size: 7.5pt; flex-shrink: 0; }
.field-label { font-size: 8.5pt; font-weight: 500; white-space: nowrap; }
.field-value { border: 1px solid var(--line); background: var(--fill); padding: 1.5mm 2.5mm; font-size: 8.5pt; font-weight: 500; min-height: 6mm; flex: 1; }
.sec-bar { background: var(--bar); color: var(--bar-text); font-size: 10pt; font-weight: 700; padding: 1.5mm 2.5mm; letter-spacing: 0.2px; margin: 2mm 0 2.5mm; }
.full-rows { display: flex; flex-direction: column; gap: 2mm; }
.detail-row { display: flex; align-items: stretch; gap: 2mm; }
.detail-row .field-label { width: 32mm; flex-shrink: 0; display: flex; align-items: center; font-size: 8.5pt; font-weight: 500; }
.detail-row .field-value { flex: 1; }
.row-3 { display: flex; gap: 4mm; }
.row-3 .detail-row { flex: 1; }
.row-3 .detail-row.narrow { flex: 0 0 78mm; }
.row-3 .detail-row.narrow .field-label { width: 32mm; }
.results-wrap { display: flex; align-items: center; gap: 2mm; flex-wrap: nowrap; margin-bottom: 3mm; }
.score-chip { display: flex; align-items: center; gap: 1.2mm; flex-shrink: 0; }
.score-chip .lbl { font-size: 8pt; font-weight: 500; }
.score-chip .lbl.tight { max-width: 14mm; line-height: 1.1; font-size: 7pt; font-weight: 600; }
.score-box { border: 1px solid var(--line); background: var(--fill); width: 9mm; height: 7mm; display: flex; align-items: center; justify-content: center; font-size: 9pt; font-weight: 700; }
.score-box.wide { width: 11mm; }
.score-box.auto { background: #ececec; }
.comments-row { display: grid; grid-template-columns: 1fr 70mm; gap: 4mm; margin-top: 1mm; margin-bottom: 2mm; align-items: stretch; }
.comments-box { border: 1px solid var(--line); min-height: 42mm; display: flex; flex-direction: column; }
.comments-box .comments-head { background: var(--bar); color: var(--bar-text); font-size: 8.5pt; font-weight: 700; padding: 1.5mm 2.5mm; }
.comments-body { padding: 2mm 2.5mm; font-size: 8pt; line-height: 1.55; flex: 1; white-space: pre-wrap; }
.sig-cluster { display: grid; grid-template-columns: 1fr; padding-top: 0; text-align: left; }
.sig-cluster .loc-date { font-size: 8.5pt; font-weight: 500; margin-bottom: 1mm; text-align: center; }
.stamp-sig-stack { position: relative; width: 100%; display: flex; flex-direction: column; align-items: center; min-height: 0; }
.sig-cluster .sig-line-merged { width: 60mm; min-height: 2mm; margin: 0 auto; border-top: 1px solid #333; }
.sig-cluster .sig-name { font-size: 8pt; font-weight: 600; margin-top: 1mm; text-align: center; line-height: 1.1; }
.footer-divider { border-top: 1px solid var(--line); margin-top: 2mm; padding-top: 4mm; }
.partners-row { display: flex; justify-content: center; align-items: center; margin-bottom: 3mm; }
.partner-slot { display: flex; align-items: center; justify-content: center; height: 28mm; width: 120mm; }
.partner-slot img { max-width: 100%; max-height: 100%; object-fit: contain; }
.validity-note { border-top: 1px solid #bbb; padding-top: 2mm; font-size: 7pt; color: #555; text-align: center; }
.page-num { position: absolute; bottom: 6mm; right: 11mm; font-size: 7pt; color: #999; }
.section-block { margin-bottom: 4mm; }
.cando-table { width: 100%; border-collapse: collapse; font-size: 8.5pt; }
.cando-table th, .cando-table td { border: 1px solid var(--line); padding: 1.8mm 2.5mm; vertical-align: middle; }
.cando-table th { background: var(--fill); font-size: 8pt; font-weight: 700; text-align: left; }
.cando-table th.center, .cando-table td.center { text-align: center; }
.tick { display: inline-block; width: 4mm; height: 4mm; border: 1px solid var(--line); background: #fff; vertical-align: middle; position: relative; }
.tick.checked::after { content: '✓'; position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; font-size: 9pt; font-weight: 900; }
.two-col-notes { display: grid; grid-template-columns: 1fr 1fr; gap: 3mm; }
.note-card { border: 1px solid var(--line); display: flex; flex-direction: column; }
.note-card .head { background: var(--bar); color: var(--bar-text); font-size: 9pt; font-weight: 700; padding: 1.5mm 2.5mm; }
.note-card .body { padding: 2mm 2.5mm; font-size: 8pt; line-height: 1.55; min-height: 35mm; white-space: pre-wrap; }

@media print {
  * { -webkit-print-color-adjust: exact !important; print-color-adjust: exact !important; }
  .mobile-reader { display: none !important; }
  .controls, .content-scroll { position: static !important; }
  .controls { display: none !important; }
  html, body { height: auto !important; overflow: visible !important; }
  .content-scroll { overflow: visible !important; display: block !important; }
  .pages-wrapper { padding: 0; gap: 0; display: block; }
  .page { box-shadow: none !important; page-break-after: always; break-after: page; margin: 0; width: 210mm !important; transform: none !important; }
  .page:last-child { page-break-after: auto; }
  .sec-bar, .note-card .head { background: var(--bar) !important; color: var(--bar-text) !important; }
  .field-value, .score-box, .program-box, .cando-table th { background: var(--fill) !important; }
  .score-box.auto { background: #ececec !important; }
}
@page { size: A4 portrait; margin: 0; }
</style>
</head>
<body>

@php
    $scores    = is_string($report->score_summary) ? json_decode($report->score_summary, true) : ($report->score_summary ?? []);
    $candoData = is_string($report->can_do)         ? json_decode($report->can_do, true)         : ($report->can_do ?? []);
    $package   = $student->package ? strtoupper($student->package) : 'REGULER';
    $namaGuru  = $report->nama_guru ?: 'Instruktur Grovehill';
    $lembaga   = $report->nama_lembaga ?: 'Grovehill & Co';
@endphp

<div class="controls" id="gh-controls">
  <span class="controls-title">{{ $student->name }} — {{ $report->period_month }} {{ $report->period_year }}</span>
  <div class="zoom-controls">
    <button class="btn-zoom" id="btn-zoom-out" title="Zoom out" aria-label="Zoom out">−</button>
    <span class="zoom-pct" id="zoom-pct">100%</span>
    <button class="btn-zoom" id="btn-zoom-in" title="Zoom in" aria-label="Zoom in">+</button>
    <button class="btn-zoom" id="btn-zoom-fit" title="Fit to screen" aria-label="Fit to screen">Fit</button>
  </div>
  <button class="btn btn-reader" id="btn-reader-mode" title="Mode baca mobile: OFF (PDF viewer)" aria-label="Mode baca mobile off, PDF viewer" aria-pressed="false">
    <span class="reader-switch" aria-hidden="true"><span class="reader-knob"></span></span>
    <span class="reader-state" id="reader-state">OFF</span>
  </button>
  <a href="{{ route('portal.reports') }}" class="btn btn-back" title="Kembali ke daftar laporan" aria-label="Kembali ke daftar laporan">
    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
      <path d="M19 12H5"/>
      <path d="m12 19-7-7 7-7"/>
    </svg>
  </a>
  <button class="btn btn-print" onclick="window.print()" title="Cetak / PDF" aria-label="Cetak / PDF">Cetak</button>
</div>

<div class="mode-loading" id="mode-loading" aria-hidden="true">
  <div class="mode-squircle"></div>
</div>

<div class="content-scroll" id="gh-scroll">
<div class="pages-wrapper">

{{-- ══════════════ PAGE 1 ══════════════ --}}
<div class="page" id="page1">
  <div class="header-row">
    <div>
      <div class="wordmark">Grovehill &amp; Co</div>
      <div class="brand-tagline">English Course</div>
      <div class="report-subtitle">Laporan Pembelajaran Siswa</div>
    </div>
    <div class="header-right">
      <div class="program-box">{{ $package }}</div>
      <div class="brand-contact">
        <div class="bc-row">
          <svg class="bc-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>
          <span>[Alamat disensor], [Kelurahan], Kec. [Kecamatan], Kota [Kota], Sulawesi Utara</span>
        </div>
        <div class="bc-row">
          <svg class="bc-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.13.96.37 1.9.72 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.91.35 1.85.59 2.81.72A2 2 0 0 1 22 16.92z"/></svg>
          <span>6280000000000</span>
        </div>
        <div class="bc-row">
          <svg class="bc-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
          <span>info@example.com</span>
        </div>
      </div>
    </div>
  </div>

  <div class="note-block">
    <span class="lbl">CATATAN</span>
    <span>Laporan ini merangkum perkembangan kemampuan berbahasa Inggris siswa selama satu periode pembelajaran. Penilaian didasarkan pada partisipasi kelas, kuis, tugas tertulis, dan asesmen lisan. Hasil ini bersifat formatif dan ditujukan sebagai panduan pengembangan.</span>
  </div>

  <div class="detail-row" style="margin-bottom:3mm;align-items:center;">
    <span class="field-label">Nomor Laporan</span>
    <span class="field-value" style="flex:0 0 40mm;letter-spacing:0.5px;">{{ $report->report_number }}</span>
    <span class="field-label" style="width:auto;white-space:nowrap;margin-left:4mm;">Tanggal</span>
    <span class="field-value" style="flex:1;">{{ $report->published_on ? \Carbon\Carbon::parse($report->published_on)->format('d M Y') : '—' }}</span>
    <span class="field-label" style="width:auto;white-space:nowrap;margin-left:4mm;">ID Siswa</span>
    <span class="field-value" style="flex:0 0 28mm;letter-spacing:0.5px;">{{ $student->backend_student_id ?? '—' }}</span>
  </div>

  <div class="sec-bar">Data Siswa</div>
  <div class="full-rows">
    <div class="detail-row">
      <span class="field-label">Nama Panggilan</span>
      <span class="field-value">{{ strtoupper($student->nickname ?? '—') }}</span>
    </div>
    <div class="detail-row">
      <span class="field-label">Nama Lengkap</span>
      <span class="field-value">{{ strtoupper($student->name) }}</span>
    </div>
    <div class="row-3">
      <div class="detail-row narrow">
        <span class="field-label">Jenis Kelamin</span>
        <span class="field-value">{{ in_array(strtoupper((string) $student->gender), ['L', 'M', 'MALE'], true) ? (app()->getLocale() === 'en' ? 'Male' : 'Laki-laki') : (in_array(strtoupper((string) $student->gender), ['P', 'F', 'FEMALE'], true) ? (app()->getLocale() === 'en' ? 'Female' : 'Perempuan') : '—') }}</span>
      </div>
      <div class="detail-row">
        <span class="field-label">Kelas / Program</span>
        <span class="field-value">{{ $package }}</span>
      </div>
    </div>
    <div class="detail-row">
      <span class="field-label">Domisili</span>
      <span class="field-value">{{ $student->domicile ?? '—' }}</span>
    </div>
    <div class="detail-row">
      <span class="field-label">Instruktur</span>
      <span class="field-value">{{ $namaGuru }}</span>
    </div>
    <div class="row-3" style="margin-top:2mm;border-top:1px dashed #ccc;padding-top:2mm;">
      <div class="detail-row" style="flex:1;">
        <span class="field-label">Nama Wali</span>
        <span class="field-value">{{ $student->guardian_name ?? '—' }}</span>
      </div>
      <div class="detail-row narrow">
        <span class="field-label">Hubungan</span>
        <span class="field-value">{{ $report->hubungan_wali ?: 'Orang Tua' }}</span>
      </div>
    </div>
    <div class="detail-row">
      <span class="field-label">No. Telp / WA</span>
      <span class="field-value">{{ $student->phone ?? '—' }}</span>
    </div>
    <div class="detail-row">
      <span class="field-label">Periode Belajar</span>
      <span class="field-value">{{ $report->periode_belajar ?: $report->period_month . ' ' . $report->period_year }}</span>
    </div>
  </div>

  <div class="sec-bar" style="margin-top:4mm;">Hasil Pembelajaran</div>
  <div class="results-wrap">
    <div class="score-chip"><span class="lbl">Listening</span><span class="score-box">{{ $report->listening_grade ?? '—' }}</span></div>
    <div class="score-chip"><span class="lbl">Reading</span><span class="score-box">{{ $report->reading_grade ?? '—' }}</span></div>
    <div class="score-chip"><span class="lbl">Writing</span><span class="score-box">{{ $report->writing_grade ?? '—' }}</span></div>
    <div class="score-chip"><span class="lbl">Speaking</span><span class="score-box">{{ $report->speaking_grade ?? '—' }}</span></div>
    <div class="score-chip"><span class="lbl">Grammar</span><span class="score-box">{{ $report->grammar_grade ?? '—' }}</span></div>
    <div class="score-chip"><span class="lbl">Vocabulary</span><span class="score-box">{{ $report->vocabulary_grade ?? '—' }}</span></div>
    <div class="score-chip"><span class="lbl tight">Level CEFR</span><span class="score-box wide">{{ $report->cefr_level }}</span></div>
  </div>

  <div class="sec-bar" style="margin-top:4mm;">Overall <span style="font-weight:400;font-size:8pt;opacity:0.75;">— dihitung otomatis</span></div>
  <div class="results-wrap" style="margin-bottom:2mm;">
    <div class="score-chip"><span class="lbl">Nilai Akhir</span><span class="score-box wide auto" style="font-weight:900;">{{ $report->final_grade ?? '—' }}</span></div>
    <div class="score-chip"><span class="lbl">Predikat</span><span class="score-box auto" style="width:32mm;">{{ $report->predikat ?? '—' }}</span></div>
    <div class="score-chip"><span class="lbl">Status</span><span class="score-box auto" style="width:auto;padding:0 3mm;">{{ $report->status_level ?? '—' }}</span></div>
    <div class="score-chip"><span class="lbl">Target</span><span class="score-box wide auto">{{ $report->target_level ?? '—' }}</span></div>
  </div>

  <div class="comments-row">
    <div>
      <div class="comments-box">
        <div class="comments-head">Catatan Instruktur</div>
        <div class="comments-body">{{ $report->catatan_instruktur ?? '—' }}</div>
      </div>
    </div>
    <div class="sig-cluster">
      <div class="loc-date">@php
        $tgl = $report->tanggal_pengesahan ?? '';
        try { $tgl = $tgl ? \Carbon\Carbon::parse($tgl)->format('d M Y') : ''; } catch (\Throwable $e) { /* teks bebas, pakai apa adanya */ }
      @endphp{{ $tgl ?: $report->period_month . ' ' . $report->period_year }}</div>
      <div class="stamp-sig-stack" style="min-height:28mm;">
        <img src="{{ asset('grovehill/ttd.png') }}" alt="ttd" style="height:26mm;display:block;margin:0 auto -4mm;object-fit:contain;">
      </div>
      <div class="sig-line-merged"></div>
      <div class="sig-name">{{ $namaGuru }}</div>
      <div style="font-size:7.5pt;color:#555;text-align:center;margin-top:1mm;">Instruktur</div>
    </div>
  </div>

  <div class="footer-divider">
    <div class="partners-row">
      <div class="partner-slot">
        <img src="{{ asset('grovehill/grovehill-logo.png') }}" alt="Grovehill &amp; Co">
      </div>
    </div>
    <div class="validity-note">Laporan ini adalah dokumen resmi Grovehill &amp; Co. Tidak berlaku tanpa tanda tangan yang sah.</div>
  </div>
  <div class="page-num">1 / 2</div>
</div>

{{-- ══════════════ PAGE 2 ══════════════ --}}
<div class="page" id="page2">
  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:4mm;padding-bottom:2mm;border-bottom:1.5px solid var(--ink);">
    <span style="font-family:'Source Sans 3',sans-serif;font-size:12pt;font-weight:900;font-style:italic;">Grovehill &amp; Co</span>
    <span style="font-size:8pt;color:#555;">{{ $student->name }} — {{ $report->period_month }} {{ $report->period_year }}</span>
  </div>

  <div class="section-block">
    <div class="sec-bar">Can-Do Statements — Kemampuan yang Dicapai ({{ $report->cefr_level }})</div>
    <table class="cando-table">
      <thead>
        <tr>
          <th style="width:6%;" class="center">No.</th>
          <th style="width:50%;">Deskripsi Kemampuan</th>
          <th style="width:14%;" class="center">Skill</th>
          <th style="width:12%;" class="center">Tercapai</th>
          <th>Catatan</th>
        </tr>
      </thead>
      <tbody>
        @forelse ($candoData as $i => $item)
        <tr>
          <td class="center">{{ $i + 1 }}</td>
          <td>{{ is_array($item) ? ($item['desc'] ?? $item['description'] ?? '') : $item }}</td>
          <td class="center">{{ is_array($item) ? ($item['skill'] ?? '') : '' }}</td>
          <td class="center"><span class="tick {{ (is_array($item) && ($item['status'] ?? '') === 'ok') ? 'checked' : '' }}"></span></td>
          <td>{{ is_array($item) ? ($item['notes'] ?? '') : '' }}</td>
        </tr>
        @empty
        <tr><td colspan="5" style="text-align:center;color:#999;font-size:8pt;padding:4mm;">Belum ada can-do statements</td></tr>
        @endforelse
      </tbody>
    </table>
  </div>

  <div class="two-col-notes">
    <div class="note-card">
      <div class="head">Catatan &amp; Perkembangan</div>
      <div class="body">{{ $report->instructor_note ?? '—' }}</div>
    </div>
    <div class="note-card">
      <div class="head">Rekomendasi &amp; Target Berikutnya</div>
      <div class="body">{{ $report->recommendation ?? '—' }}</div>
    </div>
  </div>

  <div class="page-num">2 / 2</div>
</div>

</div>{{-- /pages-wrapper --}}
</div>{{-- /content-scroll --}}

<main class="mobile-reader" id="mobile-reader">
  <div class="reader-shell">
    <div class="reader-kicker">Laporan pembelajaran</div>
    <h1 class="reader-title">{{ $student->name }}</h1>
    <p class="reader-sub">{{ $report->period_month }} {{ $report->period_year }} · {{ $package }}</p>

    <section class="reader-card">
      <h2>Data Siswa</h2>
      <div class="reader-grid">
        <div class="reader-field">
          <span class="reader-label">Nama panggilan</span>
          <span class="reader-value">{{ $student->nickname ?? '-' }}</span>
        </div>
        <div class="reader-field">
          <span class="reader-label">ID siswa</span>
          <span class="reader-value">{{ $student->backend_student_id ?? '-' }}</span>
        </div>
        <div class="reader-field">
          <span class="reader-label">Wali</span>
          <span class="reader-value">{{ $student->guardian_name ?? '-' }}</span>
        </div>
        <div class="reader-field">
          <span class="reader-label">Kontak</span>
          <span class="reader-value">{{ $student->phone ?? '-' }}</span>
        </div>
        <div class="reader-field" style="grid-column:1/-1;">
          <span class="reader-label">Domisili</span>
          <span class="reader-value">{{ $student->domicile ?? '-' }}</span>
        </div>
      </div>
    </section>

    <section class="reader-card">
      <h2>Hasil Pembelajaran</h2>
      <div class="reader-score-grid">
        <div class="reader-score"><span>Listening</span><span>{{ $report->listening_grade ?? '-' }}</span></div>
        <div class="reader-score"><span>Reading</span><span>{{ $report->reading_grade ?? '-' }}</span></div>
        <div class="reader-score"><span>Writing</span><span>{{ $report->writing_grade ?? '-' }}</span></div>
        <div class="reader-score"><span>Speaking</span><span>{{ $report->speaking_grade ?? '-' }}</span></div>
        <div class="reader-score"><span>Grammar</span><span>{{ $report->grammar_grade ?? '-' }}</span></div>
        <div class="reader-score"><span>Vocabulary</span><span>{{ $report->vocabulary_grade ?? '-' }}</span></div>
        <div class="reader-score"><span>CEFR</span><span>{{ $report->cefr_level ?? '-' }}</span></div>
        <div class="reader-score"><span>Akhir</span><span>{{ $report->final_grade ?? '-' }}</span></div>
      </div>
    </section>

    <section class="reader-card">
      <h2>Ringkasan</h2>
      <div class="reader-grid">
        <div class="reader-field">
          <span class="reader-label">Tanggal</span>
          <span class="reader-value">{{ $report->published_on ? \Carbon\Carbon::parse($report->published_on)->format('d M Y') : '-' }}</span>
        </div>
        <div class="reader-field">
          <span class="reader-label">Predikat</span>
          <span class="reader-value">{{ $report->predikat ?? '-' }}</span>
        </div>
        <div class="reader-field">
          <span class="reader-label">Status level</span>
          <span class="reader-value">{{ $report->status_level ?? '-' }}</span>
        </div>
        <div class="reader-field">
          <span class="reader-label">Target</span>
          <span class="reader-value">{{ $report->target_level ?? '-' }}</span>
        </div>
        <div class="reader-field" style="grid-column:1/-1;">
          <span class="reader-label">Instruktur</span>
          <span class="reader-value">{{ $namaGuru }}</span>
        </div>
      </div>
    </section>

    <section class="reader-card">
      <h2>Catatan Instruktur</h2>
      <div class="reader-body">{{ $report->catatan_instruktur ?? '-' }}</div>
    </section>

    <section class="reader-card">
      <h2>Can-Do Statements</h2>
      <div class="reader-cando">
        @forelse ($candoData as $item)
          @php
            $itemDesc = is_array($item) ? ($item['desc'] ?? $item['description'] ?? '') : $item;
            $itemSkill = is_array($item) ? ($item['skill'] ?? 'Skill') : 'Skill';
            $itemStatus = is_array($item) ? ($item['status'] ?? '') : '';
            $itemNotes = is_array($item) ? ($item['notes'] ?? '') : '';
          @endphp
          <div class="reader-cando-item" data-cando>
            <button type="button" class="reader-cando-head" data-cando-head aria-expanded="false">
              <span>{{ $itemSkill ?: 'Skill' }}</span>
              <span class="reader-cando-right">
                <span class="reader-pill {{ $itemStatus === 'ok' ? 'ok' : '' }}">{{ $itemStatus === 'ok' ? 'Tercapai' : 'Proses' }}</span>
                <svg class="reader-cando-caret" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                  <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                </svg>
              </span>
            </button>
            <div class="reader-cando-panel" data-cando-panel>
              <div>
                <div class="reader-cando-inner">
                  <div class="reader-cando-desc">{{ $itemDesc }}</div>
                  @if ($itemNotes)
                    <div class="reader-cando-desc"><strong>Catatan:</strong> {{ $itemNotes }}</div>
                  @endif
                </div>
              </div>
            </div>
          </div>
        @empty
          <div class="reader-body">Belum ada can-do statements.</div>
        @endforelse
      </div>
    </section>

    <section class="reader-card">
      <h2>Perkembangan</h2>
      <div class="reader-body">{{ $report->instructor_note ?? '-' }}</div>
    </section>

    <section class="reader-card">
      <h2>Rekomendasi</h2>
      <div class="reader-body">{{ $report->recommendation ?? '-' }}</div>
    </section>
  </div>
</main>

<script>
const viewport  = document.getElementById('gh-scroll');
const wrapper   = document.querySelector('.pages-wrapper');
const controls  = document.getElementById('gh-controls');
const pctLabel  = document.getElementById('zoom-pct');
const readerBtn = document.getElementById('btn-reader-mode');
const readerState = document.getElementById('reader-state');
const modeLoading = document.getElementById('mode-loading');
const PAGE_W_PX = 210 * 3.7795;
let scale = 1, panX = 0, panY = 0, readerMode = false, switchingMode = false;

function finishEntryLoading() {
    let startedAt = null;
    try {
        const raw = sessionStorage.getItem('ghReportEntryLoading');
        if (raw) {
            startedAt = parseInt(raw, 10);
            sessionStorage.removeItem('ghReportEntryLoading');
        }
    } catch (error) {}

    const pending = document.documentElement.classList.contains('entry-loading-pending');
    if (!pending && !startedAt) return;

    document.body.classList.add('entry-loading-cover');
    modeLoading.classList.add('is-visible');

    const elapsed = Number.isFinite(startedAt) ? Date.now() - startedAt : 0;
    const remaining = Math.max(350, 2000 - elapsed);

    window.setTimeout(() => {
        document.documentElement.classList.remove('entry-loading-pending');
        modeLoading.classList.remove('is-visible');

        window.setTimeout(() => {
            document.body.classList.remove('entry-loading-cover');
        }, 360);
    }, remaining);
}

finishEntryLoading();

// Back button → fade out squircle + set flag agar list page juga fade in
(function() {
    const backBtn = document.querySelector('.btn-back[href*="portal/reports"]');
    if (!backBtn) return;
    backBtn.addEventListener('click', function(e) {
        e.preventDefault();
        const url = backBtn.href;
        modeLoading.classList.add('is-visible');
        document.body.classList.add('entry-loading-cover');
        try { sessionStorage.setItem('ghReportBackLoading', String(Date.now())); } catch(err) {}
        window.setTimeout(function() {
            window.location.href = url;
        }, 320);
    });
})();

function syncTop() { viewport.style.top = controls.offsetHeight + 'px'; }

function autoFit() {
    const page = document.getElementById('page1');
    const pageWidth = page ? page.offsetWidth : PAGE_W_PX;
    const avail = viewport.clientWidth - 40;

    scale = Math.min(1, avail / pageWidth);
    panX  = 0;
    panY  = 20;
    render();

    requestAnimationFrame(() => {
        const pageRect = page.getBoundingClientRect();
        const viewportRect = viewport.getBoundingClientRect();
        const pageCenter = pageRect.left + pageRect.width / 2;
        const viewportCenter = viewportRect.left + viewportRect.width / 2;

        panX += viewportCenter - pageCenter;
        render();
    });
}

function render() {
    wrapper.style.transform = `translate(${panX}px, ${panY}px) scale(${scale})`;
    pctLabel.textContent = Math.round(scale * 100) + '%';
}

function setReaderMode(enabled) {
    readerMode = enabled;
    document.documentElement.classList.toggle('reader-mode', enabled);
    document.body.classList.toggle('reader-mode', enabled);
    readerBtn.classList.toggle('is-active', enabled);
    readerState.textContent = enabled ? 'ON' : 'OFF';
    readerBtn.setAttribute('aria-pressed', enabled ? 'true' : 'false');
    readerBtn.setAttribute('title', enabled ? 'Mode baca mobile: ON' : 'Mode baca mobile: OFF (PDF viewer)');
    readerBtn.setAttribute('aria-label', enabled ? 'Mode baca mobile on' : 'Mode baca mobile off, PDF viewer');

    if (enabled) {
        window.scrollTo({ top: 0, left: 0, behavior: 'auto' });
    } else {
        syncTop();
        requestAnimationFrame(() => requestAnimationFrame(autoFit));
    }
}

function switchReaderMode() {
    if (switchingMode) return;
    switchingMode = true;
    const nextMode = !readerMode;

    modeLoading.classList.add('is-visible');
    document.body.classList.add('mode-switching');
    readerBtn.disabled = true;

    window.setTimeout(() => {
        setReaderMode(nextMode);
        modeLoading.classList.remove('is-visible');
        document.body.classList.remove('mode-switching');
        readerBtn.disabled = false;
        switchingMode = false;
    }, 2000);
}

readerBtn.addEventListener('click', switchReaderMode);

function zoomAt(factor, mx, my) {
    const ns = Math.max(0.15, Math.min(5, scale * factor));
    panX = mx - (mx - panX) * (ns / scale);
    panY = my - (my - panY) * (ns / scale);
    scale = ns; render();
}

document.getElementById('btn-zoom-in') .addEventListener('click', () => zoomAt(1.25, window.innerWidth/2, viewport.clientHeight/2));
document.getElementById('btn-zoom-out').addEventListener('click', () => zoomAt(1/1.25, window.innerWidth/2, viewport.clientHeight/2));
document.getElementById('btn-zoom-fit').addEventListener('click', autoFit);

document.addEventListener('keydown', e => {
    if (readerMode) return;
    if (e.key==='+' || (e.ctrlKey&&e.key==='=')) { e.preventDefault(); zoomAt(1.2, window.innerWidth/2, viewport.clientHeight/2); }
    if (e.key==='-' || (e.ctrlKey&&e.key==='-')) { e.preventDefault(); zoomAt(1/1.2, window.innerWidth/2, viewport.clientHeight/2); }
    if (e.key==='0' && e.ctrlKey)                { e.preventDefault(); autoFit(); }
});

viewport.addEventListener('wheel', e => {
    e.preventDefault();
    const r = viewport.getBoundingClientRect();
    zoomAt(e.deltaY < 0 ? 1.12 : 1/1.12, e.clientX - r.left, e.clientY - r.top);
}, { passive: false });

let drag=false, dx0, dy0, px0, py0;
viewport.addEventListener('mousedown', e => {
    if (e.button!==0) return;
    drag=true; dx0=e.clientX; dy0=e.clientY; px0=panX; py0=panY;
    viewport.classList.add('dragging'); e.preventDefault();
});
document.addEventListener('mousemove', e => { if (!drag) return; panX=px0+(e.clientX-dx0); panY=py0+(e.clientY-dy0); render(); });
document.addEventListener('mouseup', () => { drag=false; viewport.classList.remove('dragging'); });

let t0x,t0y,tp0x,tp0y,pd0=null,ps0,pm0;
viewport.addEventListener('touchstart', e => {
    if (e.touches.length===1) { t0x=e.touches[0].clientX; t0y=e.touches[0].clientY; tp0x=panX; tp0y=panY; }
    if (e.touches.length===2) {
        pd0=Math.hypot(e.touches[0].clientX-e.touches[1].clientX, e.touches[0].clientY-e.touches[1].clientY);
        ps0=scale; pm0={x:(e.touches[0].clientX+e.touches[1].clientX)/2, y:(e.touches[0].clientY+e.touches[1].clientY)/2};
        tp0x=panX; tp0y=panY;
    }
}, {passive:true});
viewport.addEventListener('touchmove', e => {
    e.preventDefault();
    const r=viewport.getBoundingClientRect();
    if (e.touches.length===2 && pd0) {
        const d=Math.hypot(e.touches[0].clientX-e.touches[1].clientX, e.touches[0].clientY-e.touches[1].clientY);
        const mid={x:(e.touches[0].clientX+e.touches[1].clientX)/2, y:(e.touches[0].clientY+e.touches[1].clientY)/2};
        const ns=Math.max(0.15,Math.min(5,ps0*(d/pd0)));
        const mx=mid.x-r.left, my=mid.y-r.top, m0x=pm0.x-r.left, m0y=pm0.y-r.top;
        panX=mx-(m0x-tp0x)*(ns/ps0); panY=my-(m0y-tp0y)*(ns/ps0); scale=ns;
    } else if (e.touches.length===1) {
        panX=tp0x+(e.touches[0].clientX-t0x); panY=tp0y+(e.touches[0].clientY-t0y);
    }
    render();
}, {passive:false});
viewport.addEventListener('touchend', () => { pd0=null; });

window.addEventListener('load', () => { syncTop(); requestAnimationFrame(() => requestAnimationFrame(autoFit)); });
window.addEventListener('resize', () => {
    syncTop();
    if (!readerMode) autoFit();
});

/* ================= Akordeon Can-Do Statements =================
   Satu kartu terbuka pada satu waktu; membuka yang baru menutup yang lama.
   Sesudah membuka, kartu digeser lembut ke tengah layar — KECUALI kalau
   halamannya sudah mentok atas atau mentok bawah, karena di situ menggeser
   cuma menghasilkan sentakan tanpa memindahkan apa pun. */
(function ghCandoAkordeon() {
    const kartu = Array.from(document.querySelectorAll('[data-cando]'));
    if (!kartu.length) return;

    const kurangiGerak = () =>
        window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    // Tinggi isi yang akan terungkap. Panel memang terpotong saat tertutup,
    // jadi scrollHeight-nya tetap tinggi aslinya.
    const tinggiIsi = (item) => {
        const kotak = item.querySelector('[data-cando-panel] > div');
        return kotak ? kotak.scrollHeight : 0;
    };

    function geserKeTengah(item, tinggiAkhir, geserAwal) {
        const batasBawah = Math.max(
            0, document.documentElement.scrollHeight - window.innerHeight);
        const sekarang = window.scrollY || document.documentElement.scrollTop || 0;
        const atasItem = sekarang + item.getBoundingClientRect().top + geserAwal;
        const ideal = atasItem + tinggiAkhir / 2 - window.innerHeight / 2;
        const target = Math.max(0, Math.min(ideal, batasBawah));

        // MENTOK: sudah di ujung, tidak ada ruang untuk ke tengah. Jangan digeser.
        if (Math.abs(target - sekarang) < 8) return;

        window.scrollTo({ top: target, behavior: kurangiGerak() ? 'auto' : 'smooth' });
    }

    kartu.forEach((item) => {
        const kepala = item.querySelector('[data-cando-head]');
        if (!kepala) return;

        kepala.addEventListener('click', () => {
            const akanBuka = !item.classList.contains('open');
            const yangTerbuka = kartu.find(
                (lain) => lain !== item && lain.classList.contains('open')) || null;

            // Diukur SEBELUM kelas berubah, supaya target gulir memakai tinggi
            // AKHIR — kalau tidak, kartunya berhenti di posisi yang meleset.
            const kotak = item.getBoundingClientRect();
            const tinggiAkhir = akanBuka ? kotak.height + tinggiIsi(item) : kotak.height;

            // Kartu lama yang menutup dan letaknya DI ATAS akan menarik isi di
            // bawahnya naik. Tanpa koreksi ini, gulirannya selalu kelebihan.
            let geserAwal = 0;
            if (yangTerbuka && yangTerbuka.getBoundingClientRect().top < kotak.top) {
                geserAwal = -tinggiIsi(yangTerbuka);
            }

            kartu.forEach((lain) => {
                if (lain === item) return;
                lain.classList.remove('open');
                const kepalaLain = lain.querySelector('[data-cando-head]');
                if (kepalaLain) kepalaLain.setAttribute('aria-expanded', 'false');
            });

            item.classList.toggle('open', akanBuka);
            kepala.setAttribute('aria-expanded', String(akanBuka));

            if (akanBuka) geserKeTengah(item, tinggiAkhir, geserAwal);
        });
    });
})();
</script>
</body>
</html>
