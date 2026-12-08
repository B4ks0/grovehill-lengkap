@php
    $asPembelajaran = fn ($text) => str_replace(
        ['PERTEMUAN', 'Pertemuan', 'pertemuan'],
        ['PEMBELAJARAN', 'Pembelajaran', 'pembelajaran'],
        (string) $text
    );
@endphp
<x-layouts.app title="{{ $asPembelajaran($session->focus) }} - Grovehill LMS">
    <style>
        .gh-reading { max-width: 42rem; margin-inline: auto; }
        .gh-reading .gh-head { margin-top: 0; padding-bottom: 1.25rem;
            border-bottom: 1px solid var(--gh-line); }
        .gh-reading .gh-head h1 { margin-top: 0; font-size: 1.6rem; line-height: 1.25;
            font-weight: 900; color: var(--gh-ink); letter-spacing: -.01em; }
        .gh-reading .gh-meta { margin-top: .6rem; font-size: .7rem; font-weight: 800;
            text-transform: uppercase; letter-spacing: .05em; color: var(--gh-muted); }

        /* Article body — consistent vertical rhythm */
        .gh-article { margin-top: 1.5rem; font-size: 15.5px; line-height: 1.8; color: var(--gh-body); }
        .gh-article > :first-child { margin-top: 0; }
        .gh-article h2 { margin-top: 2.1rem; font-size: 1.28rem; line-height: 1.3;
            font-weight: 900; color: var(--gh-ink); letter-spacing: -.01em; }
        .gh-article h3 { margin-top: 1.7rem; font-size: .72rem; font-weight: 800;
            text-transform: uppercase; letter-spacing: .09em; color: var(--gh-green-dark); }
        .gh-article p { margin-top: .9rem; }
        .gh-article ul { margin-top: .9rem; padding-left: 1.25rem; list-style: disc; }
        .gh-article li { margin-top: .4rem; padding-left: .15rem; }
        .gh-article li::marker { color: var(--gh-green); }
        .gh-article .gh-quote { margin-top: 1.3rem; padding: 1rem 1.15rem;
            border-left: 4px solid var(--gh-green); background: var(--gh-cream);
            border-radius: 0 .85rem .85rem 0; color: var(--gh-ink); }
        .gh-article .gh-quote p { margin-top: 0; font-style: italic; }
        .gh-article .gh-quote .gh-src { margin-top: .55rem; font-size: .78rem;
            font-weight: 800; font-style: normal; color: var(--gh-muted); }
        .gh-article .gh-think { margin-top: 1.3rem; padding: .95rem 1.1rem;
            background: var(--gh-yellow-bg); border: 1px solid color-mix(in srgb, var(--gh-yellow-dark) 22%, transparent);
            border-radius: .9rem; }
        .gh-article .gh-think p { margin-top: 0; font-size: .95rem; line-height: 1.65;
            font-weight: 700; color: var(--gh-yellow-dark); }
        .gh-article .gh-think .gh-think-q { font-weight: 500; color: var(--gh-ink); }

        .gh-materials { margin-top: 1.5rem; }
        .gh-materials h2 { font-size: .75rem; font-weight: 900; text-transform: uppercase;
            letter-spacing: .07em; color: var(--gh-muted); }
        .gh-material-list { display: grid; gap: .75rem; margin-top: .75rem; }
        .gh-material-card { display: flex; align-items: center; gap: .85rem; padding: 1rem;
            border: 1px solid var(--gh-line); border-radius: 1rem; background: #fff;
            transition: transform .15s ease, border-color .15s ease, box-shadow .15s ease; }
        .gh-material-card:hover { transform: translateY(-1px); border-color: var(--gh-green);
            box-shadow: 0 8px 24px rgba(26, 92, 62, .08); }
        .gh-material-icon { display: flex; width: 2.75rem; height: 2.75rem; flex: 0 0 auto;
            align-items: center; justify-content: center; border-radius: .8rem;
            background: var(--gh-mint); font-size: 1.25rem; }
        .gh-material-title { display: block; font-size: .95rem; font-weight: 900;
            color: var(--gh-ink); line-height: 1.35; }
        .gh-material-meta { display: block; margin-top: .2rem; font-size: .7rem;
            font-weight: 800; color: var(--gh-muted); }

        .gh-extras { margin-top: 2rem; padding-top: 1.5rem; border-top: 1px solid var(--gh-line);
            display: grid; gap: .75rem; }
        .gh-extra { padding: 1rem 1.1rem; border-radius: .9rem; background: #fff;
            border: 1px solid var(--gh-line); }
        .gh-extra-label { font-size: .7rem; font-weight: 800; text-transform: uppercase;
            letter-spacing: .05em; color: var(--gh-muted); }
        .gh-extra-body { margin-top: .35rem; font-size: .92rem; line-height: 1.65; color: var(--gh-body); }

        .gh-pager { margin-top: 2rem; padding-top: 1.25rem; border-top: 1px solid var(--gh-line);
            display: flex; align-items: center; justify-content: space-between; gap: .5rem; }
        .gh-session-back { position: fixed; right: 16px;
            bottom: calc(68px + env(safe-area-inset-bottom, 0px) + 14px);
            z-index: 35; display: flex; align-items: center; justify-content: center;
            width: 56px; height: 56px; border-radius: 50%; background: var(--gh-green-dark);
            color: #fff; box-shadow: 0 6px 20px rgba(26, 92, 62, .22);
            transition: background-color .15s ease, transform .15s ease; }
        .gh-session-back:hover { transform: translateY(-2px); }
        .gh-session-back:focus-visible { outline: 3px solid var(--gh-green); outline-offset: 3px; }
        @media (prefers-reduced-motion: reduce) { .gh-session-back { transition: none; } }
    </style>

    <article class="gh-reading px-4 py-5 sm:px-6 sm:py-8">
        <header class="gh-head">
            <h1>{{ $asPembelajaran($session->focus) }}</h1>
            <p class="gh-meta">
                {{ $session->scheduled_at->format('d M Y') }} · {{ $session->minutes }} menit · publikasi untuk {{ $student->nickname ?? $student->name }}
            </p>
        </header>

        @php
            // Render teks materi + ubah marker sitasi [[lihat|N|display]] jadi link (lihat <display>) ke /portal/sessions/N.
            // e() dulu (aman), lalu linkify — kurung siku & pipe lolos dari htmlspecialchars jadi bisa dimatch pasca-escape.
            $cite = function ($text) use ($asPembelajaran) {
                $html = nl2br(e($asPembelajaran($text)));
                return preg_replace_callback('/\[\[\s*lihat\s*\|\s*(\d+)\s*(?:\|\s*([^\]]*?))?\s*\]\]/u', function ($m) use ($asPembelajaran) {
                    $n = (int) $m[1];
                    $display = (isset($m[2]) && trim($m[2]) !== '') ? $asPembelajaran(trim($m[2])) : ('Pembelajaran ' . $n);
                    $url = route('portal.sessions.show', $n);
                    return '(lihat <a href="' . e($url) . '" style="color:var(--gh-green-dark);font-weight:700;text-decoration:underline;text-underline-offset:2px;">' . $display . '</a>)';
                }, $html);
            };
        @endphp

        {{-- Pertemuan yang punya Materi Pertemuan sendiri (blok selain kuis) menampilkan materi itu sebagai bacaan utama;
             artikel Pustaka yang ditautkan turun menjadi "Bacaan tambahan" di bawahnya. --}}
        @php($ownMateri = collect($blocks)->contains(fn ($b) => ($b['type'] ?? 'paragraph') !== 'quiz'))
        @if ($linkedMaterials->isNotEmpty() && ! $ownMateri)
        <section class="gh-materials">
            <h2>Materi untuk pembelajaran ini · {{ $linkedMaterials->count() }} konten</h2>
            <div class="gh-material-list">
                @foreach ($linkedMaterials as $material)
                <a class="gh-material-card" href="{{ route('portal.library.show', ['item' => $material->id, 'dari_sesi' => $session->session_number]) }}">
                    <span class="gh-material-icon">{{ $material->cover_emoji ?: '📖' }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="gh-material-title">{{ $asPembelajaran($material->title) }}</span>
                        <span class="gh-material-meta">{{ $asPembelajaran($material->category) }}@if ($material->subcategory) · {{ $asPembelajaran($material->subcategory) }}@endif · {{ $material->reading_minutes }} menit</span>
                    </span>
                    <span class="shrink-0 text-xs font-black text-[color:var(--gh-green-dark)]">Buka →</span>
                </a>
                @endforeach
            </div>
        </section>
        @foreach ($blocks as $qi => $block)
            @if (($block['type'] ?? '') === 'quiz')
                @include('portal._session-quiz', ['quiz' => $block, 'quizKey' => $session->id.'-'.$qi.'-'.$student->id, 'quizIndex' => $qi, 'quizSessionId' => $session->id, 'quizSubmitUrl' => route('portal.sessions.quiz', $session->session_number)])
            @endif
        @endforeach
        @else
        <div class="gh-article">
            @forelse ($blocks as $block)
                @php($type = $block['type'] ?? 'paragraph')
                @if ($type === 'heading')
                    <h2>{{ $asPembelajaran($block['text'] ?? '') }}</h2>
                @elseif ($type === 'subheading')
                    <h3>{{ $asPembelajaran($block['text'] ?? '') }}</h3>
                @elseif ($type === 'paragraph')
                    <p>{!! $cite($block['text'] ?? '') !!}</p>
                @elseif ($type === 'quote')
                    <blockquote class="gh-quote">
                        <p>{!! $cite($block['text'] ?? '') !!}</p>
                        @if (! empty($block['source']))
                            <div class="gh-src">— {{ $asPembelajaran($block['source']) }}</div>
                        @endif
                    </blockquote>
                @elseif ($type === 'list')
                    <ul>
                        @foreach (($block['items'] ?? []) as $item)
                            <li>{!! $cite($item) !!}</li>
                        @endforeach
                    </ul>
                @elseif ($type === 'question')
                    <div class="gh-think">
                        <p>💭 Pikirkan: <span class="gh-think-q">{!! $cite($block['text'] ?? '') !!}</span></p>
                    </div>
                @elseif ($type === 'quiz')
                    @include('portal._session-quiz', ['quiz' => $block, 'quizKey' => $session->id.'-'.$loop->index.'-'.$student->id, 'quizIndex' => $loop->index, 'quizSessionId' => $session->id, 'quizSubmitUrl' => route('portal.sessions.quiz', $session->session_number)])
                @elseif ($type === 'image')
                    @if (! empty($block['url']))
                        @php($imgW = ['small' => '280px', 'medium' => '480px', 'large' => '760px', 'full' => '100%'][strtolower(trim($block['size'] ?? 'medium'))] ?? '480px')
                        @php($__w = strtolower(trim((string) ($block['width'] ?? ''))))
                        @php($imgW = preg_match('/^\d{1,4}(px|%)$/', $__w) ? $__w : (preg_match('/^\d{1,4}$/', $__w) ? $__w . 'px' : $imgW))
                        @php($__al = strtolower(trim($block['align'] ?? 'center')))
                        @php($imgMar = $__al === 'left' ? '1.5rem auto 1.5rem 0' : ($__al === 'right' ? '1.5rem 0 1.5rem auto' : '1.5rem auto'))
                        <figure style="width:{{ $imgW }};max-width:100%;margin:{{ $imgMar }}">
                            <img src="{{ $block['url'] }}" alt="{{ $asPembelajaran($block['caption'] ?? '') }}" loading="lazy" style="width:100%;height:auto;border-radius:14px;display:block">
                            @if (! empty($block['caption']))<figcaption style="margin-top:.5rem;font-size:.8rem;color:var(--gh-muted);font-weight:700;text-align:center">{{ $asPembelajaran($block['caption']) }}</figcaption>@endif
                        </figure>
                    @endif
                @endif
            @empty
                <p>{!! $cite($session->teacher_note ?: 'Materi untuk pembelajaran ini sedang disiapkan oleh gurumu.') !!}</p>
            @endforelse
        </div>
        @endif

        @if ($linkedMaterials->isNotEmpty() && $ownMateri)
        <section class="gh-materials" style="margin-top:1.5rem">
            <h2>Bacaan tambahan (tidak wajib) · {{ $linkedMaterials->count() }} konten Pustaka</h2>
            <p style="font-size:.85rem;color:var(--gh-muted);margin:-.25rem 0 .75rem">Penjelasan lengkap di Pustaka, untuk yang ingin tahu lebih jauh.</p>
            <div class="gh-material-list">
                @foreach ($linkedMaterials as $material)
                <a class="gh-material-card" href="{{ route('portal.library.show', ['item' => $material->id, 'dari_sesi' => $session->session_number]) }}">
                    <span class="gh-material-icon">{{ $material->cover_emoji ?: '📖' }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="gh-material-title">{{ $asPembelajaran($material->title) }}</span>
                        <span class="gh-material-meta">{{ $asPembelajaran($material->category) }}@if ($material->subcategory) · {{ $asPembelajaran($material->subcategory) }}@endif · {{ $material->reading_minutes }} menit</span>
                    </span>
                    <span class="shrink-0 text-xs font-black text-[color:var(--gh-green-dark)]">Buka →</span>
                </a>
                @endforeach
            </div>
        </section>
        @endif

        @php($extras = [
            'Aktivitas & latihan' => ['🎯', $content?->aktivitas],
            'Pekerjaan rumah' => ['📝', $content?->pr_diberikan],
        ])
        @if (collect($extras)->contains(fn ($e) => ! empty($e[1])))
            <div class="gh-extras">
                @foreach ($extras as $label => $meta)
                    @if (! empty($meta[1]))
                        <div class="gh-extra">
                            <div class="gh-extra-label">{{ $meta[0] }} {{ $label }}</div>
                            <div class="gh-extra-body">{!! $cite($meta[1]) !!}</div>
                        </div>
                    @endif
                @endforeach
            </div>
        @endif

        <nav class="gh-pager">
            @if ($prevSession)
                <a class="gh-pill inline-flex bg-[var(--gh-cream)] px-4 py-2 text-xs font-black text-[color:var(--gh-ink)]" href="{{ route('portal.sessions.show', $prevSession->session_number) }}">← Pembelajaran {{ $meetingNo - 1 }}</a>
            @else
                <span></span>
            @endif
            @if ($nextSession)
                <a class="gh-pill inline-flex bg-[var(--gh-green)] px-4 py-2 text-xs font-black text-white" href="{{ route('portal.sessions.show', $nextSession->session_number) }}">Pembelajaran {{ $meetingNo + 1 }} →</a>
            @else
                <span class="text-xs font-black text-[color:var(--gh-muted)]">🏁 Akhir edisi ini</span>
            @endif
        </nav>
    </article>
    <a class="gh-session-back" href="{{ route('portal.sessions', ['month' => $session->scheduled_at->format('Y-m')]) }}"
       aria-label="Kembali ke daftar sesi" title="Kembali ke daftar sesi">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
             stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
            <path d="M19 12H5m7 7-7-7 7-7" />
        </svg>
    </a>
</x-layouts.app>
