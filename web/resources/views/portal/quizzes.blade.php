<x-layouts.app title="My Quizzes - Grovehill LMS">
    <section class="mx-auto max-w-6xl px-3 py-5 sm:px-6 sm:py-10 lg:px-8">
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
            @forelse ($quizzes as $quiz)
                @php($attempt = $quiz->attempts->first())
                <a class="gh-card p-4" href="{{ route('portal.quizzes.show', $quiz) }}">
                    <div class="flex items-start justify-between gap-3">
                        <span class="gh-pill bg-[var(--gh-mint)] px-3 py-1 text-xs font-black text-[color:var(--gh-green-dark)]">{{ $quiz->level }}</span>
                        <span class="gh-pill {{ $attempt ? 'bg-[var(--gh-blue-bg)] text-[color:var(--gh-blue-dark)]' : 'bg-[var(--gh-yellow-bg)] text-[color:var(--gh-yellow-dark)]' }} px-3 py-1 text-xs font-black">{{ $attempt ? 'Score '.$attempt->score : 'Open' }}</span>
                    </div>
                    <h2 class="mt-3 text-lg">{{ $quiz->title }}</h2>
                    <p class="mt-2 text-sm text-[color:var(--gh-body)]">{{ $quiz->skill_focus }}</p>
                    <div class="mt-4 grid grid-cols-3 gap-2 text-center text-xs font-bold text-[color:var(--gh-body)]">
                        <div class="rounded-[16px] bg-[var(--gh-cream)] p-2">{{ count($quiz->questions) }} Q</div>
                        <div class="rounded-[16px] bg-[var(--gh-cream)] p-2">{{ $quiz->time_limit_minutes }} min</div>
                        <div class="rounded-[16px] bg-[var(--gh-cream)] p-2">{{ $quiz->points }} pts</div>
                    </div>
                </a>
            @empty
                <article class="gh-card p-5 sm:col-span-2 lg:col-span-3">
                    <h2 class="text-xl">Belum ada quiz</h2>
                    <p class="mt-2 text-sm leading-6 text-[color:var(--gh-body)]">Quiz akan tampil setelah instruktur menerbitkan quiz untuk siswa ini.</p>
                </article>
            @endforelse
        </div>
    </section>
</x-layouts.app>
