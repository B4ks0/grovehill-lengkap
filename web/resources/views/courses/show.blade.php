<x-layouts.app title="{{ $course->title }} - Grovehill LMS">
    <section class="gh-band-blue">
        <div class="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:px-6 md:grid-cols-[1.15fr_0.85fr] lg:px-8">
            <div>
                <p class="gh-kicker text-[color:var(--gh-blue-dark)]">{{ $course->program->name }} - {{ $course->cefr_level }}</p>
                <h1 class="mt-3 text-4xl">{{ $course->title }}</h1>
                <p class="mt-4 leading-7 text-[color:var(--gh-body)]">{{ $course->description }}</p>
                <div class="mt-6 flex flex-wrap gap-2">
                    @foreach ($course->skills as $skill)
                        <span class="gh-pill bg-white px-3 py-1 text-sm font-bold text-[color:var(--gh-body)]">{{ $skill }}</span>
                    @endforeach
                </div>
            </div>
            <div class="gh-card overflow-hidden">
                <img class="h-64 w-full object-cover" src="{{ $course->cover_image }}" alt="{{ $course->title }}">
                <div class="grid gap-3 p-5 text-sm text-[color:var(--gh-body)]">
                    <p><strong class="text-[color:var(--gh-ink)]">Schedule:</strong> {{ $course->schedule }}</p>
                    <p><strong class="text-[color:var(--gh-ink)]">Duration:</strong> {{ $course->duration }}</p>
                    <p><strong class="text-[color:var(--gh-ink)]">Seats:</strong> {{ $course->seats }}</p>
                    <p><strong class="text-[color:var(--gh-ink)]">Price:</strong> ${{ number_format($course->price, 2) }}</p>
                </div>
            </div>
        </div>
    </section>

    <section class="mx-auto grid max-w-7xl gap-8 px-4 py-12 sm:px-6 md:grid-cols-[1fr_360px] lg:px-8">
        <div>
            <h2 class="text-2xl">Weekly lesson map</h2>
            <div class="mt-5 grid gap-3">
                @foreach ($course->lessons as $lesson)
                    <div class="gh-card p-5">
                        <p class="gh-kicker">Week {{ $lesson->week }} - {{ $lesson->delivery_mode }} - {{ $lesson->minutes }} min</p>
                        <h3 class="mt-2 text-lg">{{ $lesson->title }}</h3>
                        <p class="mt-2 text-sm text-[color:var(--gh-body)]">{{ $lesson->focus }}</p>
                    </div>
                @endforeach
            </div>
        </div>
        <aside class="space-y-5">
            <div class="gh-card p-5">
                <h2 class="text-xl">Course includes</h2>
                <ul class="mt-4 space-y-3 text-sm text-[color:var(--gh-body)]">
                    @foreach ($course->includes as $item)
                        <li class="flex gap-2"><span class="font-black text-[color:var(--gh-green-dark)]">&check;</span>{{ $item }}</li>
                    @endforeach
                </ul>
            </div>
            <div class="gh-card p-5">
                <h2 class="text-xl">Assignments</h2>
                <div class="mt-4 space-y-4">
                    @foreach ($course->assignments as $assignment)
                        <div>
                            <p class="font-bold text-[color:var(--gh-ink)]">{{ $assignment->title }}</p>
                            <p class="text-sm text-[color:var(--gh-body)]">{{ $assignment->type }} - Due {{ $assignment->due_on->format('M d') }}</p>
                        </div>
                    @endforeach
                </div>
            </div>
        </aside>
    </section>
</x-layouts.app>
