<style>
/* Keep the public blog inside the viewport, including floating footer decorations. */
body.gh-blog-shell{width:100%;max-width:100%;margin:0;overflow-x:clip;overscroll-behavior-x:none;-webkit-text-size-adjust:100%;text-size-adjust:100%}
body.gh-blog-shell>header,body.gh-blog-shell>main,body.gh-blog-shell>footer{width:100%;max-width:100%;min-width:0;box-sizing:border-box}
@supports not (overflow:clip){body.gh-blog-shell{overflow-x:hidden}}

.gh-blog{width:100%;min-width:0;box-sizing:border-box;max-width:1140px;margin:0 auto;padding:44px 20px 64px;color:var(--gh-ink)}
.gh-blog a:focus-visible{outline:3px solid var(--gh-blue);outline-offset:4px}
.gh-blog-intro{max-width:720px;margin-bottom:28px}.gh-blog-kicker{font-size:12px;font-weight:800;letter-spacing:.12em;text-transform:uppercase;color:var(--gh-green-dark)}
.gh-blog h1{font-size:clamp(30px,5vw,46px);line-height:1.15;margin:12px 0;font-weight:900;letter-spacing:-.025em}
.gh-blog-lead{font-size:17px;line-height:1.75;color:var(--gh-body)}
.gh-blog-filter{display:flex;flex-wrap:wrap;align-items:end;gap:12px;padding:18px;border:1px solid var(--gh-line);border-radius:18px;background:#fff;margin-bottom:28px}
.gh-blog-filter label{display:block;font-size:12px;font-weight:800;margin-bottom:5px}.gh-blog-filter .search{flex:1;min-width:180px}
.gh-blog-filter input,.gh-blog-filter select{width:100%;padding:10px 12px;border:1px solid var(--gh-line);border-radius:10px;font-size:14px;background:#fff;min-height:42px}
.gh-blog-button{display:inline-flex;align-items:center;justify-content:center;padding:11px 18px;border-radius:10px;background:var(--gh-green-dark);color:#fff;font-size:14px;font-weight:800;min-height:42px}
.gh-blog-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:20px}.gh-blog-card{display:flex;flex-direction:column;background:#fff;border:1px solid var(--gh-line);border-radius:20px;overflow:hidden}
.gh-blog-thumbnail{display:block;overflow:hidden;background:var(--gh-cream)}
.gh-blog-photo{display:block;width:100%;height:auto;aspect-ratio:16/9;object-fit:cover;background:var(--gh-cream)}
.gh-blog-photo-credit{padding:7px 16px;font-size:10px;line-height:1.5;color:var(--gh-muted);background:#fff;border-bottom:1px solid var(--gh-line)}
.gh-blog-photo-credit a{text-decoration:underline;text-underline-offset:2px}
.gh-blog-card-body{padding:22px;display:flex;flex-direction:column;flex:1}.gh-blog-meta{display:flex;gap:10px;flex-wrap:wrap;color:var(--gh-muted);font-size:12px;line-height:1.6}.gh-blog-category{color:var(--gh-green-dark);font-weight:800}
.gh-blog-card h2{font-size:21px;line-height:1.35;font-weight:900;margin:12px 0}.gh-blog-card p{font-size:14px;line-height:1.75;color:var(--gh-body);margin:0 0 18px}.gh-blog-read{font-weight:800;font-size:14px;color:var(--gh-green-dark);margin-top:auto}
.gh-blog-pages{margin-top:28px}.gh-blog-empty{padding:36px;border:1px dashed var(--gh-line);border-radius:18px;text-align:center}
.gh-blog-reading{max-width:760px}.gh-blog-back{font-size:13px;font-weight:800;color:var(--gh-green-dark);display:inline-block;margin-bottom:20px}.gh-blog-reading header{padding-bottom:26px;border-bottom:1px solid var(--gh-line)}
.gh-blog-prose{font-size:17px;line-height:1.9;color:var(--gh-body);overflow-wrap:anywhere}.gh-blog-prose h2{font-size:25px;line-height:1.4;color:var(--gh-ink);margin:34px 0 14px;font-weight:900}.gh-blog-prose h3{font-size:20px;margin:26px 0 12px;font-weight:800}.gh-blog-prose p{margin:20px 0}.gh-blog-prose ul,.gh-blog-prose ol{padding-left:24px;margin:18px 0;list-style:revert}.gh-blog-prose li{margin:8px 0}.gh-blog-prose a{color:var(--gh-green-dark);text-decoration:underline;text-underline-offset:3px}.gh-blog-prose strong{font-weight:800;color:var(--gh-ink)}
.gh-blog-sources{margin:36px 0;padding:22px;background:var(--gh-cream);border:1px solid var(--gh-line);border-radius:16px}.gh-blog-sources h2{font-size:19px;font-weight:900;margin:0 0 12px}.gh-blog-sources ol{padding-left:20px;list-style:decimal}.gh-blog-sources li{margin:14px 0;line-height:1.7;font-size:14px}.gh-blog-sources a{font-weight:800;color:var(--gh-green-dark);text-decoration:underline}.gh-blog-sources small{display:block;color:var(--gh-muted)}
.gh-blog-related{padding-top:24px;border-top:1px solid var(--gh-line)}.gh-blog-related h2{font-size:22px;font-weight:900;margin-bottom:14px}.gh-blog-related a{display:block;padding:16px 0;border-bottom:1px solid var(--gh-line);font-weight:800;color:var(--gh-green-dark)}
@media(max-width:850px){.gh-blog-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:560px){.gh-blog{padding:28px 16px 44px}.gh-blog-grid{grid-template-columns:1fr}.gh-blog-filter .category{flex:1;min-width:150px}.gh-blog-reading h1{font-size:32px}.gh-blog-prose{font-size:16px}}

.gh-blog-grid,.gh-blog-card,.gh-blog-card-body,.gh-blog-intro,.gh-blog-filter,.gh-blog-filter .search,.gh-blog-filter .category{min-width:0;max-width:100%}
.gh-blog h1,.gh-blog-card h2,.gh-blog-lead,.gh-blog-sources,.gh-blog-related{overflow-wrap:anywhere}
.gh-blog-thumbnail,.gh-blog-photo{max-width:100%;min-width:0}
@media(max-width:767px){
    .gh-blog{padding-inline:16px}
    .gh-blog-grid{grid-template-columns:minmax(0,1fr)}
    .gh-blog-card{width:100%}
    .gh-blog-filter .search{flex-basis:100%;min-width:0}
    .gh-blog-filter .category{flex:1 1 140px;min-width:0}
}

.gh-blog-headline{display:grid;grid-template-columns:minmax(0,1.35fr) minmax(0,1fr);margin-bottom:30px;position:relative}
.gh-blog-headline .gh-blog-thumbnail{grid-column:1;grid-row:1;min-height:340px}
.gh-blog-headline .gh-blog-photo{height:100%;aspect-ratio:auto}
.gh-blog-headline .gh-blog-photo-credit{grid-column:1;grid-row:2;margin:0;font-size:10px;padding:8px 16px}
.gh-blog-headline .gh-blog-card-body{grid-column:2;grid-row:1 / 3;padding:32px;justify-content:center}
.gh-blog-headline h2{font-size:clamp(25px,3vw,34px)}
.gh-blog-headline .gh-blog-read{margin-top:12px}
.gh-blog-topics{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 24px}
.gh-blog-topics a{padding:9px 14px;border:1px solid var(--gh-line);border-radius:999px;font-size:13px;font-weight:800}
.gh-blog-topics a[aria-current]{background:var(--gh-green-dark);color:#fff;border-color:var(--gh-green-dark)}
.gh-blog-search-result{margin:0 0 24px;overflow-wrap:anywhere}.gh-blog-search-result a{text-decoration:underline}
@media(max-width:767px){.gh-blog-headline{display:flex}.gh-blog-headline .gh-blog-thumbnail{min-height:0}.gh-blog-headline .gh-blog-photo{height:auto;aspect-ratio:16/9}.gh-blog-headline .gh-blog-card-body{padding:24px}.gh-blog-headline h2{font-size:27px}}
</style>
