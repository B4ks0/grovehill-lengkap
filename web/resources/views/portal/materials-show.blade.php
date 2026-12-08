<x-layouts.app title="{{ $material->title }} - Grovehill LMS">
    <section class="mx-auto max-w-2xl px-3 py-5 sm:px-6 sm:py-8 lg:px-8">
        @php
            // ── Smart link detection ──────────────────────────────
            $rawUrl  = $material->url ?? '';
            $fileUrl = null;
            $fileExt = null;
            if ($material->file_path) {
                $fp = $material->file_path;
                $fileUrl = (str_starts_with($fp,'http')||str_starts_with($fp,'https')) ? $fp : asset('storage/'.$fp);
                $fileExt = strtolower(pathinfo(parse_url($fp, PHP_URL_PATH) ?: $fp, PATHINFO_EXTENSION));
            }

            // Detect YouTube
            $ytId = null;
            if ($rawUrl && preg_match('/(?:youtube\.com\/(?:watch\?v=|embed\/)|youtu\.be\/)([a-zA-Z0-9_\-]{11})/', $rawUrl, $ytm)) {
                $ytId = $ytm[1];
            }

            // Detect Google Drive
            $driveEmbedUrl = null;
            $driveType     = null; // 'pdf', 'image', 'video', 'other'
            if (!$ytId && $rawUrl && str_contains($rawUrl, 'drive.google.com')) {
                if (preg_match('/\/d\/([a-zA-Z0-9_\-]+)/', $rawUrl, $dm)) {
                    $driveId = $dm[1];
                    $driveExt = strtolower(pathinfo(parse_url($rawUrl, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));
                    if (in_array($driveExt, ['jpg','jpeg','png','webp','gif'])) {
                        $driveType = 'image';
                        $driveEmbedUrl = "https://drive.google.com/uc?export=view&id={$driveId}";
                    } elseif ($driveExt === 'pdf') {
                        $driveType = 'pdf';
                        $driveEmbedUrl = "https://drive.google.com/file/d/{$driveId}/preview";
                    } elseif (in_array($driveExt, ['mp4','mov','avi','mkv'])) {
                        $driveType = 'video';
                        $driveEmbedUrl = "https://drive.google.com/file/d/{$driveId}/preview";
                    } else {
                        $driveType = 'other';
                        $driveEmbedUrl = "https://drive.google.com/file/d/{$driveId}/preview";
                    }
                }
            }

            // Detect direct image/PDF link
            $directExt = null;
            if (!$ytId && !$driveEmbedUrl && $rawUrl) {
                $directExt = strtolower(pathinfo(parse_url($rawUrl, PHP_URL_PATH) ?: '', PATHINFO_EXTENSION));
            }

            $materialFileUrl = $fileUrl;
            $materialFileExt = $fileExt;
        @endphp

        <article class="gh-card overflow-hidden">
            {{-- Header --}}
            <div class="p-4">
                <div class="flex flex-wrap items-center gap-2">
                    <span class="gh-pill bg-[var(--gh-mint)] px-2 py-0.5 text-[10px] font-black text-[color:var(--gh-green-dark)]">
                        {{ $material->skill_focus }}
                    </span>
                    <span class="text-xs text-[color:var(--gh-muted)]">{{ $material->estimated_minutes }} menit</span>
                </div>
                <h1 class="mt-2 text-xl font-black leading-tight text-[color:var(--gh-ink)] sm:text-2xl">{{ $material->title }}</h1>
                @if ($material->instructor_name)
                    <p class="mt-1 text-xs text-[color:var(--gh-muted)]">dari {{ $material->instructor_name }}</p>
                @endif
                <p class="mt-2 text-sm leading-6 text-[color:var(--gh-body)]">{{ $material->summary }}</p>
            </div>

            {{-- Content text --}}
            @if ($material->content_text)
                <div class="border-t border-[var(--gh-line)] px-4 py-4">
                    <p class="text-xs font-black uppercase text-[color:var(--gh-muted)]">Sesi</p>
                    <div class="mt-2 text-sm leading-7 text-[color:var(--gh-body)] whitespace-pre-wrap">{{ $material->content_text }}</div>
                </div>
            @endif

            {{-- Image --}}
            @if ($materialFileUrl && in_array($materialFileExt, ['jpg','jpeg','png','webp','gif']))
                <div class="border-t border-[var(--gh-line)]">
                    <img src="{{ $materialFileUrl }}"
                         class="w-full object-cover" style="max-height:320px">
                </div>
            @endif

            {{-- PDF --}}
            @if ($materialFileUrl && $materialFileExt === 'pdf')
                <div class="border-t border-[var(--gh-line)] px-4 py-3">
                    <a href="{{ $materialFileUrl }}" target="_blank"
                       class="gh-btn-blue inline-flex w-full items-center justify-center gap-2 px-4 py-3 text-sm">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                        </svg>
                        Buka PDF
                    </a>
                </div>
            @endif

            {{-- ── Smart link rendering ── --}}
            @if ($ytId)
                {{-- YouTube embed --}}
                <div class="border-t border-[var(--gh-line)]">
                    <div style="position:relative;padding-top:56.25%;background:#000;">
                        <iframe src="https://www.youtube.com/embed/{{ $ytId }}"
                            style="position:absolute;inset:0;width:100%;height:100%;border:0;"
                            allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
                            allowfullscreen loading="lazy"></iframe>
                    </div>
                </div>

            @elseif ($driveEmbedUrl && $driveType === 'image')
                {{-- Google Drive Image --}}
                <div class="border-t border-[var(--gh-line)]">
                    <img src="{{ $driveEmbedUrl }}" class="w-full object-cover" style="max-height:320px" loading="lazy">
                </div>

            @elseif ($driveEmbedUrl && in_array($driveType, ['pdf','video','other']))
                {{-- Google Drive PDF / Video / File → embed preview --}}
                <div class="border-t border-[var(--gh-line)]">
                    <iframe src="{{ $driveEmbedUrl }}"
                        style="width:100%;height:480px;border:0;" loading="lazy"
                        allow="autoplay" allowfullscreen></iframe>
                </div>
                <div class="border-t border-[var(--gh-line)] px-4 py-3">
                    <a href="{{ $rawUrl }}" target="_blank" rel="noopener"
                       class="gh-btn-blue inline-flex w-full items-center justify-center gap-2 px-4 py-2.5 text-sm">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                        Buka di Google Drive
                    </a>
                </div>

            @elseif ($directExt && in_array($directExt, ['jpg','jpeg','png','webp','gif']))
                {{-- Direct image link --}}
                <div class="border-t border-[var(--gh-line)]">
                    <img src="{{ $rawUrl }}" class="w-full object-cover" style="max-height:320px" loading="lazy">
                </div>

            @elseif ($directExt === 'pdf' || ($rawUrl && str_ends_with(strtolower($rawUrl), '.pdf')))
                {{-- Direct PDF link --}}
                <div class="border-t border-[var(--gh-line)] px-4 py-3">
                    <a href="{{ $rawUrl }}" target="_blank" rel="noopener"
                       class="gh-btn-blue inline-flex w-full items-center justify-center gap-2 px-4 py-3 text-sm">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z"/></svg>
                        Buka PDF
                    </a>
                </div>

            @elseif ($rawUrl)
                {{-- Generic link --}}
                <div class="border-t border-[var(--gh-line)] px-4 py-3">
                    <a href="{{ $rawUrl }}" target="_blank" rel="noopener"
                       class="gh-btn-green inline-flex w-full items-center justify-center gap-2 px-4 py-3 text-sm">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 6H5.25A2.25 2.25 0 0 0 3 8.25v10.5A2.25 2.25 0 0 0 5.25 21h10.5A2.25 2.25 0 0 0 18 18.75V10.5m-10.5 6L21 3m0 0h-5.25M21 3v5.25"/></svg>
                        Buka sesi
                    </a>
                </div>
            @endif
        </article>

        <a href="{{ route('portal.materials') }}" onclick="return ghNavigateWithLoader(event, '{{ route('portal.materials') }}')"
           class="mt-4 inline-flex items-center gap-2 text-sm font-black text-[color:var(--gh-green-dark)]">
            &larr; Kembali ke daftar sesi
        </a>
    </section>
</x-layouts.app>
