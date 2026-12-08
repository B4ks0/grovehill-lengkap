<x-layouts.app title="Student Portal - Grovehill LMS">
    <section class="mx-auto max-w-7xl gh-portal-boxed px-3 py-5 sm:px-6 sm:py-10 lg:px-8">
        {{-- Poster Carousel --}}
        @if(count($carouselSlides) > 0)
        @php $n = count($carouselSlides); @endphp
        <div class="mt-4">
            <div class="overflow-hidden rounded-[20px] border border-[var(--gh-line)] shadow-[0_6px_20px_rgba(41,169,223,.10)]"
                 id="gh-carousel">
                {{-- Viewport: maintains 1080×500 aspect ratio --}}
                <div class="relative w-full" style="aspect-ratio:1080/500">
                    <div class="flex h-full"
                         id="gh-carousel-track"
                         style="width:{{ $n * 100 }}%; transition:transform .5s cubic-bezier(.4,0,.2,1); will-change:transform;">
                        @foreach($carouselSlides as $slide)
                        <div style="width:{{ round(100 / $n, 4) }}%; height:100%; flex-shrink:0;">
                            @if(!empty($slide['link_url']))
                                <a href="{{ $slide['link_url'] }}" aria-label="{{ $slide['label'] ?? 'Buka video' }}" style="display:block;width:100%;height:100%">
                            @endif
                            <img src="{{ asset('storage/carousel/' . $slide['filename']) }}"
                                 alt="{{ $slide['label'] ?? ('Poster '.$loop->iteration) }}"
                                 class="h-full w-full"
                                 style="object-fit:cover; display:block;"
                                 loading="{{ $loop->first ? 'eager' : 'lazy' }}">
                            @if(!empty($slide['link_url']))</a>@endif
                        </div>
                        @endforeach
                    </div>
                    {{-- Invisible prev/next tap zones --}}
                    <button onclick="ghCarLangkah(-1)" aria-label="Slide sebelumnya"
                            class="absolute inset-y-0 left-0 w-10 sm:w-12 cursor-pointer bg-transparent border-0 p-0"></button>
                    <button onclick="ghCarLangkah(+1)" aria-label="Slide berikutnya"
                            class="absolute inset-y-0 right-0 w-10 sm:w-12 cursor-pointer bg-transparent border-0 p-0"></button>
                    {{-- Dots: inside image, bottom-center, mini, semi-transparent --}}
                    @if($n > 1)
                    <div id="gh-carousel-dots"
                         style="position:absolute; bottom:10px; left:50%; transform:translateX(-50%);
                                display:flex; align-items:center; gap:5px;
                                pointer-events:none; z-index:10;">
                        @foreach($carouselSlides as $slide)
                        <div data-dot="{{ $loop->index }}"
                             style="width:6px; height:6px; border-radius:50%;
                                    transition:background .3s ease;
                                    background:{{ $loop->first ? 'rgba(200,200,200,0.80)' : 'rgba(200,200,200,0.30)' }};"></div>
                        @endforeach
                    </div>
                    @endif
                </div>
            </div>
        </div>
        <script>
        (function(){
            var cur=0, n={{ $n }}, timer=null;
            var track=document.getElementById('gh-carousel-track');
            function go(i){
                cur=(i+n)%n;
                track.style.transform='translateX(-'+(cur*(100/n))+'%)';
                document.querySelectorAll('#gh-carousel-dots [data-dot]').forEach(function(d,idx){
                    d.style.background=idx===cur?'rgba(200,200,200,0.80)':'rgba(200,200,200,0.30)';
                });
                if(timer) clearInterval(timer);
                if(n>1) timer=setInterval(function(){go(cur+1);},4500);
            }
            window.ghCar=go;                                   // lompat ke nomor slide
            window.ghCarLangkah=function(d){ go(cur+d); };     // maju/mundur satu slide (zona ketuk)
            if(n>1) timer=setInterval(function(){go(cur+1);},4500);

            // Geser dengan jari (atau tarik mouse). Dipasang di seluruh kotak, bukan di
            // track: zona ketuk kiri/kanan menutupi sebagian besar gambar, jadi sentuhan
            // di sana tidak pernah sampai ke track. Gambar ikut bergerak mengikuti jari.
            var box=document.getElementById('gh-carousel');
            if(n>1 && box && window.PointerEvent){
                box.style.touchAction='pan-y';           // gulir vertikal tetap milik halaman
                box.style.userSelect='none';
                box.querySelectorAll('img').forEach(function(im){ im.draggable=false; });
                var GERAK='transform .5s cubic-bezier(.4,0,.2,1)';
                var mulaiX=null, dx=0, lebar=0, geser=false, idJari=null, blokKlik=false;
                box.addEventListener('pointerdown',function(e){
                    if(e.pointerType==='mouse' && e.button!==0) return;
                    mulaiX=e.clientX; dx=0; geser=false; idJari=e.pointerId; lebar=box.clientWidth;
                    if(timer) clearInterval(timer);
                });
                box.addEventListener('pointermove',function(e){
                    if(mulaiX===null || e.pointerId!==idJari) return;
                    dx=e.clientX-mulaiX;
                    if(!geser && Math.abs(dx)>8){
                        geser=true; track.style.transition='none';
                        try{ box.setPointerCapture(idJari); }catch(_){}
                    }
                    if(geser){
                        // Di ujung pertama/terakhir tarikannya terasa berat.
                        var tepi=(cur===0 && dx>0) || (cur===n-1 && dx<0);
                        track.style.transform='translateX('+(-cur*lebar+(tepi?dx/3:dx))+'px)';
                    }
                });
                function lepas(batal){
                    if(mulaiX===null) return;
                    track.style.transition=GERAK;
                    var ambang=Math.min(60, lebar*0.18);
                    blokKlik=geser;                       // geseran bukan ketukan
                    if(!batal && geser && Math.abs(dx)>ambang) go(cur+(dx<0?1:-1)); else go(cur);
                    mulaiX=null; geser=false;
                    setTimeout(function(){ blokKlik=false; },350);
                }
                box.addEventListener('pointerup',function(){ lepas(false); });
                box.addEventListener('pointercancel',function(){ lepas(true); });
                box.addEventListener('click',function(e){
                    if(blokKlik){ e.stopPropagation(); e.preventDefault(); blokKlik=false; }
                },true);
            }
        })();
        </script>
        @endif

        {{-- GMeet Card --}}
        <div class="mt-4" data-gh-portal-meet data-current-state="{{ $meetState }}">
            @if ($meetState === 'ready')
                @php
                    $activeMeetSession = $readySession ?? $nextSession;
                @endphp
                <div class="gh-card overflow-hidden border-2 border-[var(--gh-green)] bg-[var(--gh-mint)] p-5 shadow-[0_18px_45px_rgba(84,185,72,.18)]">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center gap-1.5 rounded-full bg-[var(--gh-green)] px-3 py-1 text-xs font-black text-white">
                                    <span class="inline-block h-2 w-2 animate-pulse rounded-full bg-white"></span>
                                    Ready · room dibuka teacher
                                </span>
                            </div>
                            <h2 class="mt-2 text-xl text-[color:var(--gh-ink)]">
                                Les kamu sudah siap dimulai
                            </h2>
                            <p class="mt-1 text-sm text-[color:var(--gh-body)]">
                                {{ $activeMeetSession ? $activeMeetSession->focus.' · '.$activeMeetSession->scheduled_at->locale('id')->translatedFormat('l, d M Y · H:i') : 'Teacher sudah membuka Google Meet untuk sesi ini.' }}
                            </p>
                        </div>
                        @if ($student->meet_link)
                            <a href="{{ $student->meet_link }}" target="_blank" rel="noopener"
                               class="gh-btn-green inline-flex shrink-0 items-center gap-2 px-6 py-3 text-sm">
                                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9A2.25 2.25 0 0 0 4.5 18.75Z" />
                                </svg>
                                Masuk Google Meet
                            </a>
                        @else
                            <span class="gh-pill bg-white px-4 py-2 text-xs text-[color:var(--gh-muted)]">Link Meet belum diset teacher</span>
                        @endif
                    </div>
                </div>
            @elseif ($meetState === 'scheduled')
                <div class="gh-card p-5">
                    <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[var(--gh-yellow-bg)] px-3 py-1 text-xs font-black text-[color:var(--gh-yellow-dark)]">
                                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                                </svg>
                                Terjadwal
                            </span>
                            <h2 class="mt-2 text-xl text-[color:var(--gh-ink)]">{{ $nextSession->focus }}</h2>
                            <p class="mt-1 text-sm text-[color:var(--gh-body)]">
                                {{ $nextSession->scheduled_at->locale('id')->translatedFormat('l, d M Y · H:i') }}
                                @if ($minsUntil > 60)
                                    · {{ $nextSession->scheduled_at->locale('id')->diffForHumans() }}
                                @endif
                            </p>
                        </div>
                        <div class="flex shrink-0 cursor-not-allowed items-center gap-2 rounded-full bg-[var(--gh-line)] px-6 py-3 text-sm font-bold text-[color:var(--gh-muted)]">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                            </svg>
                            Belum waktunya
                        </div>
                    </div>
                </div>
            @else
                <div class="mt-3 flex flex-col items-center gap-2">
                    <p class="text-sm font-black text-[color:var(--gh-ink)]">Belum ada jadwal les hari ini :)</p>
                    @php $meme = ['meme1.jpeg', 'meme2.jpeg', 'meme3.jpeg'][rand(0, 2)]; @endphp
                    <img src="{{ asset('grovehill/' . $meme) }}?v={{ time() }}" alt="" style="width:139px;height:139px;object-fit:cover;">
                </div>
            @endif
        </div>


        {{-- Koleksi latihan & progress sesi (side-by-side from tablet width up) --}}
        <div class="mt-4 grid gap-4 md:grid-cols-2">
            <a href="{{ route('portal.assignments') }}" onclick="return ghNavigateWithLoader(event, '{{ route('portal.assignments') }}')" class="gh-card block p-5 transition hover:border-[var(--gh-green)]">
                <div class="flex items-center gap-3">
                    <span class="flex h-11 w-11 items-center justify-center rounded-2xl bg-[var(--gh-mint)] text-xl">🎯</span>
                    <div class="min-w-0 flex-1">
                        <p class="text-xs font-black uppercase tracking-wide text-[color:var(--gh-green-dark)]">Latihan bebas</p>
                        <h2 class="mt-1 text-xl text-[color:var(--gh-ink)]">A1 Movers</h2>
                        <p class="mt-1 text-sm text-[color:var(--gh-muted)]">{{ $a1PracticeCount }} latihan CEFR bertahap · buka kapan saja</p>
                    </div>
                    <span class="text-xl font-black text-[color:var(--gh-green-dark)]">›</span>
                </div>
            </a>

        @php
            $completedThisMonth = $monthSessions->where('status', 'completed')->count();
            $totalThisMonth     = max($monthSessions->count(), 8);
            $completedThisWeek  = $weekSessions->where('status', 'completed')->count();
            $totalThisWeek      = max($weekSessions->count(), 2);
            $progressReadySession = $monthSessions->firstWhere('status', 'ready');
            $progressNextSession  = $progressReadySession ?? $monthSessions->firstWhere('status', 'scheduled');
        @endphp
        <a href="{{ route('portal.sessions') }}" onclick="return ghNavigateWithLoader(event, '{{ route('portal.sessions') }}')" class="gh-card block p-4 transition hover:border-[var(--gh-green)]">
            <div class="flex items-center justify-between gap-3">
                <p class="gh-kicker">Progress sesi</p>
                <span class="text-xs font-black text-[color:var(--gh-green-dark)]">Detail -></span>
            </div>

            <div class="mt-3 flex items-end gap-6">
                <div>
                    <p class="text-[10px] font-black uppercase tracking-wide text-[color:var(--gh-muted)]">Bulan ini</p>
                    <p class="mt-0.5 text-3xl font-black text-[color:var(--gh-ink)]">{{ $completedThisMonth }}<span class="text-base font-bold text-[color:var(--gh-muted)]">/{{ $totalThisMonth }}</span></p>
                </div>
                <div class="h-8 w-px bg-[var(--gh-line)]"></div>
                <div>
                    <p class="text-[10px] font-black uppercase tracking-wide text-[color:var(--gh-muted)]">Minggu ini</p>
                    <p class="mt-0.5 text-3xl font-black text-[color:var(--gh-ink)]">{{ $completedThisWeek }}<span class="text-base font-bold text-[color:var(--gh-muted)]">/{{ $totalThisWeek }}</span></p>
                </div>
            </div>

            <p class="mt-3 text-sm text-[color:var(--gh-muted)]">
                @if ($progressReadySession)
                    Ready: {{ $progressReadySession->focus }}
                @elseif ($monthSessions->count() && $progressNextSession)
                    Next: {{ $progressNextSession->focus }}
                @elseif ($monthSessions->count())
                    Semua sesi bulan ini selesai.
                @else
                    Belum ada sesi. Segera hubungi instrukturmu!
                @endif
            </p>
        </a>
        </div>
    </section>

    {{-- Welcome overlay (muncul sekali setelah login) --}}
    <div id="gh-welcome"
         style="position:fixed;inset:0;z-index:99998;display:none;flex-direction:column;align-items:center;justify-content:center;gap:20px;
                background:#fff;
                transition:transform .55s cubic-bezier(.4,0,.2,1),opacity .55s ease;
                transform:translateY(0);opacity:1;">
        <div style="width:64px;height:64px;border-radius:20px;
                    animation:gh-spin .9s linear infinite,gh-color 1.5s steps(1,end) infinite;"></div>
        <div style="text-align:center;line-height:1.35;">
            <p style="font-size:22px;font-weight:900;color:#0f172a;">
                Halo, {{ $student->name }}!
            </p>
            <p style="font-size:14px;color:#64748b;margin-top:6px;font-weight:500;">
                Selamat datang kembali di Grovehill
            </p>
        </div>
    </div>

    @push('scripts')
    <style>
        @keyframes gh-spin  { to { transform: rotate(360deg); } }
        @keyframes gh-color {
            0%,33%  { background: #54b948; }
            34%,66% { background: #29a9df; }
            67%,100%{ background: #f5b61e; }
        }
    </style>
    <script>
    (() => {
        const el = document.getElementById('gh-welcome');
        if (!el) return;

        const justLoggedIn = (() => {
            try {
                const flagged = sessionStorage.getItem('gh_just_logged_in') === '1';
                const loginAt = Number(sessionStorage.getItem('gh_login_t') || 0);
                const target = sessionStorage.getItem('gh_login_target') || '';
                const current = window.location.pathname.replace(/\/$/, '') || '/';
                const expected = target.replace(/\/$/, '') || '/';
                return flagged && loginAt > 0 && (Date.now() - loginAt) < 60000 && expected === current;
            } catch(e) {
                return false;
            }
        })();

        // Flag login selalu sekali pakai; tidak boleh hidup lagi saat kembali ke Beranda.
        try {
            sessionStorage.removeItem('gh_just_logged_in');
            sessionStorage.removeItem('gh_login_t');
            sessionStorage.removeItem('gh_login_target');
        } catch(e) {}

        function dismiss() {
            el.style.transform = 'translateY(-100%)';
            el.style.opacity   = '0';
            setTimeout(() => { if (el.parentNode) el.parentNode.removeChild(el); }, 600);
        }

        if (justLoggedIn) {
            el.style.display = 'flex';
            setTimeout(dismiss, 3000); // tampil 3 detik
        } else {
            // Bukan pendaratan langsung setelah login: hapus tanpa pernah menampilkannya.
            el.remove();
        }
    })();
    </script>
    <script>
    (() => {
        const card = document.querySelector('[data-gh-portal-meet]');
        if (!card) return;

        const statusUrl = @json(route('portal.meet.status'));
        let currentState = card.dataset.currentState || '';
        let currentSignature = '';
        let polling = false;

        function normalizeText(value) {
            return String(value ?? '')
                .replace(/\u00c2\u00b7/g, '-')
                .replace(/\u00b7/g, '-');
        }

        function escapeHtml(value) {
            return normalizeText(value).replace(/[&<>"']/g, (char) => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;',
            }[char]));
        }

        function readyMarkup(meet) {
            const body = escapeHtml(meet.body || 'Teacher sudah membuka Google Meet untuk sesi ini.');
            const title = escapeHtml(meet.title || 'Les kamu sudah siap dimulai');
            const meetLink = meet.meet_link ? String(meet.meet_link) : '';
            const safeLink = escapeHtml(meetLink);
            const action = meetLink
                ? `<a href="${safeLink}" target="_blank" rel="noopener" class="gh-btn-green inline-flex shrink-0 items-center gap-2 px-6 py-3 text-sm">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="m15.75 10.5 4.72-4.72a.75.75 0 0 1 1.28.53v11.38a.75.75 0 0 1-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 0 0 2.25-2.25v-9a2.25 2.25 0 0 0-2.25-2.25h-9A2.25 2.25 0 0 0 2.25 7.5v9A2.25 2.25 0 0 0 4.5 18.75Z" />
                        </svg>
                        Masuk Google Meet
                    </a>`
                : '<span class="gh-pill bg-white px-4 py-2 text-xs text-[color:var(--gh-muted)]">Link Meet belum diset teacher</span>';

            return `<div class="gh-card overflow-hidden border-2 border-[var(--gh-green)] bg-[var(--gh-mint)] p-5 shadow-[0_18px_45px_rgba(84,185,72,.18)]">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <div class="flex items-center gap-2">
                            <span class="inline-flex items-center gap-1.5 rounded-full bg-[var(--gh-green)] px-3 py-1 text-xs font-black text-white">
                                <span class="inline-block h-2 w-2 animate-pulse rounded-full bg-white"></span>
                                Ready · room dibuka teacher
                            </span>
                        </div>
                        <h2 class="mt-2 text-xl text-[color:var(--gh-ink)]">${title}</h2>
                        <p class="mt-1 text-sm text-[color:var(--gh-body)]">${body}</p>
                    </div>
                    ${action}
                </div>
            </div>`;
        }

        function scheduledMarkup(meet) {
            const title = escapeHtml(meet.title || 'Sesi terjadwal');
            const body = escapeHtml(meet.body || '');

            return `<div class="gh-card p-5">
                <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-[var(--gh-yellow-bg)] px-3 py-1 text-xs font-black text-[color:var(--gh-yellow-dark)]">
                            <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z" />
                            </svg>
                            Terjadwal
                        </span>
                        <h2 class="mt-2 text-xl text-[color:var(--gh-ink)]">${title}</h2>
                        <p class="mt-1 text-sm text-[color:var(--gh-body)]">${body}</p>
                    </div>
                    <div class="flex shrink-0 cursor-not-allowed items-center gap-2 rounded-full bg-[var(--gh-line)] px-6 py-3 text-sm font-bold text-[color:var(--gh-muted)]">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                        </svg>
                        Belum waktunya
                    </div>
                </div>
            </div>`;
        }

        function lockedMarkup() {
            return `<div class="mt-3 flex flex-col items-center gap-2">
                <p class="text-sm font-black text-[color:var(--gh-ink)]">Belum ada jadwal les hari ini :)</p>
                <img src="/grovehill/meme1.jpeg" alt="" style="width:139px;height:139px;object-fit:cover;">
            </div>`;
        }

        function renderMeet(meet) {
            if (!meet || !meet.status) return;

            const signature = [
                meet.status,
                meet.session_id || '',
                meet.meet_link || '',
                meet.title || '',
                meet.body || '',
            ].join('|');

            if (signature === currentSignature) return;

            currentSignature = signature;
            currentState = meet.status;
            card.dataset.currentState = meet.status;

            if (meet.status === 'ready') {
                card.innerHTML = readyMarkup(meet);
            } else if (meet.status === 'scheduled') {
                card.innerHTML = scheduledMarkup(meet);
            } else if (meet.status === 'locked') {
                card.innerHTML = lockedMarkup();
            }
        }

        async function pollMeet() {
            if (polling) return;
            polling = true;

            try {
                const response = await fetch(statusUrl, {
                    headers: {'Accept': 'application/json'},
                    credentials: 'same-origin',
                    cache: 'no-store',
                });

                if (!response.ok) return;

                const payload = await response.json();
                if (payload.portal_meet) {
                    renderMeet(payload.portal_meet);
                }
            } catch (e) {
            } finally {
                polling = false;
            }
        }

        pollMeet();
        window.setInterval(pollMeet, 10000);
        document.addEventListener('visibilitychange', () => {
            if (!document.hidden) pollMeet();
        });
        window.addEventListener('focus', pollMeet);
    })();
    </script>
    @endpush
</x-layouts.app>
