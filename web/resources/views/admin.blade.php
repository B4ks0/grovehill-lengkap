<x-layouts.app title="Admin Dashboard - Grovehill LMS">
    @php($months = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'])
    <section class="mx-auto max-w-7xl px-3 py-5 sm:px-6 sm:py-10 lg:px-8">
        <p class="gh-kicker">Instructor operations</p>
        <h1 class="mt-2 text-3xl sm:text-4xl">Grovehill teaching dashboard</h1>
        <p class="mt-4 max-w-3xl leading-7 text-[color:var(--gh-body)]">Satu dashboard untuk publish materi, tugas, quiz, tagihan, laporan, dan rencana belajar per siswa.</p>

        <a href="{{ route('admin.bloom') }}" class="inline-flex mt-5 rounded-full bg-[var(--gh-green)] px-5 py-3 text-sm font-black text-white">Nilai kemampuan Bloom →</a>

        <div class="mt-6 grid grid-cols-2 gap-3 md:grid-cols-5">
            <div class="gh-card p-4"><p class="text-3xl font-black text-[color:var(--gh-green-dark)]">{{ $courses->count() }}</p><p class="text-sm font-bold text-[color:var(--gh-muted)]">Courses</p></div>
            <div class="gh-card p-4"><p class="text-3xl font-black text-[color:var(--gh-blue-dark)]">{{ $students->count() }}</p><p class="text-sm font-bold text-[color:var(--gh-muted)]">Students</p></div>
            <div class="gh-card p-4"><p class="text-3xl font-black text-[color:var(--gh-yellow-dark)]">{{ $invoices->count() }}</p><p class="text-sm font-bold text-[color:var(--gh-muted)]">Tagihan</p></div>
            <div class="gh-card p-4"><p class="text-3xl font-black text-[color:var(--gh-green-dark)]">{{ $reports->count() }}</p><p class="text-sm font-bold text-[color:var(--gh-muted)]">Laporan</p></div>
            <div class="gh-card p-4"><p class="text-3xl font-black text-[color:var(--gh-blue-dark)]">{{ $personalQuizzes->count() }}</p><p class="text-sm font-bold text-[color:var(--gh-muted)]">Quiz personal</p></div>
        </div>

        <div class="mt-6 grid gap-5 xl:grid-cols-[0.8fr_1.2fr]">
            <section class="gh-card p-5">
                <h2 class="text-xl">Student accounts</h2>
                <div class="mt-4 space-y-3">
                    @foreach ($students as $student)
                        <div class="rounded-[16px] bg-[var(--gh-cream)] p-4">
                            <div class="flex items-start justify-between gap-3">
                                <div>
                                    <p class="font-black text-[color:var(--gh-ink)]">{{ $student->name }}</p>
                                    <p class="text-sm text-[color:var(--gh-body)]">{{ $student->nickname }} · {{ $student->email }}</p>
                                    <p class="text-xs font-bold text-[color:var(--gh-muted)]">Wali: {{ $student->guardian_name }} · Level {{ $student->english_level }}</p>
                                </div>
                                @if ($student->meet_unlocked)
                                    <span class="gh-pill bg-[var(--gh-green)] px-3 py-1 text-xs font-black text-white">Meet ON</span>
                                @else
                                    <span class="gh-pill bg-[var(--gh-line)] px-3 py-1 text-xs font-black text-[color:var(--gh-muted)]">Meet OFF</span>
                                @endif
                            </div>
                            <p class="mt-2 text-xs text-[color:var(--gh-muted)]">
                                Kelola sesi meet di
                                <a href="{{ env('BACKEND_APP_URL', 'http://127.0.0.1:8001') }}/sesi-meet/" target="_blank" class="font-black text-[color:var(--gh-green-dark)] underline">panel admin backend →</a>
                            </p>
                        </div>
                    @endforeach
                </div>
            </section>

            <section class="gh-card p-5">
                <h2 class="text-xl">Publish LMS content per siswa</h2>
                <div class="mt-5 grid gap-4 lg:grid-cols-3">
                    <form method="POST" action="{{ route('admin.materials.store') }}"
                          enctype="multipart/form-data" class="grid gap-3 rounded-[16px] bg-[var(--gh-cream)] p-4">
                        @csrf
                        <h3 class="font-black">Materi personal</h3>
                        <select class="input" name="assigned_user_id" required>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}">{{ $student->nickname ?? $student->name }} - {{ $student->english_level }}</option>
                            @endforeach
                        </select>
                        <div class="rounded-[12px] bg-white px-3 py-2 text-xs text-[color:var(--gh-muted)]">
                            Instruktur: <span class="font-black text-[color:var(--gh-ink)]">{{ $authInstructor }}</span>
                        </div>
                        <input class="input" name="title" placeholder="Judul materi" required>
                        <input class="input" name="skill_focus" placeholder="Skill focus (Grammar, Speaking...)" required>
                        <input class="input" type="number" name="estimated_minutes" value="10" min="1" required>
                        <input class="input" type="date" name="published_on" required>
                        <textarea class="input min-h-20" name="summary" placeholder="Deskripsi singkat materi" required></textarea>
                        <textarea class="input min-h-28" name="content_text" placeholder="Isi teks materi (opsional)"></textarea>
                        <div>
                            <input class="input" name="url" placeholder="🔗 Link materi (YouTube / Drive / PDF / Gambar)">
                            <p class="mt-1 text-[10px] text-[color:var(--gh-muted)]">YouTube · Google Drive · Link PDF · Link gambar · Link apapun</p>
                        </div>
                        <button class="gh-btn-blue px-4 py-3 text-sm">Publish materi</button>
                    </form>

                    <form method="POST" action="{{ route('admin.assignments.store') }}" class="grid gap-3 rounded-[16px] bg-[var(--gh-mint)] p-4">
                        @csrf
                        <h3 class="font-black">Tugas personal</h3>
                        @if (session('status_error'))
                            <p class="rounded-[10px] bg-red-50 px-3 py-2 text-xs font-bold text-red-600">{{ session('status_error') }}</p>
                        @endif
                        <p class="text-xs text-[color:var(--gh-muted)]">⚠️ Hanya 1 tugas aktif per siswa dalam satu waktu.</p>
                        <select class="input" name="assigned_user_id" required>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}">{{ $student->nickname ?? $student->name }} - {{ $student->english_level }}</option>
                            @endforeach
                        </select>
                        {{-- hidden course_id: use fallback course --}}
                        <input type="hidden" name="course_id" value="{{ $courses->first()?->id }}">
                        <input class="input" name="title" placeholder="Judul tugas" required>
                        <select class="input" name="type" required>
                            <option value="">-- Jenis tugas --</option>
                            <option value="editorial">✏️ Editorial (teks bebas)</option>
                            <option value="audio">Audio / Speaking practice</option>
                            <option value="essay">📝 Essay (soal bernomor)</option>
                            <option value="quiz">🧩 Quiz (pilihan ganda)</option>
                            <option value="flashcard">Flashcard match (JSON vocab)</option>
                        </select>
                        <input class="input" name="skill_focus" placeholder="Skill focus" required>
                        <div class="grid grid-cols-2 gap-2">
                            <input class="input" type="number" name="publication_days" min="1" max="365" value="7" placeholder="Hari tayang" required>
                            <select class="input" name="status" required>
                                <option value="draft">Draft</option>
                                <option value="published" selected>Publikasi</option>
                            </select>
                        </div>
                        <div class="rounded-[10px] bg-[var(--gh-mint)] px-3 py-2 text-xs text-[color:var(--gh-green-dark)]">
                            📅 Deadline = tanggal publish + durasi tayang
                        </div>
                        <textarea class="input min-h-24" name="brief" placeholder='Instruksi tugas atau JSON flashcard: [{"no":1,"indo":"apel","english":"apple","poin":10}]' required></textarea>
                        <button class="gh-btn-green px-4 py-3 text-sm">Simpan tugas</button>
                    </form>

                    <form method="POST" action="{{ route('admin.quizzes.store') }}" class="grid gap-3 rounded-[16px] bg-[var(--gh-yellow-bg)] p-4">
                        @csrf
                        <h3 class="font-black">Quiz personal</h3>
                        <select class="input" name="assigned_user_id" required>
                            @foreach ($students as $student)
                                <option value="{{ $student->id }}">{{ $student->nickname ?? $student->name }} - {{ $student->english_level }}</option>
                            @endforeach
                        </select>
                        <select class="input" name="course_id" required>
                            @foreach ($courses as $course)
                                <option value="{{ $course->id }}">{{ $course->code }}</option>
                            @endforeach
                        </select>
                        <input class="input" name="title" placeholder="Quiz title" required>
                        <input class="input" name="level" placeholder="Level" required>
                        <input class="input" name="skill_focus" placeholder="Skill focus" required>
                        <textarea class="input min-h-20" name="instructions" placeholder="Instructions" required></textarea>
                        <input class="input" name="question_prompt" placeholder="Question" required>
                        <input class="input" name="choice_a" placeholder="Choice A" required>
                        <input class="input" name="choice_b" placeholder="Choice B" required>
                        <input class="input" name="choice_c" placeholder="Choice C" required>
                        <input class="input" name="answer" placeholder="Correct answer text" required>
                        <input class="input" type="number" name="time_limit_minutes" value="10" min="1" required>
                        <input class="input" type="number" name="points" value="50" min="1" required>
                        <button class="gh-btn-yellow px-4 py-3 text-sm">Publish quiz</button>
                    </form>
                </div>
            </section>
        </div>

        <div class="mt-6 grid gap-5 xl:grid-cols-3">
            <form method="POST" action="{{ route('admin.invoices.store') }}" class="gh-card grid gap-3 p-5">
                @csrf
                <h2 class="text-xl">Pembayaran paket</h2>
                <p class="text-sm text-slate-600">Paket, biaya, dan tanggal mulai mengikuti sesi belajar yang diatur di panel Django.</p>
                <select class="input" name="user_id" required>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}">{{ $student->name }}</option>
                    @endforeach
                </select>
                <label class="text-sm">Total pembayaran diterima</label>
                <input class="input" type="number" name="paid_amount" min="0" placeholder="Kosongkan jika tidak berubah">
                <label class="text-sm">Tanggal pembayaran</label>
                <input class="input" type="date" name="paid_on" value="{{ now()->toDateString() }}">
                <select class="input" name="payment_method">
                    <option value="">Metode pembayaran</option>
                    <option value="cash">Tunai</option>
                    <option value="transfer_bank">Transfer bank</option>
                    <option value="ewallet">E-wallet</option>
                </select>
                <button class="gh-btn-green px-4 py-3 text-sm">Simpan pembayaran</button>
            </form>

            <form method="POST" action="{{ route('admin.reports.store') }}" class="gh-card grid gap-3 p-5">
                @csrf
                <h2 class="text-xl">Terbitkan laporan</h2>
                <select class="input" name="user_id" required>
                    @foreach ($students as $student)
                        <option value="{{ $student->id }}">{{ $student->nickname ?? $student->name }}</option>
                    @endforeach
                </select>
                <select class="input" name="course_id">
                    <option value="">Personal coaching</option>
                    @foreach ($courses as $course)
                        <option value="{{ $course->id }}">{{ $course->code }}</option>
                    @endforeach
                </select>
                <input class="input" name="title" value="Backend Progress Report" required>
                <div class="grid grid-cols-2 gap-3">
                    <select class="input" name="period_month" required>
                        @foreach ($months as $month)
                            <option value="{{ $month }}">{{ $month }}</option>
                        @endforeach
                    </select>
                    <input class="input" type="number" name="period_year" value="{{ now()->year }}" required>
                </div>
                <div class="grid grid-cols-3 gap-3">
                    <input class="input" name="cefr_level" value="A1" required>
                    <input class="input" name="target_level" value="A2">
                    <input class="input" name="final_grade" value="B" required>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <input class="input" name="listening" placeholder="Listening" value="B" required>
                    <input class="input" name="reading" placeholder="Reading" value="B" required>
                    <input class="input" name="writing" placeholder="Writing" value="B" required>
                    <input class="input" name="speaking" placeholder="Speaking" value="C" required>
                    <input class="input" name="grammar" placeholder="Grammar" value="B" required>
                    <input class="input" name="vocabulary" placeholder="Vocabulary" value="B" required>
                </div>
                <input class="input" type="date" name="published_on" value="{{ now()->toDateString() }}" required>
                <textarea class="input min-h-24" name="instructor_note" placeholder="Catatan instruktur"></textarea>
                <textarea class="input min-h-20" name="recommendation" placeholder="Rekomendasi"></textarea>
                <button class="gh-btn-blue px-4 py-3 text-sm">Publish laporan</button>
            </form>

            <div class="gh-card grid gap-3 p-5">
                <h2 class="text-xl">Terbitkan rencana</h2>

                @if ($errors->hasBag('default') && $errors->any())
                    <div class="rounded-[10px] bg-red-50 px-3 py-2 text-xs font-bold text-red-600">
                        @foreach ($errors->all() as $error)
                            <p>{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.plans.store') }}" class="grid gap-3">
                    @csrf
                    <select class="input" name="user_id" required>
                        @foreach ($students as $student)
                            <option value="{{ $student->id }}" {{ old('user_id') == $student->id ? 'selected' : '' }}>{{ $student->nickname ?? $student->name }}</option>
                        @endforeach
                    </select>
                    <select class="input" name="course_id">
                        <option value="">Personal coaching</option>
                        @foreach ($courses as $course)
                            <option value="{{ $course->id }}" {{ old('course_id') == $course->id ? 'selected' : '' }}>{{ $course->code }}</option>
                        @endforeach
                    </select>
                    <div class="grid grid-cols-2 gap-3">
                        <input class="input" name="current_level" value="{{ old('current_level', 'A1') }}" placeholder="Level saat ini" required>
                        <input class="input" name="target_level" value="{{ old('target_level', 'A2') }}" placeholder="Target level" required>
                    </div>
                    <input class="input" name="primary_goal" value="{{ old('primary_goal') }}" placeholder="Target belajar utama" required>
                    <input class="input" name="focus_skills" value="{{ old('focus_skills') }}" placeholder="speaking, grammar, vocabulary" required>
                    <textarea class="input min-h-28" name="weekly_routine" placeholder="Senin: Review kosakata&#10;Rabu: Latihan speaking&#10;Jumat: Refleksi quiz" required>{{ old('weekly_routine') }}</textarea>
                    <input class="input" type="date" name="review_on" value="{{ old('review_on', now()->addWeeks(4)->toDateString()) }}">
                    <textarea class="input min-h-20" name="teacher_note" placeholder="Catatan guru (opsional)">{{ old('teacher_note') }}</textarea>
                    <button class="gh-btn-yellow px-4 py-3 text-sm">Publish rencana</button>
                </form>

                @php($allPlans = \App\Models\LearningPlan::query()->with('user')->latest()->take(10)->get())
                @if ($allPlans->isNotEmpty())
                    <div class="mt-2 border-t border-[var(--gh-line)] pt-3">
                        <p class="text-xs font-black uppercase text-[color:var(--gh-muted)]">Rencana tersimpan</p>
                        <div class="mt-2 space-y-2">
                            @foreach ($allPlans as $plan)
                                <div class="flex items-center justify-between gap-2 rounded-[10px] bg-[var(--gh-cream)] px-3 py-2">
                                    <div class="min-w-0">
                                        <p class="text-xs font-black text-[color:var(--gh-ink)]">{{ $plan->user->nickname ?? $plan->user->name }}</p>
                                        <p class="truncate text-xs text-[color:var(--gh-muted)]">{{ $plan->primary_goal ?: '—' }}</p>
                                        <p class="text-xs text-[color:var(--gh-muted)]">{{ $plan->current_level }} → {{ $plan->target_level }} · {{ $plan->status === 'active' ? 'Aktif' : ucfirst($plan->status) }}{{ $plan->backend_plan_id ? ' · Sync' : ' · Manual' }}</p>
                                    </div>
                                    <div class="flex shrink-0 gap-1">
                                        <a href="{{ route('admin.plans.preview', $plan) }}" target="_blank"
                                           class="rounded-full bg-[var(--gh-green)] px-2 py-1 text-xs font-black text-white">Preview</a>
                                        <form method="POST" action="{{ route('admin.plans.destroy', $plan) }}" onsubmit="return confirm('Hapus rencana ini?')">
                                            @csrf @method('DELETE')
                                            <button class="rounded-full bg-red-100 px-2 py-1 text-xs font-black text-red-600">Hapus</button>
                                        </form>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>
        </div>

        <div class="mt-6 grid gap-5 lg:grid-cols-[1fr_0.9fr]">
            <section class="gh-card overflow-hidden">
                <div class="border-b border-[var(--gh-line)] p-5">
                    <h2 class="text-xl font-black">Recent billing and reports</h2>
                </div>
                <div class="grid gap-4 p-5 md:grid-cols-2">
                    <div>
                        <p class="font-black text-[color:var(--gh-ink)]">Tagihan terbaru</p>
                        <div class="mt-3 space-y-3">
                            @foreach ($invoices->take(6) as $invoice)
                                <div class="rounded-[16px] bg-[var(--gh-cream)] p-3 text-sm">
                                    <p class="font-black">{{ $invoice->user->nickname ?? $invoice->user->name }} - {{ $invoice->period_month }}</p>
                                    <p class="text-[color:var(--gh-body)]">Rp {{ number_format($invoice->amount, 0, ',', '.') }} - {{ strtoupper($invoice->status) }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    <div>
                        <p class="font-black text-[color:var(--gh-ink)]">Laporan terbaru</p>
                        <div class="mt-3 space-y-3">
                            @foreach ($reports->take(6) as $report)
                                <div class="rounded-[16px] bg-[var(--gh-blue-bg)] p-3 text-sm">
                                    <p class="font-black">{{ $report->user->nickname ?? $report->user->name }} - {{ $report->period_month }}</p>
                                    <p class="text-[color:var(--gh-body)]">{{ $report->cefr_level }} - Grade {{ $report->final_grade }}</p>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </section>

            <section class="space-y-5">
                <div class="gh-card p-5">
                    <h2 class="text-xl font-black">Monthly session progress</h2>
                    <div class="mt-4 space-y-3">
                        @foreach ($students as $student)
                            @php($sessions = $studentSessions->where('user_id', $student->id))
                            <div class="rounded-[16px] bg-[var(--gh-mint)] p-4">
                                <div class="flex items-center justify-between gap-3">
                                    <div>
                                        <p class="font-black">{{ $student->nickname ?? $student->name }}</p>
                                        <p class="text-sm text-[var(--gh-body)]">Completed {{ $sessions->where('status', 'completed')->count() }} / {{ $sessions->count() }} sessions this month</p>
                                    </div>
                                    <span class="gh-pill bg-white px-2 py-1 text-xs text-[var(--gh-green-dark)]">{{ now()->format('M') }}</span>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div class="gh-card p-5">
                    <h2 class="text-xl font-black">Placement pipeline</h2>
                    <div class="mt-4 space-y-4">
                        @foreach ($inquiries as $inquiry)
                            <div class="rounded-[16px] border-l-4 border-[var(--gh-green)] bg-[var(--gh-cream)] p-4">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="font-bold">{{ $inquiry->student_name }} - {{ $inquiry->age_group }}</p>
                                    <span class="gh-pill bg-white px-2 py-1 text-xs font-bold text-[var(--gh-green-dark)]">
                                        {{ $inquiry->registration_type === 'self' ? 'Mandiri' : 'Dengan wali' }}
                                    </span>
                                </div>
                                <p class="mt-1 text-sm text-[var(--gh-body)]">
                                    {{ $inquiry->registration_type === 'self' ? 'Kontak: peserta sendiri' : 'Wali: '.$inquiry->parent_name }}
                                </p>
                                <p class="text-sm text-[var(--gh-body)]">{{ $inquiry->current_level }} - {{ $inquiry->email }}</p>
                                <p class="mt-2 text-sm leading-6 text-[var(--gh-body)]">{{ $inquiry->learning_goals }}</p>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>
        </div>
    </section>
</x-layouts.app>
