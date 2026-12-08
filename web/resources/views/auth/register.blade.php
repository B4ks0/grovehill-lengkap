<x-layouts.app title="Register - Grovehill LMS">
    <section class="mx-auto max-w-3xl px-4 py-12 sm:px-6 lg:px-8">
        <div class="gh-band-mint relative overflow-hidden rounded-[28px] p-7 sm:p-9">
            <span class="gh-confetti right-8 top-8 bg-[var(--gh-yellow)]"></span>
            <p class="gh-kicker">Student profile</p>
        <h1 class="mt-2 text-4xl font-black">Create a Grovehill learner account</h1>
            <p class="mt-3 leading-7 text-[var(--gh-body)]">Set up a learner profile so lessons, assignments, quizzes, and session progress can be personalized.</p>
        </div>
        <form method="POST" action="{{ route('register.store') }}" class="gh-card mt-8 grid gap-4 p-6">
            @csrf
            <div class="grid gap-4 md:grid-cols-2">
                <input class="input" name="name" value="{{ old('name') }}" placeholder="Student name" required>
                <input class="input" name="guardian_name" value="{{ old('guardian_name') }}" placeholder="Parent or guardian">
                <input class="input" type="email" name="email" value="{{ old('email') }}" placeholder="Email" required>
                <input class="input" name="phone" value="{{ old('phone') }}" placeholder="Phone">
                <input class="input" name="english_level" value="{{ old('english_level') }}" placeholder="English level">
                <input class="input" type="password" name="password" placeholder="Password" required>
                <input class="input" type="password" name="password_confirmation" placeholder="Confirm password" required>
            </div>
            @if ($errors->any())
                <div class="rounded-[18px] bg-red-50 p-4 text-sm font-semibold text-red-800">
                    {{ $errors->first() }}
                </div>
            @endif
            <button class="gh-btn-green px-5 py-3 text-sm">Create account</button>
        </form>
    </section>
</x-layouts.app>
