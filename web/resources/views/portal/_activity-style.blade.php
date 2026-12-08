<style>
    .act-total { flex:0 0 auto; min-width:76px; padding:.65rem .7rem; border-radius:1rem; text-align:center; background:var(--gh-mint); color:var(--gh-green-dark); line-height:1; }
    .act-total strong { font-family:'Fredoka',sans-serif; font-size:1.35rem; }
    .act-total span { font-size:.75rem; font-weight:900; }
    .act-total small { display:block; margin-top:.35rem; font-size:.62rem; font-weight:900; text-transform:uppercase; letter-spacing:.05em; }
    .act-category { display:flex; align-items:center; gap:.75rem; min-height:92px; padding:1rem; border:1px solid var(--gh-line); border-radius:1.15rem; background:#fff; color:inherit; text-decoration:none; transition:transform .12s, border-color .12s; }
    .act-category:active { transform:scale(.97); }
    .act-category:hover { border-color:var(--gh-green); }
    .act-category-icon { display:flex; width:2.8rem; height:2.8rem; flex:0 0 auto; align-items:center; justify-content:center; border-radius:.9rem; background:var(--gh-cream); font-size:1.45rem; }
    .act-category-copy { min-width:0; flex:1; }
    .act-category-copy strong { display:block; font-family:'Fredoka',sans-serif; font-size:1rem; }
    .act-category-copy small { display:block; margin-top:.25rem; color:var(--gh-muted); font-size:.68rem; font-weight:800; }
    .act-arrow { color:var(--gh-green-dark); font-size:1.55rem; font-weight:900; }
    .act-level-mini { display:flex; min-height:78px; flex-direction:column; justify-content:center; padding:.75rem; border:1px solid var(--gh-line); border-radius:1rem; background:var(--level-color); }
    .act-level-mini strong { font-family:'Fredoka',sans-serif; font-size:1.15rem; color:var(--gh-ink); }
    .act-level-mini span { margin-top:.15rem; font-size:.66rem; font-weight:800; color:var(--gh-muted); }
    .act-small-button { display:inline-flex; min-height:38px; align-items:center; justify-content:center; border-radius:999px; padding:.5rem .9rem; background:var(--gh-green); color:#fff; font-size:.75rem; font-weight:900; text-decoration:none; }
    .act-back { display:inline-flex; align-items:center; gap:.3rem; color:var(--gh-green-dark); font-size:.78rem; font-weight:900; text-decoration:none; }
    .act-level-card { display:flex; align-items:center; gap:1rem; padding:1rem; border:1px solid var(--gh-line); border-radius:1.1rem; background:#fff; color:inherit; text-decoration:none; }
    .act-level-badge { display:flex; width:3.7rem; height:3.2rem; flex:0 0 auto; align-items:center; justify-content:center; border-radius:1rem; background:var(--level-color); font-family:'Fredoka',sans-serif; font-size:.95rem; font-weight:900; }
    .act-progress { height:6px; overflow:hidden; border-radius:999px; background:#E9ECE8; }
    .act-progress > span { display:block; height:100%; border-radius:inherit; background:var(--gh-green); }
    .act-item { display:flex; align-items:center; gap:.9rem; padding:1rem; border:1px solid var(--gh-line); border-radius:1.1rem; background:#fff; color:inherit; text-decoration:none; }
    .act-item-status { display:flex; width:2.8rem; height:2.8rem; flex:0 0 auto; align-items:center; justify-content:center; border-radius:.9rem; background:var(--gh-cream); font-size:1.25rem; }
    .act-item.is-done .act-item-status { background:var(--gh-mint); }
    .act-pill { display:inline-flex; align-items:center; border-radius:999px; padding:.28rem .55rem; background:var(--gh-cream); color:var(--gh-muted); font-size:.64rem; font-weight:900; }
</style>
