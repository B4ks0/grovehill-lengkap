<x-layouts.app title="Hasil Tugas - Grovehill LMS">
    @php
        $type = $assignment->type ?? 'essay';
        $isQuiz = $type === 'quiz';
        $isFlashcard = $type === 'flashcard';
        $isScored = $isQuiz || $isFlashcard;
        $examName = $isQuiz ? 'quiz' : ($isFlashcard ? 'flashcard' : 'essay');
    @endphp

    <section class="mx-auto max-w-3xl px-3 py-5 sm:px-6 sm:py-8 lg:px-8">
        <a class="text-sm font-black text-[color:var(--gh-green-dark)]" href="{{ route('portal.assignments') }}">
            ← Kembali ke tugas
        </a>

        <div class="mt-4">
            <p class="gh-kicker">Hasil {{ $examName }}</p>
            <h1 class="mt-2 text-2xl leading-tight sm:text-3xl">{{ $assignment->title }}</h1>
            <p class="mt-2 text-sm text-[color:var(--gh-muted)]">
                Halaman {{ $page }} dari {{ $lastPage }} · {{ $total }} {{ $isFlashcard ? 'pasangan' : 'soal' }} · {{ $submission->submitted_at?->locale('id')->translatedFormat('d M Y, H:i') }}
            </p>
        </div>

        <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
            <div class="rounded-[16px] border border-[var(--gh-line)] bg-white p-4">
                <p class="text-2xl font-black text-[color:var(--gh-ink)]">{{ $total }}</p>
                <p class="text-xs font-black uppercase text-[color:var(--gh-muted)]">Total soal</p>
            </div>
            <div class="rounded-[16px] border border-[var(--gh-line)] bg-white p-4">
                <p class="text-2xl font-black text-[color:var(--gh-ink)]">{{ $answered }}</p>
                <p class="text-xs font-black uppercase text-[color:var(--gh-muted)]">Terjawab</p>
            </div>
            @if ($isScored)
                <div class="rounded-[16px] border border-green-200 bg-green-50 p-4">
                    <p class="text-2xl font-black text-green-700">{{ $correct }}</p>
                    <p class="text-xs font-black uppercase text-green-700">Benar</p>
                </div>
                <div class="rounded-[16px] border border-red-200 bg-red-50 p-4">
                    <p class="text-2xl font-black text-red-700">{{ $wrong }}</p>
                    <p class="text-xs font-black uppercase text-red-700">Salah</p>
                </div>
            @else
                <div class="rounded-[16px] border border-[var(--gh-line)] bg-white p-4">
                    <p class="text-2xl font-black text-[color:var(--gh-ink)]">{{ $unanswered }}</p>
                    <p class="text-xs font-black uppercase text-[color:var(--gh-muted)]">Kosong</p>
                </div>
                <div class="rounded-[16px] border border-[var(--gh-line)] bg-white p-4">
                    <p class="text-2xl font-black text-[color:var(--gh-ink)]">Review</p>
                    <p class="text-xs font-black uppercase text-[color:var(--gh-muted)]">Status</p>
                </div>
            @endif
        </div>

        <div class="mt-5 space-y-3">
            @foreach ($rows as $row)
                <article class="rounded-[18px] border border-[var(--gh-line)] bg-white p-4 shadow-sm">
                    <div class="flex flex-wrap items-start justify-between gap-3">
                        <div>
                            <p class="text-[11px] font-black uppercase tracking-wide text-[color:var(--gh-muted)]">
                                Soal {{ $row['number'] }}{{ $row['poin'] ? ' · '.$row['poin'].' poin' : '' }}
                            </p>
                            <h2 class="mt-2 text-base font-black leading-7 text-[color:var(--gh-ink)]">{{ $row['question'] }}</h2>
                        </div>
                        @if ($isScored)
                            @if (! $row['is_answered'])
                                <span class="rounded-full bg-[var(--gh-yellow-bg)] px-3 py-1 text-xs font-black text-[color:var(--gh-yellow-dark)]">Kosong</span>
                            @elseif ($row['is_correct'])
                                <span class="rounded-full bg-green-100 px-3 py-1 text-xs font-black text-green-700">Benar</span>
                            @else
                                <span class="rounded-full bg-red-100 px-3 py-1 text-xs font-black text-red-700">Salah</span>
                            @endif
                        @else
                            <span class="rounded-full {{ $row['is_answered'] ? 'bg-[var(--gh-mint)] text-[color:var(--gh-green-dark)]' : 'bg-[var(--gh-yellow-bg)] text-[color:var(--gh-yellow-dark)]' }} px-3 py-1 text-xs font-black">
                                {{ $row['is_answered'] ? 'Terjawab' : 'Kosong' }}
                            </span>
                        @endif
                    </div>

                    @if ($isQuiz && !empty($row['choices']))
                        <div class="mt-3 space-y-2">
                            @foreach (['A','B','C','D'] as $index => $label)
                                @if (!empty($row['choices'][$index]))
                                    @php
                                        $isChosen = strtoupper(trim((string) $row['given'])) === $label;
                                        $isCorrectChoice = strtoupper(trim((string) $row['correct'])) === $label;
                                        $choiceClass = $isChosen
                                            ? ($row['is_correct'] ? 'border-green-300 bg-green-50' : 'border-red-300 bg-red-50')
                                            : ($isCorrectChoice ? 'border-green-200 bg-green-50' : 'border-[var(--gh-line)] bg-[var(--gh-cream)]');
                                    @endphp
                                    <div class="flex items-center gap-3 rounded-[12px] border px-3 py-2 {{ $choiceClass }}">
                                        <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-white text-xs font-black text-[color:var(--gh-ink)]">{{ $label }}</span>
                                        <span class="text-sm text-[color:var(--gh-body)]">{{ $row['choices'][$index] }}</span>
                                        @if ($isChosen)
                                            <span class="ml-auto text-xs font-black {{ $row['is_correct'] ? 'text-green-700' : 'text-red-700' }}">Jawabanmu</span>
                                        @elseif ($isCorrectChoice)
                                            <span class="ml-auto text-xs font-black text-green-700">Kunci</span>
                                        @endif
                                    </div>
                                @endif
                            @endforeach
                        </div>
                    @elseif ($isFlashcard)
                        <div class="mt-3 grid gap-3 sm:grid-cols-2">
                            <div class="rounded-[14px] bg-[var(--gh-cream)] p-3">
                                <p class="text-[11px] font-black uppercase text-[color:var(--gh-muted)]">Jawabanmu</p>
                                <p class="mt-1 text-sm font-black text-[color:var(--gh-ink)]">{{ trim((string) $row['given']) !== '' ? $row['given'] : 'Belum dipasangkan' }}</p>
                            </div>
                            <div class="rounded-[14px] bg-green-50 p-3">
                                <p class="text-[11px] font-black uppercase text-green-700">Kunci English</p>
                                <p class="mt-1 text-sm font-black text-green-800">{{ $row['correct'] ?: '-' }}</p>
                            </div>
                        </div>
                    @else
                        <div class="mt-3 rounded-[14px] bg-[var(--gh-cream)] p-3">
                            <p class="text-[11px] font-black uppercase text-[color:var(--gh-muted)]">Jawabanmu</p>
                            <p class="mt-1 whitespace-pre-wrap text-sm leading-6 text-[color:var(--gh-body)]">{{ trim((string) $row['given']) !== '' ? $row['given'] : 'Belum dijawab' }}</p>
                        </div>
                    @endif
                </article>
            @endforeach
        </div>

        @if ($lastPage > 1)
            <nav class="mt-6 flex items-center justify-between gap-3">
                @if ($page > 1)
                    <a class="rounded-full border border-[var(--gh-line)] bg-white px-4 py-3 text-sm font-black text-[color:var(--gh-ink)]" href="{{ route('portal.assignments.answers', ['assignment' => $assignment, 'page' => $page - 1]) }}">
                        ← Sebelumnya
                    </a>
                @else
                    <span class="rounded-full border border-[var(--gh-line)] bg-white px-4 py-3 text-sm font-black text-[color:var(--gh-muted)] opacity-50">← Sebelumnya</span>
                @endif

                <span class="text-sm font-black text-[color:var(--gh-muted)]">{{ $page }} / {{ $lastPage }}</span>

                @if ($page < $lastPage)
                    <a class="gh-btn-green px-4 py-3 text-sm" href="{{ route('portal.assignments.answers', ['assignment' => $assignment, 'page' => $page + 1]) }}">
                        Berikutnya →
                    </a>
                @else
                    <span class="rounded-full border border-[var(--gh-line)] bg-white px-4 py-3 text-sm font-black text-[color:var(--gh-muted)] opacity-50">Berikutnya →</span>
                @endif
            </nav>
        @endif
    </section>
</x-layouts.app>
