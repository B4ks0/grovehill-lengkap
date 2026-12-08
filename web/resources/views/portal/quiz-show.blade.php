<x-layouts.app title="{{ $quiz->title }} - Grovehill LMS">
    <section class="mx-auto max-w-3xl px-3 py-5 sm:px-6 sm:py-10 lg:px-8">
        <a class="text-sm font-black text-[color:var(--gh-green-dark)]" href="{{ route('portal.quizzes') }}">Back to quizzes</a>
        <article class="gh-card mt-4 p-4 sm:p-6">
            <p class="gh-kicker">{{ $quiz->course->code }} - {{ $quiz->level }}</p>
            <h1 class="mt-2 text-3xl">{{ $quiz->title }}</h1>
            <p class="mt-3 text-sm leading-6 text-[color:var(--gh-body)]">{{ $quiz->instructions }}</p>
            @if ($attempt)
                <div class="mt-5 rounded-[18px] bg-[var(--gh-mint)] p-4 text-sm text-[color:var(--gh-ink)]">
                    <p class="font-black">Last score: {{ $attempt->score }} / {{ $quiz->points }}</p>
                    <p class="mt-1">{{ $attempt->feedback }}</p>
                </div>
            @endif
            <form method="POST" action="{{ route('portal.quizzes.attempts.store', $quiz) }}" class="mt-5 space-y-5">
                @csrf
                @foreach ($quiz->questions as $index => $question)
                    <fieldset class="rounded-[18px] bg-[var(--gh-cream)] p-4">
                        <legend class="font-black">{{ $index + 1 }}. {{ $question['prompt'] }}</legend>
                        <div class="mt-3 grid gap-2">
                            @foreach ($question['choices'] as $choice)
                                <label class="flex items-center gap-3 rounded-[16px] bg-white p-3 text-sm font-bold">
                                    <input type="radio" name="answers[{{ $index }}]" value="{{ $choice }}" required>
                                    {{ $choice }}
                                </label>
                            @endforeach
                        </div>
                    </fieldset>
                @endforeach
                <button class="gh-btn-blue w-full px-5 py-4 text-sm">Submit quiz</button>
            </form>
        </article>
    </section>
</x-layouts.app>
