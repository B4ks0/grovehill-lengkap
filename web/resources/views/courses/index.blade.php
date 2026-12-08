<x-layouts.app title="Course Catalog - Grovehill LMS">
    <section class="gh-band-mint">
        <div class="mx-auto max-w-7xl px-4 py-12 sm:px-6 lg:px-8">
            <p class="gh-kicker">Catalog</p>
            <h1 class="mt-2 text-4xl">ESL courses and learning paths</h1>
            <p class="mt-4 max-w-3xl leading-7 text-[color:var(--gh-body)]">Live courses designed for at-home English learners, with structured modules, assignments, feedback, and parent-friendly progress tracking.</p>
        </div>
    </section>

    <section class="mx-auto grid max-w-7xl gap-6 px-4 py-10 sm:px-6 lg:px-8">
        @foreach ($courses as $course)
            <article class="gh-card grid overflow-hidden md:grid-cols-[340px_1fr]">
                <img class="h-full min-h-64 w-full object-cover" src="{{ $course->cover_image }}" alt="{{ $course->title }}">
                <div class="p-6">
                    <div class="flex flex-wrap items-center gap-2 text-xs font-black uppercase tracking-wide">
                        <span class="gh-pill bg-[var(--gh-mint)] px-3 py-1 text-[color:var(--gh-green-dark)]">{{ $course->cefr_level }}</span>
                        <span class="gh-pill bg-[var(--gh-blue-bg)] px-3 py-1 text-[color:var(--gh-blue-dark)]">{{ $course->code }}</span>
                        <span class="gh-pill bg-[var(--gh-yellow-bg)] px-3 py-1 text-[color:var(--gh-yellow-dark)]">{{ $course->duration }}</span>
                    </div>
                    <h2 class="mt-4 text-2xl">{{ $course->title }}</h2>
                    <p class="mt-2 text-sm font-bold text-[color:var(--gh-green-dark)]">{{ $course->program->name }} - {{ $course->schedule }}</p>
                    <p class="mt-4 leading-7 text-[color:var(--gh-body)]">{{ $course->description }}</p>
                    <div class="mt-5 grid gap-3 text-sm text-[color:var(--gh-body)] sm:grid-cols-3">
                        <div class="rounded-[16px] bg-[var(--gh-cream)] p-3"><strong class="block text-[color:var(--gh-ink)]">{{ $course->lessons_count }}</strong> lessons</div>
                        <div class="rounded-[16px] bg-[var(--gh-cream)] p-3"><strong class="block text-[color:var(--gh-ink)]">{{ $course->assignments_count }}</strong> assignments</div>
                        <div class="rounded-[16px] bg-[var(--gh-cream)] p-3"><strong class="block text-[color:var(--gh-ink)]">${{ number_format($course->price, 0) }}</strong> cohort price</div>
                    </div>
                    <a class="gh-btn-green mt-6 inline-flex px-5 py-3 text-sm" href="{{ route('courses.show', $course) }}">Open syllabus</a>
                </div>
            </article>
        @endforeach
    </section>
</x-layouts.app>
