<x-layouts.app title="Tugas Listening - Grovehill LMS">
@php
    $submitted = $submission !== null && $submission->submitted_at !== null;   // draf (submitted_at NULL) BUKAN pengumpulan
    $expiresAt = $assignment->published_at?->addDays($assignment->publication_days);
    $audioUrl = route('portal.assignments.prompt-audio', $assignment);
@endphp

<section class="mx-auto max-w-2xl px-3 py-5 sm:px-6 sm:py-8 lg:px-8">
    <a href="{{ route('portal.assignments') }}" class="inline-flex items-center text-sm font-black text-[color:var(--gh-muted)]">
        ← Kembali
    </a>

    <div class="mt-4 overflow-hidden rounded-[24px] border border-[var(--gh-line)] bg-white shadow-sm">
        <div class="bg-indigo-50 px-4 py-4 sm:px-5">
            <div class="flex flex-wrap items-center gap-2">
                <span class="gh-pill bg-indigo-100 px-2 py-0.5 text-[10px] font-black text-indigo-700">Listening</span>
                <span class="gh-pill px-2 py-0.5 text-[10px] font-black {{ $submitted ? 'bg-[var(--gh-mint)] text-[color:var(--gh-green-dark)]' : 'bg-[var(--gh-yellow-bg)] text-[color:var(--gh-yellow-dark)]' }}">
                    {{ $submitted ? 'Sudah dikirim' : 'Belum dikerjakan' }}
                </span>
                @if ($expiresAt && ! $submitted)
                    <span class="text-xs font-bold text-indigo-700">Berakhir {{ $expiresAt->locale('id')->translatedFormat('d M Y') }}</span>
                @endif
            </div>
            <h1 class="mt-3 text-2xl font-black leading-tight text-[color:var(--gh-ink)]">{{ $assignment->title }}</h1>
            <p class="mt-2 text-sm leading-6 text-[color:var(--gh-body)]">{{ $assignment->brief }}</p>
        </div>

        @if (session('status'))
            <div class="border-t border-[var(--gh-line)] bg-[var(--gh-mint)] px-4 py-3 text-sm font-bold text-[color:var(--gh-green-dark)]">
                {{ session('status') }}
            </div>
        @endif

        <div class="space-y-4 px-4 py-5 sm:px-5">
            @include('portal.partials.assignment-rules', ['type' => 'listening'])

            <div class="rounded-[18px] border border-indigo-100 bg-indigo-50 p-4">
                <p class="text-sm font-black text-indigo-800">Audio listening</p>
                @if ($assignment->prompt_audio_path)
                    <audio class="mt-3 w-full" controls controlsList="nodownload" preload="metadata" src="{{ $audioUrl }}"></audio>
                @else
                    <p class="mt-2 rounded-[12px] bg-red-50 px-3 py-2 text-xs font-bold text-red-700">
                        Audio belum tersedia. Hubungi instruktur.
                    </p>
                @endif
            </div>

            @if ($submitted)
                <div class="rounded-[18px] bg-[var(--gh-mint)] p-4">
                    <p class="text-xs font-black uppercase text-[color:var(--gh-green-dark)]">Jawabanmu</p>
                    <p class="mt-2 whitespace-pre-wrap text-sm leading-6 text-[color:var(--gh-body)]">{{ $submission->response ?: '-' }}</p>
                </div>
            @else
                <form id="listening-assignment-form" method="POST" action="{{ route('submissions.store') }}" class="space-y-3">
                    @csrf
                    <input type="hidden" name="assignment_id" value="{{ $assignment->id }}">

                    @error('response')
                        <p class="rounded-[12px] bg-red-50 px-3 py-2 text-xs font-bold text-red-600">{{ $message }}</p>
                    @enderror

                    <textarea class="input min-h-36 text-sm" name="response"
                              placeholder="Tulis jawaban listening kamu di sini..."
                              required>{{ old('response') }}</textarea>

                    <button type="submit" class="gh-btn-green w-full py-3 text-sm">
                        Kirim jawaban
                    </button>
                </form>
            @endif
        </div>
    </div>
</section>
</x-layouts.app>
