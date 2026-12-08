<?php

use App\Models\Appointment;
use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\Inquiry;
use App\Models\LearningPlan;
use App\Models\LearningActivity;
use App\Models\Lesson;
use App\Models\LessonSession;
use App\Models\Program;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\ResourceItem;
use App\Models\StudentInvoice;
use App\Models\StudentReport;
use App\Models\Submission;
use App\Models\User;
use App\Support\BackendProgressSync;
use App\Support\LearningActivityCatalog;
use App\Support\Recaptcha;
use App\Support\SimplePdf;
use Dompdf\Dompdf;
use Dompdf\Options;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Carbon;

Route::get('/lang/{locale}', function (string $locale) {
    abort_if(!in_array($locale, ['en', 'id']), 404);
    session(['locale' => $locale]);
    return back();
})->name('lang.switch');

Route::get('/', fn () => view('home', gh_home_data()))->name('home');

Route::get('/class-1b/daily-activities', [\App\Http\Controllers\Class1BPresentationController::class, 'display'])->name('class-1b.daily-activities');
Route::get('/class-1b/daily-activities/state', [\App\Http\Controllers\Class1BPresentationController::class, 'state'])->name('class-1b.daily-activities.state');
Route::get('/class-1b/daily-activities/remote/{token}', [\App\Http\Controllers\Class1BPresentationController::class, 'remote'])->name('class-1b.daily-activities.remote');
Route::post('/class-1b/daily-activities/remote/{token}/state', [\App\Http\Controllers\Class1BPresentationController::class, 'update'])->name('class-1b.daily-activities.update');

Route::get('/galeri', [\App\Http\Controllers\GalleryController::class, 'index'])->name('gallery.index');
Route::get('/en/galeri', [\App\Http\Controllers\GalleryController::class, 'index'])->name('en.gallery.index');
Route::get('/id/galeri', fn () => redirect('/galeri', 301));

Route::get('/blog', [\App\Http\Controllers\BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/{slug}', [\App\Http\Controllers\BlogController::class, 'show'])->name('blog.show');
Route::get('/en/blog', [\App\Http\Controllers\BlogController::class, 'index'])->name('en.blog.index');
Route::get('/en/blog/{slug}', [\App\Http\Controllers\BlogController::class, 'show'])->name('en.blog.show');

Route::get('/courses', fn () => redirect()->route('home'))->name('courses.index');
Route::get('/courses/{course:slug}', fn () => redirect()->route('home'))->name('courses.show');

Route::view('/daftar', 'consultation')->name('daftar');

// Alamat lama tetap hidup supaya tautan yang sudah tersebar dan hasil
// pencarian yang sudah terindeks tidak mati — semuanya dialihkan permanen
// ke /daftar, jadi hanya ada satu alamat kanonik.
Route::get('/konsultasi-gratis', fn () => redirect('/daftar', 301));
Route::get('/register', fn () => redirect('/daftar', 301));

// --- Halaman publik yang bisa diindeks Google ---------------------------
// Beranda saja tidak cukup: orang mencari "biaya les bahasa inggris" dan
// pertanyaan spesifik, dan Google butuh satu halaman per topik.
Route::get('/paket', fn () => view('paket-index'))->name('paket.index');

Route::get('/paket/{slug}', fn (string $slug) => view('paket-show', gh_paket_data($slug)))->name('paket.show');

Route::view('/faq', 'faq')->name('faq');

Route::view('/tentang', 'tentang')->name('tentang');

Route::view('/kebijakan-privasi', 'privacy')->name('privacy');

// ==========================================================================
// Versi bahasa: /en/... untuk Inggris, /id/... dialihkan ke akar.
//
// Bahasa Indonesia SENGAJA tetap di akar tanpa awalan. URL itulah yang sudah
// dikirim ke Google Search Console; memindahkannya ke /id/ berarti membuang
// pekerjaan indexing dan menciptakan duplikat. Jadi:
//
//   /paket      -> Indonesia (kanonik)
//   /en/paket   -> Inggris
//   /id/paket   -> 301 ke /paket   (alamat ini tetap bekerja, tapi tidak diindeks)
//
// Pasangan Indonesia<->Inggris diberitahukan ke Google lewat tag hreflang di
// resources/views/partials/seo.blade.php.
// ==========================================================================
Route::prefix('en')->name('en.')->group(function () {
    // setLocale dipanggil di dalam closure — dijalankan SETELAH middleware
    // SetLocale, jadi nilainya menang atas pilihan yang tersimpan di sesi.
    Route::get('/', function () {
        app()->setLocale('en');
        return view('home', gh_home_data());
    })->name('home');

    Route::get('/paket', function () {
        app()->setLocale('en');
        return view('paket-index');
    })->name('paket.index');

    Route::get('/paket/{slug}', function (string $slug) {
        app()->setLocale('en');
        return view('paket-show', gh_paket_data($slug));
    })->name('paket.show');

    Route::get('/faq', function () {
        app()->setLocale('en');
        return view('faq');
    })->name('faq');

    Route::get('/tentang', function () {
        app()->setLocale('en');
        return view('tentang');
    })->name('tentang');

    Route::get('/privacy', function () {
        app()->setLocale('en');
        return view('privacy');
    })->name('privacy');

    Route::get('/register', function () {
        app()->setLocale('en');
        return view('consultation');
    })->name('daftar');

    Route::get('/konsultasi-gratis', fn () => redirect('/en/register', 301));
    Route::get('/daftar', fn () => redirect('/en/register', 301));
});

// /id/... hanya alias. Dialihkan permanen ke alamat kanonik tanpa awalan
// supaya tidak pernah ada dua URL berbeda dengan isi yang sama.
Route::get('/id/{path?}', function (?string $path = null) {
    return redirect('/' . ltrim((string) $path, '/'), 301);
})->where('path', '.*');

// Peta situs untuk Google Search Console. Sengaja dibuat dari daftar tetap,
// bukan hasil pindai basis data: halaman /portal butuh login, jadi tidak
// boleh masuk sitemap. Tambahkan baris baru di sini setiap kali ada
// halaman publik baru (paket, FAQ, artikel).
Route::get('/sitemap.xml', function () {
    $halaman = [
        ['/', 'weekly', '1.0'],
        ['/paket', 'monthly', '0.9'],
        ['/blog', 'weekly', '0.8'],
        ['/en/blog', 'weekly', '0.6'],
        ['/paket/starter', 'monthly', '0.8'],
        ['/paket/reguler', 'monthly', '0.8'],
        ['/paket/intensif', 'monthly', '0.8'],
        ['/faq', 'monthly', '0.7'],
        ['/tentang', 'monthly', '0.7'],
        ['/kebijakan-privasi', 'yearly', '0.3'],
        ['/daftar', 'monthly', '0.9'],
        ['/login', 'monthly', '0.6'],
        ['/en', 'weekly', '0.5'],
        ['/en/paket', 'monthly', '0.4'],
        ['/en/paket/starter', 'monthly', '0.4'],
        ['/en/paket/reguler', 'monthly', '0.4'],
        ['/en/paket/intensif', 'monthly', '0.4'],
        ['/en/faq', 'monthly', '0.4'],
        ['/en/tentang', 'monthly', '0.4'],
        ['/en/privacy', 'yearly', '0.2'],
        ['/en/register', 'monthly', '0.4'],
    ];
    foreach (\App\Models\BlogArticle::published()->get(['slug', 'title_en', 'summary_en', 'body_en']) as $article) {
        $halaman[] = ['/blog/' . rawurlencode($article->slug), 'monthly', '0.7'];
        if ($article->hasEnglish()) $halaman[] = ['/en/blog/' . rawurlencode($article->slug), 'monthly', '0.5'];
    }
    $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n"
         . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
    foreach ($halaman as [$path, $freq, $prio]) {
        $xml .= '  <url><loc>https://grovehill.co.id' . $path . '</loc>'
              . '<changefreq>' . $freq . '</changefreq>'
              . '<priority>' . $prio . '</priority></url>' . "\n";
    }
    $xml .= '</urlset>';

    return response($xml, 200, ['Content-Type' => 'application/xml; charset=UTF-8']);
})->name('sitemap');

// /public dan /public/* → portal (biar tidak 404)
Route::get('/public{path}', fn () => redirect('/portal', 301))
    ->where('path', '(/.*)?');

Route::post('/inquiries', function (Request $request) {
    // Honeypot anti-spam: kolom 'website' disembunyikan dari manusia & harus kosong.
    // Kalau terisi (bot) → balas seolah biasa TANPA menyimpan, agar bot tak tahu terdeteksi.
    if (filled($request->input('website'))) {
        return redirect()->route('daftar');
    }

    Recaptcha::validate($request, 'inquiry');

    $validated = $request->validate([
        'registration_type' => ['required', 'in:self,guardian'],
        'parent_name' => ['nullable', 'required_if:registration_type,guardian', 'string', 'max:255'],
        'student_name' => ['required', 'string', 'max:255'],
        'jenis_kelamin' => ['required', 'in:L,P'],
        'email' => ['nullable', 'email', 'max:255'],
        'wa_number' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{7,30}$/'],
        'age_group' => ['required', 'in:anak,remaja,dewasa'],
        'program' => ['required', 'in:privat,classroom'],
        'alamat' => ['required', 'string', 'max:255'],
        'kelurahan' => ['required', 'string', 'max:120'],
        'kecamatan' => ['required', 'string', 'max:120'],
        'kota' => ['required', 'string', 'max:120'],
        'provinsi' => ['required', 'string', 'max:120'],
    ]);

    if ($validated['registration_type'] === 'self' && $validated['age_group'] !== 'dewasa') {
        throw \Illuminate\Validation\ValidationException::withMessages([
            'age_group' => __('reg_adult_self_only'),
        ]);
    }

    $email = $validated['email'] ?? '';  // email opsional → simpan string kosong bila tak diisi
    $isSelfRegistration = $validated['registration_type'] === 'self';
    $registrantName = $isSelfRegistration
        ? $validated['student_name']
        : $validated['parent_name'];

    $programLabel = $validated['program'] === 'classroom'
        ? __('program_classroom_label')
        : __('program_privat_label');

    // Kelompok usia disimpan sebagai label lengkap + angka (data internal Indonesia).
    $ageLabels = [
        'anak'   => 'Anak (6–12 tahun)',
        'remaja' => 'Remaja (13–17 tahun)',
        'dewasa' => 'Dewasa (18+ tahun)',
    ];
    $ageLabel = $ageLabels[$validated['age_group']];

    $goalsLines = [];

    $hasRegistrationTypeColumn = \Illuminate\Support\Facades\Schema::hasColumn('inquiries', 'registration_type');
    if (! $hasRegistrationTypeColumn) {
        $goalsLines[] = 'Jenis pendaftaran: '.($isSelfRegistration ? 'Mandiri' : 'Dengan orang tua/wali');
    }

    // Kolom alamat (alamat/kelurahan/kecamatan/kota) mungkin belum ada → fallback catat di learning_goals.
    $hasAddrCols = \Illuminate\Support\Facades\Schema::hasColumn('inquiries', 'kota');
    if (! $hasAddrCols) {
        $goalsLines[] = 'Alamat: '.$validated['alamat'];
        $goalsLines[] = 'Kelurahan: '.$validated['kelurahan'];
        $goalsLines[] = 'Kecamatan: '.$validated['kecamatan'];
        $goalsLines[] = 'Kota/Kabupaten: '.$validated['kota'];
    }

    // Kolom provinsi mungkin belum ada → fallback catat di learning_goals.
    $hasProvCol = \Illuminate\Support\Facades\Schema::hasColumn('inquiries', 'provinsi');
    if (! $hasProvCol) {
        $goalsLines[] = 'Provinsi: '.$validated['provinsi'];
    }

    $genderNama = $validated['jenis_kelamin'] === 'P' ? 'Perempuan' : 'Laki-laki';
    $hasGenderCol = \Illuminate\Support\Facades\Schema::hasColumn('inquiries', 'jenis_kelamin');
    if (! $hasGenderCol) {
        $goalsLines[] = 'Jenis kelamin: '.$genderNama;
    }

    $hasProgramColumn = \Illuminate\Support\Facades\Schema::hasColumn('inquiries', 'program');
    if (! $hasProgramColumn) {
        array_unshift($goalsLines, __('consultation_program_label').': '.$programLabel);
    }

    // Kolom wa_number mungkin belum ada → fallback catat di learning_goals.
    $hasWaColumn = \Illuminate\Support\Facades\Schema::hasColumn('inquiries', 'wa_number');
    if (! $hasWaColumn) {
        array_unshift($goalsLines, __('reg_wa_number_label').': '.$validated['wa_number']);
    }

    $payload = [
        // Kolom warisan ini wajib terisi. Untuk pendaftar mandiri, isinya adalah
        // nama peserta sendiri; registration_type membedakan maknanya.
        'parent_name' => $registrantName,
        'student_name' => $validated['student_name'],
        'email' => $email,
        'age_group' => $ageLabel,
        'current_level' => '',
        'learning_goals' => implode("\n\n", $goalsLines),
    ];
    if ($hasRegistrationTypeColumn) {
        $payload['registration_type'] = $validated['registration_type'];
    }
    if ($hasProgramColumn) {
        $payload['program'] = $validated['program'];
    }
    if ($hasWaColumn) {
        $payload['wa_number'] = $validated['wa_number'];
    }
    if ($hasAddrCols) {
        $payload['alamat'] = $validated['alamat'];
        $payload['kelurahan'] = $validated['kelurahan'];
        $payload['kecamatan'] = $validated['kecamatan'];
        $payload['kota'] = $validated['kota'];
    }
    if ($hasProvCol) {
        $payload['provinsi'] = $validated['provinsi'];
    }
    if ($hasGenderCol) {
        $payload['jenis_kelamin'] = $validated['jenis_kelamin'];
    }

    Inquiry::query()->create($payload);

    // Pesan WhatsApp otomatis: seluruh data pendaftaran + permintaan (Bahasa Indonesia,
    // ditujukan ke tim Grovehill — tidak ikut locale UI pengunjung).
    $programNama = $validated['program'] === 'classroom' ? 'Les Classroom' : 'Les Privat';
    $waNumber = '6280000000000';
    $openingMessage = $isSelfRegistration
        ? 'Halo Grovehill, saya '.$validated['student_name'].' ingin mendaftar les untuk diri saya sendiri.'
        : 'Halo Grovehill, saya '.$validated['parent_name'].' ingin mendaftarkan les untuk '.$validated['student_name'].'.';
    $waText = implode("\n", [
        $openingMessage,
        '',
        'Jenis pendaftaran: '.($isSelfRegistration ? 'Mandiri (peserta mendaftar sendiri)' : 'Dengan orang tua/wali'),
        'Program: '.$programNama,
        'Kelompok usia: '.$ageLabel,
        'Jenis kelamin: '.$genderNama,
        'WhatsApp aktif: '.$validated['wa_number'],
        'Email: '.($email !== '' ? $email : '-'),
        '',
        'Alamat: '.$validated['alamat'],
        'Kelurahan: '.$validated['kelurahan'],
        'Kecamatan: '.$validated['kecamatan'],
        'Kota/Kabupaten: '.$validated['kota'],
        'Provinsi: '.$validated['provinsi'],
        '',
        'Mohon info langkah pendaftaran selanjutnya. Terima kasih.',
    ]);
    $waUrl = 'https://wa.me/'.$waNumber.'?text='.rawurlencode($waText);

    return redirect()->route('registration.done')->with([
        'gh_wa_url'   => $waUrl,
        'gh_reg_name' => $validated['student_name'],
    ]);
})->middleware('throttle:5,1')->name('inquiries.store');

Route::get('/pendaftaran-berhasil', function () {
    $waUrl = session('gh_wa_url');
    if (! $waUrl) {
        return redirect()->route('daftar');
    }

    return view('registration_done', [
        'waUrl' => $waUrl,
        'name'  => session('gh_reg_name'),
    ]);
})->name('registration.done');

Route::post('/appointments', function (Request $request) {
    Appointment::query()->create($request->validate([
        'student_name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:255'],
        'phone' => ['nullable', 'string', 'max:255'],
        'goal' => ['required', 'string', 'max:255'],
        'preferred_slot' => ['required', 'string', 'max:255'],
        'notes' => ['nullable', 'string', 'max:2000'],
    ]));

    return back()->with('status', __('consultation_success'));
})->middleware('throttle:5,1')->name('appointments.store');

Route::get('/login', function () {
    // PAKSA sync: halaman login harus melihat murid yang baru saja di-ACC di
    // panel, jadi jalur ini tidak boleh memakai hasil cache.
    grovehill_sync_backend(true);

    return view('auth.login');
})->name('login');

Route::post('/login', function (Request $request) {
    grovehill_sync_backend(true);

    // Only the existing demo student may sign in without a CAPTCHA challenge.
    $demoEmail = strtolower(trim((string) $request->input('email', '')));
    $isDemoLogin = $demoEmail === 'admin.demo@example.com'
        && \App\Models\User::query()->whereKey(98)
            ->where('email', 'admin.demo@example.com')->where('role', 'student')->exists();
    if ($isDemoLogin) {
        $request->merge(['email' => $demoEmail]);
    } else {
        Recaptcha::validate($request, 'login');
    }

    // Rate limit: max 6 attempts per minute per IP+email
    $throttleKey = 'login:'.\Illuminate\Support\Str::lower($request->input('email', '')).'|'.$request->ip();
    if (\Illuminate\Support\Facades\RateLimiter::tooManyAttempts($throttleKey, 6)) {
        $seconds = \Illuminate\Support\Facades\RateLimiter::availableIn($throttleKey);
        return back()->withErrors(['email' => "Terlalu banyak percobaan. Coba lagi dalam {$seconds} detik."])->onlyInput('email', 'portal_mode');
    }

    $request->validate(['portal_mode' => ['nullable', 'in:student,parent']]);

    $credentials = $request->validate([
        'email' => ['required', 'email'],
        'password' => ['required', 'string'],
    ]);

    if (! Auth::attempt($credentials, $request->boolean('remember') && $request->input('portal_mode') !== 'parent')) {
        \Illuminate\Support\Facades\RateLimiter::hit($throttleKey, 60); // decay 60 detik

        if ($request->expectsJson()) {
            return response()->json([
                'message' => 'These credentials do not match Grovehill records.',
                'errors' => [
                    'email' => ['These credentials do not match Grovehill records.'],
                ],
            ], 422);
        }

        return back()->withErrors(['email' => 'These credentials do not match Grovehill records.'])->onlyInput('email', 'portal_mode');
    }

    \Illuminate\Support\Facades\RateLimiter::clear($throttleKey); // reset on success

    $request->session()->regenerate();

    $mode = $request->input('portal_mode') === 'parent' && ! grovehill_is_staff() ? 'parent' : 'student';
    $request->session()->put('portal_mode', $mode);
    if ($mode === 'parent') {
        \Illuminate\Support\Facades\Cookie::queue(\Illuminate\Support\Facades\Cookie::forget(Auth::guard()->getRecallerName()));
        $request->session()->forget('url.intended');
        $redirect = redirect()->route('parent.dashboard');
    } else {
        $redirect = redirect()->intended(grovehill_is_staff() ? route('admin') : route('portal'));
    }

    if ($request->expectsJson()) {
        return response()->json([
            'redirect' => $redirect->getTargetUrl(),
        ]);
    }

    return $redirect;
})->name('login.store');

// Registrasi publik DINONAKTIFKAN — akun siswa hanya dibuat lewat sinkronisasi
// backend Django (BackendProgressSync), bukan self-registration. Menutup vektor
// pembuatan akun spam dari internet. Untuk mengaktifkan kembali, kembalikan route
// GET/POST /register yang lama dari git history.

Route::post('/logout', function (Request $request) {
    Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();

    return redirect()->route('login');
})->name('logout');

Route::get('/orang-tua', \App\Http\Controllers\ParentDashboardController::class)
    ->middleware(\App\Http\Middleware\RequireParentArea::class)->name('parent.dashboard');


// Family administration is accessible only after choosing the parent login mode.
Route::prefix('orang-tua')->name('parent.')->middleware(\App\Http\Middleware\RequireParentArea::class)->group(function () {
    Route::get('/skill', [\App\Http\Controllers\BloomSkillsController::class, 'student'])->name('bloom');
    Route::get('/skill/{key}', [\App\Http\Controllers\BloomSkillsController::class, 'studentDetail'])->name('bloom.detail');
    Route::get('/rekap/cetak', \App\Http\Controllers\ParentWrappedPrintController::class)->name('wrapped.print');
    Route::get('/rencana', [\App\Http\Controllers\ParentAdministrationController::class, 'plans'])->name('plan');
    Route::get('/rencana/{plan}', [\App\Http\Controllers\ParentAdministrationController::class, 'plan'])->name('plan.view');
    Route::get('/rencana/{plan}/pdf', [\App\Http\Controllers\ParentAdministrationController::class, 'planPdf'])->name('plan.pdf');
    Route::get('/pembayaran', [\App\Http\Controllers\ParentAdministrationController::class, 'billing'])->name('billing');
    Route::get('/pembayaran/{invoice}', [\App\Http\Controllers\ParentAdministrationController::class, 'invoice'])->name('billing.show');
    Route::get('/pembayaran/{invoice}/invoice.pdf', [\App\Http\Controllers\ParentAdministrationController::class, 'invoicePdf'])->name('billing.invoice.pdf');
    Route::get('/pembayaran/{invoice}/receipt.pdf', [\App\Http\Controllers\ParentAdministrationController::class, 'receiptPdf'])->name('billing.receipt.pdf');
    Route::get('/laporan', [\App\Http\Controllers\ParentAdministrationController::class, 'reports'])->name('reports');
    Route::get('/laporan/{report}', [\App\Http\Controllers\ParentAdministrationController::class, 'report'])->name('reports.view');
    Route::get('/laporan/{report}/pdf', \App\Http\Controllers\StudentReportPdfController::class)->name('reports.pdf');
});

Route::post('/portal/mode', function (Request $request) {
    if (! Auth::check()) {
        return redirect()->route('login');
    }
    $data = $request->validate(['portal_mode' => ['required', 'in:student,parent']]);
    if (grovehill_is_staff()) {
        return redirect()->route('admin');
    }
    if ($data['portal_mode'] === 'parent') {
        return redirect()->route('login', ['mode' => 'parent']);
    }
    return redirect()->route('portal');
})->name('portal.mode');

Route::get('/portal/keepalive', function () {
    if (! Auth::check()) {
        return response('', 401);
    }

    return response()->noContent();
})->name('portal.keepalive');

Route::get('/portal', function () {
    $student = Auth::user();

    if (! $student) {
        return redirect()->route('login')->with('status', 'Please log in to open the student portal.');
    }

    if (session('portal_mode') === 'parent' && ! grovehill_is_staff()) {
        return redirect()->route('parent.dashboard');
    }

    // Sinkronisasi dijalankan setelah tamu disaring: permintaan anonim tidak
    // boleh memicu kerja tulis ke basis data.
    grovehill_sync_backend();

    $a1PracticeCount = LearningActivity::query()
        ->where('is_published', true)
        ->where('level', 'a1')
        ->count();

    $materials = ResourceItem::query()
        ->where('assigned_user_id', $student->id)
        ->latest()
        ->get();
    $quizzes = Quiz::query()
        ->with(['course', 'attempts' => fn ($query) => $query->where('user_id', $student->id)])
        ->where(fn ($query) => $query->whereNull('assigned_user_id')->orWhere('assigned_user_id', $student->id))
        ->orderBy('due_on')
        ->get();
    $monthSessions = LessonSession::query()
        ->with(['course', 'lesson'])
        ->where('user_id', $student->id)
        ->whereBetween('scheduled_at', [now()->startOfMonth(), now()->endOfMonth()])
        ->orderBy('scheduled_at')
        ->get();
    $weekSessions = LessonSession::query()
        ->where('user_id', $student->id)
        ->whereBetween('scheduled_at', [now()->startOfWeek(), now()->endOfWeek()])
        ->get();
    $allSessions = LessonSession::query()
        ->with(['course', 'lesson'])
        ->where('user_id', $student->id)
        ->orderBy('scheduled_at')
        ->get();

    // Meet state logic
    $readySession = LessonSession::query()
        ->where('user_id', $student->id)
        ->where('status', 'ready')
        ->where('scheduled_at', '>=', now()->subHours(3))
        ->orderBy('scheduled_at')
        ->first();

    $nextSession = LessonSession::query()
        ->where('user_id', $student->id)
        ->where('status', 'scheduled')
        ->where('scheduled_at', '>=', now()->subHour())
        ->orderBy('scheduled_at')
        ->first();
    $minsUntil = $nextSession ? (int) now()->diffInMinutes($nextSession->scheduled_at, false) : null;
    $meetState = match (true) {
        $readySession !== null || $student->meet_unlocked          => 'ready',
        $nextSession !== null                                      => 'scheduled',
        default                                                    => 'locked',
    };

    // Carousel slides — read manifest written by Django SSH deploy
    $slidesPath    = storage_path('app/public/carousel/slides.json');
    $carouselSlides = [];
    if (file_exists($slidesPath)) {
        $manifest = json_decode(file_get_contents($slidesPath), true);
        $carouselSlides = $manifest['slides'] ?? [];
    }

    // Linked carousel entries are stored in the database; older posters keep their manifest.
    $linkedSlides = DB::table('report_card_app_carouselslide')
        ->where('is_active', 1)->where('link_url', '<>', '')
        ->orderBy('order')->orderBy('id')->get()
        ->map(fn ($slide) => ['id' => $slide->id, 'filename' => basename($slide->image), 'order' => $slide->order, 'label' => $slide->label, 'link_url' => $slide->link_url])->all();
    $linkedFiles = array_column($linkedSlides, 'filename');
    $carouselSlides = array_merge($linkedSlides, array_values(array_filter($carouselSlides, fn ($slide) => !in_array($slide['filename'] ?? '', $linkedFiles, true))));

    return view('portal', [
        'student'            => $student,
        'learningPlan'       => LearningPlan::query()->where('user_id', $student->id)->where('status', 'active')->latest()->first(),
        'a1PracticeCount'    => $a1PracticeCount,
        'materials'          => $materials,
        'quizzes'            => $quizzes,
        'monthSessions'      => $monthSessions,
        'weekSessions'       => $weekSessions,
        'allSessions'        => $allSessions,
        'readySession'       => $readySession,
        'nextSession'        => $nextSession,
        'meetState'          => $meetState,
        'minsUntil'          => $minsUntil,
        'carouselSlides'     => $carouselSlides,
    ]);
})->name('portal');

Route::get('/portal/meet/status', function () {
    $student = Auth::user();

    if (! $student) {
        return response()->json(['message' => 'Unauthenticated.'], 401);
    }

    $student->refresh();
    $now = now();

    $readySession = LessonSession::query()
        ->where('user_id', $student->id)
        ->where('status', 'ready')
        ->where('scheduled_at', '>=', now()->subHours(3))
        ->orderBy('scheduled_at')
        ->first();

    $nextSession = LessonSession::query()
        ->where('user_id', $student->id)
        ->where('status', 'scheduled')
        ->where('scheduled_at', '>=', now()->subHour())
        ->orderBy('scheduled_at')
        ->first();

    $meetReady = $readySession !== null || (bool) $student->meet_unlocked;
    $meetUrl = $student->meet_link ?: route('portal');
    $portalMeet = match (true) {
        $meetReady => [
            'status' => 'ready',
            'title' => 'Les kamu sudah siap dimulai',
            'body' => $readySession
                ? $readySession->focus.' · '.$readySession->scheduled_at->locale('id')->translatedFormat('l, d M Y · H:i')
                : 'Teacher sudah membuka Google Meet untuk sesi ini.',
            'url' => $meetUrl,
            'meet_link' => $student->meet_link,
            'session_id' => $readySession?->id,
        ],
        $nextSession !== null => [
            'status' => 'scheduled',
            'title' => $nextSession->focus,
            'body' => $nextSession->scheduled_at->locale('id')->translatedFormat('l, d M Y · H:i'),
            'minutes_until' => (int) $now->diffInMinutes($nextSession->scheduled_at, false),
            'url' => route('portal.sessions'),
            'session_id' => $nextSession->id,
        ],
        default => [
            'status' => 'locked',
            'title' => 'Belum ada jadwal les hari ini :)',
            'body' => 'Portal akan otomatis berubah kalau instruktur membuka Meet.',
            'url' => route('portal'),
        ],
    };

    return response()->json([
        'server_time' => $now->toIso8601String(),
        'portal_meet' => $portalMeet,
    ]);
})->name('portal.meet.status');



Route::get('/portal/sessions', function (Request $request) {
    grovehill_sync_backend();

    $student = Auth::user();

    if (! $student) {
        return redirect()->route('login')->with('status', 'Please log in to open session progress.');
    }

    $monthParam = (string) $request->query('month', '');
    $hasParam = (bool) preg_match('/^\d{4}-\d{2}$/', $monthParam);
    $selectedMonth = $hasParam
        ? \Illuminate\Support\Carbon::createFromFormat('Y-m-d', $monthParam.'-01')->startOfMonth()
        : now()->startOfMonth();

    $all = LessonSession::query()
        ->withCount('libraryItems')
        ->where('user_id', $student->id)
        ->orderBy('scheduled_at')
        ->get();

    // Bulan yang ADA materinya (unik Y-m, kronologis)
    $monthsCol = $all->filter(fn ($s) => $s->scheduled_at)
        ->map(fn ($s) => $s->scheduled_at->copy()->startOfMonth())
        ->unique(fn ($m) => $m->format('Y-m'))
        ->sort(fn ($a, $b) => strcmp($a->format('Y-m'), $b->format('Y-m')))
        ->values();

    // Default (tanpa param) & bulan sekarang kosong → tampilkan bulan berisi terbaru
    if (! $hasParam && $monthsCol->isNotEmpty() && ! $monthsCol->contains(fn ($m) => $m->isSameMonth($selectedMonth))) {
        $selectedMonth = $monthsCol->last()->copy();
    }

    $sessions = $all
        ->filter(fn ($s) => $s->scheduled_at && $s->scheduled_at->isSameMonth($selectedMonth))
        ->values();

    // Prev/next di antara bulan-berisi (lompati bulan kosong)
    $idx = $monthsCol->search(fn ($m) => $m->isSameMonth($selectedMonth));
    if ($idx === false) {
        $previousMonth = $monthsCol->last(fn ($m) => $m->lessThan($selectedMonth));
        $nextMonth = $monthsCol->first(fn ($m) => $m->greaterThan($selectedMonth));
    } else {
        $previousMonth = $idx > 0 ? $monthsCol[$idx - 1] : null;
        $nextMonth = $idx < ($monthsCol->count() - 1) ? $monthsCol[$idx + 1] : null;
    }

    $availableMonths = $monthsCol->map(fn ($m) => [
        'value' => $m->format('Y-m'),
        'label' => $m->locale('id')->translatedFormat('F Y'),
        'current' => $m->isSameMonth($selectedMonth),
    ])->values()->all();

    return view('portal.sessions', [
        'student' => $student,
        'sessions' => $sessions,
        'selectedMonth' => $selectedMonth,
        'previousMonth' => $previousMonth,
        'nextMonth' => $nextMonth,
        'availableMonths' => $availableMonths,
    ]);
})->name('portal.sessions');

Route::get('/portal/sessions/cetak', \App\Http\Controllers\SessionMaterialsPrintController::class)->name('portal.sessions.print');

Route::get('/portal/sessions/{sessionNumber}', function (int $sessionNumber) {
    grovehill_sync_backend();

    $student = Auth::user();

    if (! $student) {
        return redirect()->route('login')->with('status', 'Please log in to open session details.');
    }

    $session = LessonSession::query()
        ->with(['course', 'lesson'])
        ->where('user_id', $student->id)
        ->where('session_number', $sessionNumber)
        ->firstOrFail();

    $monthSessions = LessonSession::query()
        ->where('user_id', $student->id)
        ->whereBetween('scheduled_at', [
            $session->scheduled_at->copy()->startOfMonth(),
            $session->scheduled_at->copy()->endOfMonth(),
        ])
        ->orderBy('scheduled_at')
        ->get()
        ->values();

    $meetingIndex = $monthSessions->search(fn ($item) => $item->id === $session->id);
    $content = \App\Models\BackendSession::find($session->id);
    $linkedMaterials = $content?->linkedMaterials()->get() ?? collect();

    return view('portal.session-show', [
        'student' => $student,
        'session' => $session,
        'content' => $content,
        'blocks' => $content?->blocks() ?? [],
        'linkedMaterials' => $linkedMaterials,
        'meetingNo' => $meetingIndex === false ? 1 : $meetingIndex + 1,
        'monthTotal' => $monthSessions->count(),
        'prevSession' => $meetingIndex === false ? null : $monthSessions->get($meetingIndex - 1),
        'nextSession' => $meetingIndex === false ? null : $monthSessions->get($meetingIndex + 1),
    ]);
})->whereNumber('sessionNumber')->name('portal.sessions.show');

/*
 * Perpustakaan (Library) — konten GLOBAL untuk semua murid aktif.
 * Hanya item status='published' yang tampil. Tabel report_card_app_libraryitem.
 */
Route::get('/portal/perpustakaan', function (Request $request) {
    grovehill_sync_backend();

    $student = Auth::user();

    if (! $student) {
        return redirect()->route('login')->with('status', 'Please log in to open the library.');
    }

    $request->validate(['q' => 'nullable|string|max:120']);
    $search = trim((string) $request->query('q', ''));
    if ($search !== '') {
        $results = app(\App\Support\LibrarySearch::class)->find($search);
        return view('portal.library-search', compact('student', 'search', 'results'));
    }

    // Tingkat 1: pilih jenis konten, lalu pilih raknya. Susunannya dihitung
    // helper bersama supaya urutan dan slug-nya sama persis dengan tingkat
    // di bawahnya.
    return view('portal.library', [
        'student' => $student,
        'pohon'   => grovehill_library_tree(),
    ]);
})->name('portal.library');

/*
 * Tingkat 2 — satu rak. Kalau raknya punya dua topik atau lebih, yang tampil
 * daftar topiknya; kalau tidak, langsung daftar isinya supaya murid tidak
 * melewati layar yang isinya cuma satu kartu.
 */
Route::get('/portal/perpustakaan/{jenis}/{rak}', function (string $jenis, string $rak) {
    grovehill_sync_backend();

    $student = Auth::user();

    if (! $student) {
        return redirect()->route('login')->with('status', 'Please log in to open the library.');
    }

    $pohon = grovehill_library_tree();
    $data  = grovehill_library_find_rack($pohon, $jenis, $rak);

    abort_if($data === null, 404);

    return view('portal.library-rack', [
        'student' => $student,
        'jenis'   => $pohon[$jenis],
        'rak'     => $data,
    ]);
})->where(['jenis' => '[a-z]+', 'rak' => '[a-z0-9-]+'])->name('portal.library.rack');

/*
 * Tingkat 3 — satu topik di dalam satu rak: daftar isinya.
 */
Route::get('/portal/perpustakaan/{jenis}/{rak}/{topik}', function (string $jenis, string $rak, string $topik) {
    grovehill_sync_backend();

    $student = Auth::user();

    if (! $student) {
        return redirect()->route('login')->with('status', 'Please log in to open the library.');
    }

    $pohon = grovehill_library_tree();
    $data  = grovehill_library_find_rack($pohon, $jenis, $rak);

    abort_if($data === null, 404);

    $pilih = $data['topik']->firstWhere('slug', $topik);

    abort_if($pilih === null, 404);

    return view('portal.library-topic', [
        'student' => $student,
        'jenis'   => $pohon[$jenis],
        'rak'     => $data,
        'topik'   => $pilih,
    ]);
})->where(['jenis' => '[a-z]+', 'rak' => '[a-z0-9-]+', 'topik' => '[a-z0-9-]+'])->name('portal.library.topic');

Route::get('/portal/perpustakaan/{item}/sorotan', [\App\Http\Controllers\LibraryHighlightController::class,'index'])->whereNumber('item')->middleware('auth')->name('portal.library.highlights.index');
Route::put('/portal/perpustakaan/{item}/sorotan', [\App\Http\Controllers\LibraryHighlightController::class,'save'])->whereNumber('item')->middleware(['auth','throttle:90,1'])->name('portal.library.highlights.save');

Route::get('/portal/perpustakaan/{item}/panduan/cetak', [\App\Http\Controllers\LibraryGuideController::class,'print'])->whereNumber('item')->middleware('auth')->name('portal.library.guide.print');
Route::get('/portal/perpustakaan/{item}/panduan', [\App\Http\Controllers\LibraryGuideController::class,'show'])->whereNumber('item')->middleware('auth')->name('portal.library.guide');
Route::put('/portal/perpustakaan/{item}/panduan/jawaban', [\App\Http\Controllers\LibraryGuideController::class,'save'])->whereNumber('item')->middleware(['auth','throttle:120,1'])->name('portal.library.guide.save');

Route::get('/portal/perpustakaan/{item}/cetak', function (\App\Models\LibraryItem $item) {
    grovehill_sync_backend();

    if (! Auth::user()) {
        return redirect()->route('login')->with('status', 'Please log in to print library materials.');
    }

    if ($item->status !== 'published') {
        abort(404);
    }

    // Alamat web artikel + QR-nya untuk kaki cetakan. QR dibuat DI SERVER dan
    // disisipkan sebagai SVG sebaris: tanpa layanan luar (CSP situs hanya
    // mengizinkan 'self'), tetap benar walau murid sedang tanpa sinyal, dan
    // tajam di kertas berapa pun DPI printernya. EC level M dipilih supaya
    // tetap terpindai walau cetakan terlipat atau sedikit kotor.
    // Dibangun dari APP_URL, BUKAN dari host permintaan. Cetakan dipegang murid
    // di luar aplikasi; kalau halaman ini pernah dibuka lewat host lain, QR-nya
    // tidak boleh ikut menunjuk ke host itu.
    $basisUrl = rtrim((string) config('app.url'), '/');
    $alamatArtikel = ($basisUrl !== '' ? $basisUrl : rtrim(url('/'), '/')).'/portal/perpustakaan/'.$item->id;
    $qr = null;
    try {
        $qr = (new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(
            new \BaconQrCode\Renderer\RendererStyle\RendererStyle(240, 4),
            new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
        // ISO-8859-1 (bawaan bacon), BUKAN 'utf-8': URL ini murni ASCII, dan
        // meminta utf-8 membuat bacon menyisipkan header ECI yang tidak perlu —
        // QR jadi lebih padat dan berisiko di pemindai lawas. Terverifikasi:
        // dengan bawaan, matriksnya identik modul-per-modul dengan enkoder acuan.
        )))->writeString($alamatArtikel, \BaconQrCode\Encoder\Encoder::DEFAULT_BYTE_MODE_ECODING, \BaconQrCode\Common\ErrorCorrectionLevel::M());
        $qr = preg_replace('/^<\?xml[^>]*\?>\s*/', '', $qr);
    } catch (\Throwable $e) {
        // Cetakan harus tetap keluar walau pembuatan QR gagal.
        $qr = null;
    }

    return view('portal.library-print', [
        'item' => $item,
        'blocks' => $item->blocks(),
        'cetak' => config('grovehill_info.cetak'),
        'alamat' => $alamatArtikel,
        'qr' => $qr,
    ]);
})->whereNumber('item')->name('portal.library.print');

Route::get('/portal/perpustakaan/{item}', function (\Illuminate\Http\Request $request, \App\Models\LibraryItem $item) {
    grovehill_sync_backend();

    $student = Auth::user();

    if (! $student) {
        return redirect()->route('login')->with('status', 'Please log in to open the library.');
    }

    if ($item->status !== 'published') {
        abort(404);
    }

    // ?dari=<id> — artikel asal tempat murid mengeklik tautan sisipan di tengah paragraf.
    // Judulnya diambil dari server (bukan dititipkan lewat URL) supaya tidak bisa dipalsukan
    // dan supaya tombol kembali melayang tahu ia mau membawa murid ke mana.
    $dari = null;
    $dariId = (int) $request->query('dari', 0);
    if ($dariId > 0 && $dariId !== (int) $item->id) {
        $asal = \App\Models\LibraryItem::query()
            ->where('id', $dariId)->where('status', 'published')->first();
        if ($asal) {
            $dari = ['id' => (int) $asal->id, 'judul' => (string) $asal->title];
        }
    }

    // ?dari_sesi=<nomor> — murid membuka artikel ini dari halaman materi sebuah
    // pertemuan. Nomornya DIVERIFIKASI ke pertemuan milik murid ini sendiri, jadi
    // tombol kembali tak bisa dipakai mengintip pertemuan murid lain.
    $dariSesi = null;
    $nomorSesi = (int) $request->query('dari_sesi', 0);
    if ($nomorSesi > 0) {
        $sesiAsal = LessonSession::query()
            ->where('user_id', $student->id)
            ->where('session_number', $nomorSesi)
            ->first();
        if ($sesiAsal) {
            $dariSesi = [
                'no'  => $nomorSesi,
                'url' => route('portal.sessions.show', $nomorSesi),
            ];
        }
    }

    return view('portal.library-show', [
        'student' => $student,
        'item' => $item,
        'blocks' => $item->blocks(),
        // jalur rak dan topik asal artikel ini, untuk tombol kembali
        'jalur' => grovehill_library_trail($item),
        'dari' => $dari,
        'dariSesi' => $dariSesi,
    ]);
})->whereNumber('item')->name('portal.library.show');

/*
 * Upload gambar paket — dipanggil SERVER-KE-SERVER dari panel Django (bukan browser
 * murid), diproteksi token rahasia (services.paket.upload_token). Simpan ke disk
 * 'public' folder paket → tersaji di /storage/paket/... (murni file Hostinger).
 */
Route::post('/portal/paket/upload-image', function (\Illuminate\Http\Request $request) {
    $token = (string) config('services.paket.upload_token');
    $given = (string) $request->header('X-Upload-Token');
    if ($token === '' || ! hash_equals($token, $given)) {
        abort(403, 'invalid upload token');
    }
    $request->validate([
        'gambar' => ['required', 'image', 'mimes:jpg,jpeg,png,webp,gif', 'max:4096'],
    ]);
    // Folder tujuan di-whitelist (cegah path traversal). Default 'paket' (kompatibel lama).
    $folder = (string) $request->input('folder', 'paket');
    if (! in_array($folder, ['paket', 'materi', 'poster', 'galeri'], true)) {
        $folder = 'paket';
    }
    $path = $request->file('gambar')->store($folder, 'public');  // storage/app/public/<folder>/...
    return response()->json([
        'ok'   => true,
        'path' => $path,
        'url'  => asset('storage/'.$path),
    ]);
})->name('portal.paket.uploadImage');

Route::get('/portal/kemampuan-bloom', [\App\Http\Controllers\BloomSkillsController::class, 'student'])->name('portal.bloom');
Route::get('/portal/kemampuan-bloom/{key}', [\App\Http\Controllers\BloomSkillsController::class, 'studentDetail'])->name('portal.bloom.detail');

Route::get('/portal/plan', function () {
    grovehill_sync_backend();

    $student = Auth::user();

    if (! $student) {
        return redirect()->route('login')->with('status', 'Please log in to open the student portal.');
    }

    $plans = LearningPlan::query()
        ->with('course')
        ->where('user_id', $student->id)
        ->where('status', 'active')
        ->latest()
        ->get()
        ->unique(fn ($plan) => implode('|', [
            $plan->user_id,
            $plan->primary_goal,
            $plan->review_on?->toDateString() ?? '',
        ]))
        ->values();

    return view('portal.plan', [
        'student' => $student,
        'plans' => $plans,
    ]);
})->name('portal.plan');

Route::get('/portal/plans/{plan}/pdf', function (LearningPlan $plan) {
    $student = Auth::user();

    abort_unless($student && $plan->user_id === $student->id, 403);

    $lines = [
        'Student: '.$student->name,
        'Course: '.($plan->course?->title ?? 'Personal coaching'),
        'Level: '.$plan->current_level.' to '.$plan->target_level,
        'Goal: '.grovehill_student_text($plan->primary_goal),
        '',
        'Focus skills:',
        ...collect($plan->focus_skills)->map(fn ($skill) => '- '.$skill)->all(),
        '',
        'Weekly routine:',
        ...collect($plan->weekly_routine)->map(fn ($routine, $day) => $day.': '.grovehill_student_text($routine))->all(),
        '',
        'Teacher note: '.grovehill_student_text($plan->teacher_note),
        'Review date: '.($plan->review_on?->format('d M Y') ?? '-'),
    ];

    return grovehill_pdf_download('learning-plan-'.$student->id.'-'.$plan->id.'.pdf', 'Grovehill Learning Plan', $lines);
})->name('portal.plan.pdf');

Route::get('/portal/billing', function () {
    $student = Auth::user();

    if (! $student) {
        return redirect()->route('login')->with('status', 'Please log in to open billing.');
    }

    return view('portal.billing', [
        'student' => $student,
        'invoices' => StudentInvoice::query()
            ->where('user_id', $student->id)
            ->latest('issued_on')
            ->paginate(6),
    ]);
})->name('portal.billing');

Route::get('/portal/billing/{invoice}', function (StudentInvoice $invoice) {
    $student = Auth::user();

    abort_unless($student && $invoice->user_id === $student->id, 403);

    $backendPayment = grovehill_backend_payment($invoice);
    abort_unless($backendPayment, 404);

    return view('portal.billing-show', [
        'student' => $student,
        'invoice' => $invoice,
        'backendPayment' => $backendPayment,
        'backendReceiptUrl' => grovehill_backend_receipt_url($backendPayment),
    ]);
})->name('portal.billing.show');

Route::get('/portal/billing/{invoice}/invoice.pdf', function (StudentInvoice $invoice) {
    $student = Auth::user();

    abort_unless($student && $invoice->user_id === $student->id, 403);

    return grovehill_billing_pdf_download($invoice, $student, 'invoice');
})->name('portal.billing.invoice.pdf');

Route::get('/portal/billing/{invoice}/receipt.pdf', function (StudentInvoice $invoice) {
    $student = Auth::user();

    abort_unless($student && $invoice->user_id === $student->id && $invoice->paid_amount > 0, 403);

    return grovehill_billing_pdf_download($invoice, $student, 'receipt');
})->name('portal.billing.receipt.pdf');

Route::get('/portal/plans/{plan}/view', function (LearningPlan $plan) {
    $student = Auth::user();
    abort_unless($student && $plan->user_id === $student->id, 403);
    return view('portal.plan-view', ['student' => $student, 'plan' => $plan]);
})->name('portal.plan.view');

Route::get('/portal/reports/{report}/view', function (StudentReport $report) {
    $student = Auth::user();
    abort_unless($student && $report->user_id === $student->id, 403);
    return view('portal.report-view', ['student' => $student, 'report' => $report]);
})->name('portal.reports.view');

Route::get('/report/{report}/preview', function (StudentReport $report) {
    $student = Auth::user();
    abort_unless($student && $report->user_id === $student->id, 403);
    return view('portal.report-view', ['student' => $student, 'report' => $report]);
})->name('portal.reports.preview');

Route::get('/portal/reports', function () {
    grovehill_sync_backend();

    $student = Auth::user();

    if (! $student) {
        return redirect()->route('login')->with('status', 'Please log in to open reports.');
    }

    return view('portal.reports', [
        'student' => $student,
        'reports' => StudentReport::query()
            ->with('course')
            ->where('user_id', $student->id)
            ->latest('published_on')
            ->get(),
        'plans' => LearningPlan::query()
            ->with('course')
            ->where('user_id', $student->id)
            ->latest()
            ->get(),
    ]);
})->name('portal.reports');

Route::get('/portal/reports/{report}/pdf', \App\Http\Controllers\StudentReportPdfController::class)->name('portal.reports.pdf');


Route::get('/portal/materials', function (Request $request) {
    grovehill_sync_backend();

    $student = Auth::user();

    if (! $student) {
        return redirect()->route('login')->with('status', 'Please log in to open materials.');
    }

    $selectedMonth = $request->filled('month')
        ? \Carbon\Carbon::createFromFormat('Y-m', $request->month)->startOfMonth()
        : now()->startOfMonth();

    $materials = ResourceItem::query()
        ->where('assigned_user_id', $student->id)
        ->whereYear('published_on', $selectedMonth->year)
        ->whereMonth('published_on', $selectedMonth->month)
        ->orderByDesc('is_required')
        ->latest()
        ->get();

    return view('portal.materials', [
        'student'       => $student,
        'materials'     => $materials,
        'selectedMonth' => $selectedMonth,
        'previousMonth' => $selectedMonth->copy()->subMonth(),
        'nextMonth'     => $selectedMonth->copy()->addMonth(),
    ]);
})->name('portal.materials');

Route::get('/portal/materials/{material}', function (Request $request, ResourceItem $material) {
    grovehill_sync_backend();

    $student = Auth::user();

    if (! $student) {
        return redirect()->route('login')->with('status', 'Please log in to open materials.');
    }

    abort_unless($material->assigned_user_id === $student->id, 404);

    return view('portal.materials-show', [
        'student'  => $student,
        'material' => $material,
    ]);
})->name('portal.materials.show');

Route::get('/portal/assignments/{assignment}/exam', function (Assignment $assignment) {
    $student = Auth::user();
    if (! $student) return redirect()->route('login');
    abort_unless($assignment->assigned_user_id === $student->id, 403);
    abort_unless(in_array($assignment->type, ['quiz', 'essay', 'flashcard', 'editorial']), 404);
    // Sesi live yang sudah ditutup: halamannya ikut tertutup, walaupun murid
    // menyimpan tautannya atau menekan tombol kembali peramban.
    abort_unless($assignment->bolehDikerjakan(), 404);

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('user_id', $student->id)
        ->whereNull('locked_at')   // jawaban sesi live yang ditutup: hanya terbaca di panel guru
        ->first();

    return view($assignment->type === 'flashcard' ? 'portal.flashcard' : 'portal.exam', [
        'student'    => $student,
        'assignment' => $assignment,
        'submission' => $submission,
    ]);
})->name('portal.assignments.exam');

Route::get('/portal/assignments/{assignment}/paket', function (Assignment $assignment) {
    $student = Auth::user();
    if (! $student) return redirect()->route('login');
    abort_unless($assignment->assigned_user_id === $student->id, 403);
    abort_unless($assignment->type === 'paket', 404);
    // Sesi live yang sudah ditutup: halamannya ikut tertutup, walaupun murid
    // menyimpan tautannya atau menekan tombol kembali peramban.
    abort_unless($assignment->bolehDikerjakan(), 404);

    $pages = json_decode($assignment->brief, true);
    $pages = is_array($pages) ? $pages : [];

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('user_id', $student->id)
        ->whereNull('locked_at')   // jawaban sesi live yang ditutup: hanya terbaca di panel guru
        ->first();

    return view('portal.paket', [
        'student'    => $student,
        'assignment' => $assignment,
        'pages'      => $pages,
        'submission' => $submission,
    ]);
})->name('portal.assignments.paket');

// Checkpoint draft paket — simpan progres di SERVER (lintas-perangkat).
// Draft = baris submissions dgn submitted_at NULL; final submit mengisi submitted_at.
Route::post('/portal/assignments/{assignment}/draft', function (Request $request, Assignment $assignment) {
    $student = Auth::user();
    if (! $student) return response()->json(['ok' => false], 401);
    if ((int) $assignment->assigned_user_id !== (int) $student->id) return response()->json(['ok' => false], 403);
    // Dulu hanya paket. Sekarang semua jenis boleh menyimpan draf ke server,
    // sebab justru di sesi live-lah kehilangan ketikan paling merugikan.
    if (! $assignment->bolehDikerjakan()) {
        return response()->json(['ok' => false, 'reason' => 'closed'], 409);
    }

    $existing = Submission::query()
        ->where('assignment_id', $assignment->id)->where('user_id', $student->id)->first();
    if ($existing && $existing->locked_at) {
        return response()->json(['ok' => false, 'reason' => 'locked'], 409);
    }
    if ($existing && $existing->submitted_at) {
        return response()->json(['ok' => false, 'reason' => 'submitted']); // sudah dikumpulkan → jangan timpa
    }

    $answers = $request->input('answers', []);
    if (! is_array($answers)) $answers = [];
    $answers['_slide'] = (int) $request->input('slide', 0);

    Submission::query()->updateOrCreate(
        ['assignment_id' => $assignment->id, 'user_id' => $student->id],
        ['response' => json_encode($answers, JSON_UNESCAPED_UNICODE), 'submitted_at' => null],
    );
    return response()->json(['ok' => true]);
})->name('portal.assignments.draft');

// Reset progres (draft) sendiri — hapus jawaban yang BELUM dikumpulkan → mulai fresh.
// Yang sudah dikumpulkan (submitted_at terisi) TIDAK bisa direset.
Route::post('/portal/assignments/{assignment}/draft/reset', function (Request $request, Assignment $assignment) {
    $student = Auth::user();
    if (! $student) return response()->json(['ok' => false], 401);
    if ((int) $assignment->assigned_user_id !== (int) $student->id) return response()->json(['ok' => false], 403);
    $sub = Submission::query()
        ->where('assignment_id', $assignment->id)->where('user_id', $student->id)->first();
    if ($sub && $sub->locked_at) return response()->json(['ok' => false, 'reason' => 'locked']);
    if ($sub && $sub->submitted_at) return response()->json(['ok' => false, 'reason' => 'submitted']);
    if ($sub) $sub->delete();
    return response()->json(['ok' => true]);
})->name('portal.assignments.draftReset');

Route::get('/portal/assignments/{assignment}/audio', function (Assignment $assignment) {
    $student = Auth::user();
    if (! $student) return redirect()->route('login');
    abort_unless($assignment->assigned_user_id === $student->id, 403);
    abort_unless($assignment->type === 'audio', 404);

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('user_id', $student->id)
        ->first();

    return view('portal.audio-assignment', [
        'student' => $student,
        'assignment' => $assignment,
        'submission' => $submission,
    ]);
})->name('portal.assignments.audio');

Route::get('/portal/assignments/{assignment}/listening', function (Assignment $assignment) {
    $student = Auth::user();
    if (! $student) return redirect()->route('login');
    abort_unless($assignment->assigned_user_id === $student->id, 403);
    abort_unless($assignment->type === 'listening', 404);

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('user_id', $student->id)
        ->first();

    return view('portal.listening-assignment', [
        'student' => $student,
        'assignment' => $assignment,
        'submission' => $submission,
    ]);
})->name('portal.assignments.listening');

Route::get('/portal/assignments/{assignment}/prompt-audio', function (Assignment $assignment) {
    $student = Auth::user();
    if (! $student) return redirect()->route('login');
    abort_unless($assignment->assigned_user_id === $student->id, 403);
    abort_unless($assignment->type === 'listening', 404);

    $path = trim(str_replace('\\', '/', (string) $assignment->prompt_audio_path), '/');
    abort_if($path === '' || ! str_starts_with($path, 'assignment-audio/') || str_contains($path, '..'), 404);

    $fullPath = storage_path('app/'.$path);
    abort_unless(is_file($fullPath), 404);

    $mime = function_exists('mime_content_type') ? (mime_content_type($fullPath) ?: 'audio/mpeg') : 'audio/mpeg';
    return response()->file($fullPath, [
        'Content-Type' => $mime,
        'Cache-Control' => 'private, max-age=300',
    ]);
})->name('portal.assignments.prompt-audio');

// Serve student's own submitted audio — private, auth-gated
Route::get('/portal/submissions/{submission}/audio', function (Submission $submission) {
    $student = Auth::user();
    if (! $student) return redirect()->route('login');
    abort_unless((int) $submission->user_id === (int) $student->id, 403);

    $path = trim(str_replace('\\', '/', (string) $submission->file_path), '/');
    abort_if(
        $path === '' ||
        ! str_starts_with($path, 'submissions/audio/') ||
        str_contains($path, '..'),
        404
    );

    $fullPath = storage_path('app/'.$path);
    abort_unless(is_file($fullPath), 404);

    $mime = function_exists('mime_content_type') ? (mime_content_type($fullPath) ?: 'audio/webm') : 'audio/webm';
    return response()->file($fullPath, [
        'Content-Type'  => $mime,
        'Cache-Control' => 'private, no-store',
    ]);
})->name('portal.submissions.audio');

Route::get('/portal/assignments/{assignment}/answers', function (Request $request, Assignment $assignment) {
    $student = Auth::user();
    if (! $student) return redirect()->route('login');
    abort_unless($assignment->assigned_user_id === $student->id, 403);
    abort_unless(in_array($assignment->type, ['quiz', 'essay', 'flashcard', 'editorial']), 404);

    $submission = Submission::query()
        ->where('assignment_id', $assignment->id)
        ->where('user_id', $student->id)
        ->whereNull('locked_at')   // jawaban sesi live yang ditutup: hanya terbaca di panel guru
        ->first();

    if (! $submission) {
        return redirect()->route('portal.assignments')->with('status', 'Belum ada hasil untuk tugas ini.');
    }

    $rows = grovehill_assignment_answer_rows($assignment, $submission);
    $perPage = 5;
    $total = count($rows);
    $lastPage = max((int) ceil($total / $perPage), 1);
    $page = min(max((int) $request->query('page', 1), 1), $lastPage);
    $pageRows = array_slice($rows, ($page - 1) * $perPage, $perPage);

    $answered = collect($rows)->where('is_answered', true)->count();
    $isScoredAssignment = in_array($assignment->type, ['quiz', 'flashcard'], true);
    $correct = $isScoredAssignment ? collect($rows)->where('is_correct', true)->count() : null;
    $wrong = $isScoredAssignment
        ? collect($rows)->filter(fn ($row) => $row['is_answered'] && $row['is_correct'] === false)->count()
        : null;

    return view('portal.assignment-answers', [
        'student'    => $student,
        'assignment' => $assignment,
        'submission' => $submission,
        'rows'       => $pageRows,
        'page'       => $page,
        'lastPage'   => $lastPage,
        'perPage'    => $perPage,
        'total'      => $total,
        'answered'   => $answered,
        'unanswered' => max($total - $answered, 0),
        'correct'    => $correct,
        'wrong'      => $wrong,
    ]);
})->name('portal.assignments.answers');

Route::get('/portal/latihan', function () {
    $student = Auth::user();
    if (! $student) return redirect()->route('login');

    $activities = LearningActivity::query()
        ->where('is_published', true)
        ->orderBy('sort_order')
        ->get();

    $levels = collect(LearningActivityCatalog::LEVELS)->map(function ($meta, $slug) use ($activities) {
        return $meta + [
            'slug' => $slug,
            'total' => $activities->where('level', $slug)->count(),
        ];
    });

    return view('portal.assignments', compact('student', 'levels'));
})->name('portal.assignments');

Route::get('/portal/latihan/konten/{activity}', function (LearningActivity $activity) {
    $student = Auth::user();
    if (! $student) return redirect()->route('login');
    abort_unless($activity->is_published, 404);

    $previousActivity = LearningActivity::query()
        ->where('is_published', true)
        ->where('level', $activity->level)
        ->where('sort_order', '<', $activity->sort_order)
        ->orderByDesc('sort_order')
        ->first();
    $nextActivity = LearningActivity::query()
        ->where('is_published', true)
        ->where('level', $activity->level)
        ->where('sort_order', '>', $activity->sort_order)
        ->orderBy('sort_order')
        ->first();

    return view('portal.activity-show', [
        'student' => $student,
        'activity' => $activity,
        'levelMeta' => LearningActivityCatalog::level($activity->level),
        'previousActivity' => $previousActivity,
        'nextActivity' => $nextActivity,
    ]);
})->name('portal.activities.show');

Route::get('/portal/latihan/{level}', function (string $level) {
    $student = Auth::user();
    if (! $student) return redirect()->route('login');
    $levelMeta = LearningActivityCatalog::level($level);

    $activities = LearningActivity::query()
        ->where('is_published', true)
        ->where('level', $level)
        ->orderBy('sort_order')
        ->get();

    return view('portal.activity-list', compact('student', 'level', 'levelMeta', 'activities'));
})->where('level', 'pre-a1|a1|a2|b1|b2|c1')->name('portal.activities.index');

Route::get('/portal/assignments', fn () => redirect()->route('portal.assignments', [], 301));
Route::get('/portal/assignments/catalog/{category}', fn () => redirect()->route('portal.assignments', [], 301));
Route::get('/portal/assignments/catalog/{category}/{level}', function (string $category, string $level) {
    return isset(LearningActivityCatalog::LEVELS[$level])
        ? redirect()->route('portal.activities.index', $level, 301)
        : redirect()->route('portal.assignments', [], 301);
});
Route::get('/portal/activities/{activity}', fn (LearningActivity $activity) => redirect()->route('portal.activities.show', $activity, 301));

Route::post('/portal/profile/avatar', function (Request $request) {
    $student = Auth::user();
    if (! $student) return response()->json(['message' => 'Unauthenticated.'], 401);

    $request->validate(['avatar' => ['required', 'image', 'max:5120']]);

    if ($student->avatar) {
        \Illuminate\Support\Facades\Storage::disk('public')->delete($student->avatar);
    }

    $path = $request->file('avatar')->store('avatars', 'public');
    $student->update(['avatar' => $path]);

    return response()->json([
        'message' => 'Foto profil diperbarui!',
        'url'     => asset('storage/'.$path),
    ]);
})->name('portal.profile.avatar');

Route::delete('/portal/profile/avatar', function (Request $request) {
    $student = Auth::user();
    if (! $student) return response()->json(['message' => 'Unauthenticated.'], 401);

    if ($student->avatar) {
        \Illuminate\Support\Facades\Storage::disk('public')->delete($student->avatar);
        $student->update(['avatar' => null]);
    }

    return response()->json(['message' => 'Foto profil dihapus.']);
})->name('portal.profile.avatar.delete');

Route::get('/portal/profile', function () {
    grovehill_sync_backend();
    $student = Auth::user();
    if (! $student) return redirect()->route('login');

    $totalSessions  = LessonSession::query()->where('user_id', $student->id)->where('status','completed')->count();
    $monthSessions  = LessonSession::query()->where('user_id', $student->id)
        ->whereBetween('scheduled_at', [now()->startOfMonth(), now()->endOfMonth()])->count();
    return view('portal.profile', compact('student','totalSessions','monthSessions'));
})->name('portal.profile');

// Ganti password mandiri dari halaman profil.
// HANYA menulis users.password (cast 'hashed' → hash sekali; JANGAN Hash::make).
// Sejak 2026-08-30 tidak ada lagi salinan polos di Django: sync mempertahankan
// hash yang sudah ada, jadi tak ada yang menimpa balik.
Route::post('/portal/profile/password', function (Request $request) {
    $student = Auth::user();
    if (! $student) return redirect()->route('login');

    $validated = $request->validate([
        'current_password' => ['required', 'string'],
        'new_password'     => ['required', 'string', 'min:6', 'confirmed'],
    ], [
        'current_password.required' => 'Password lama wajib diisi.',
        'new_password.required'     => 'Password baru wajib diisi.',
        'new_password.min'          => 'Password baru minimal 6 karakter.',
        'new_password.confirmed'    => 'Konfirmasi password baru tidak cocok.',
    ]);

    if (! Hash::check($validated['current_password'], $student->password)) {
        return back()->withErrors(['current_password' => 'Password lama salah.']);
    }

    $new = $validated['new_password'];

    // 1) users.password — set plain, biar cast 'hashed' yang hashing (sekali).
    $student->password = $new;
    $student->save();

    return back()->with('status', 'Password berhasil diganti. Gunakan password baru saat login berikutnya.');
})->name('portal.profile.password');

Route::redirect('/portal/notifikasi', '/portal');

Route::get('/portal/panduan', function () {
    $student = Auth::user();

    if (! $student) {
        return redirect()->route('login')->with('status', 'Please log in to open the guide.');
    }

    return view('portal.guide', [
        'student' => $student,
        'guides' => grovehill_portal_guides(),
    ]);
})->name('portal.guide');

Route::get('/portal/panduan/{guide}', function (string $guide) {
    $student = Auth::user();

    if (! $student) {
        return redirect()->route('login')->with('status', 'Please log in to open the guide.');
    }

    $guides = grovehill_portal_guides();

    abort_unless(isset($guides[$guide]), 404);

    return view('portal.guide-show', [
        'student' => $student,
        'guide' => $guides[$guide],
        'guides' => $guides,
    ]);
})->name('portal.guide.show');

Route::get('/portal/quizzes', function () {
    grovehill_sync_backend();

    $student = Auth::user();

    if (! $student) {
        return redirect()->route('login')->with('status', 'Please log in to open quizzes.');
    }

    $courseIds = Enrollment::query()->where('user_id', $student->id)->pluck('course_id');

    return view('portal.quizzes', [
        'student' => $student,
        'quizzes' => Quiz::query()
            ->with(['course', 'lesson', 'attempts' => fn ($query) => $query->where('user_id', $student->id)])
            ->whereIn('course_id', $courseIds)
            ->where(fn ($query) => $query->whereNull('assigned_user_id')->orWhere('assigned_user_id', $student->id))
            ->orderBy('due_on')
            ->get(),
    ]);
})->name('portal.quizzes');

Route::get('/portal/quizzes/{quiz}', function (Quiz $quiz) {
    grovehill_sync_backend();

    $student = Auth::user();

    if (! $student) {
        return redirect()->route('login')->with('status', 'Please log in to open quizzes.');
    }

    $courseIds = Enrollment::query()->where('user_id', $student->id)->pluck('course_id');
    abort_unless($courseIds->contains($quiz->course_id), 403);
    abort_unless($quiz->assigned_user_id === null || $quiz->assigned_user_id === $student->id, 403);

    return view('portal.quiz-show', [
        'student' => $student,
        'quiz' => $quiz->load(['course', 'lesson']),
        'attempt' => QuizAttempt::query()->where('quiz_id', $quiz->id)->where('user_id', $student->id)->latest()->first(),
    ]);
})->name('portal.quizzes.show');

Route::post('/portal/quizzes/{quiz}/attempts', function (Request $request, Quiz $quiz) {
    $student = Auth::user();

    if (! $student) {
        return redirect()->route('login')->with('status', 'Please log in before submitting quizzes.');
    }

    $courseIds = Enrollment::query()->where('user_id', $student->id)->pluck('course_id');
    abort_unless($courseIds->contains($quiz->course_id), 403);
    abort_unless($quiz->assigned_user_id === null || $quiz->assigned_user_id === $student->id, 403);

    $answers = $request->validate(['answers' => ['required', 'array']])['answers'];
    $score = collect($quiz->questions)->filter(fn ($question, $index) => ($answers[$index] ?? null) === $question['answer'])->count();
    $points = (int) round(($score / max(count($quiz->questions), 1)) * $quiz->points);

    QuizAttempt::query()->create([
        'quiz_id' => $quiz->id,
        'user_id' => $student->id,
        'answers' => $answers,
        'score' => $points,
        'feedback' => $points === $quiz->points ? 'Perfect work. Keep using this in speaking practice.' : 'Good try. Review the material and attempt the quiz again.',
        'submitted_at' => now(),
    ]);

    return redirect()->route('portal.quizzes.show', $quiz)->with('status', 'Quiz submitted. Your score is saved.');
})->name('portal.quizzes.attempts.store');

Route::post('/submissions', function (Request $request) {
    $student = Auth::user();

    if (! $student) {
        return redirect()->route('login')->with('status', 'Please log in before submitting assignments.');
    }

    $data = $request->validate([
        'assignment_id' => ['required', 'integer'],
        'response'      => ['nullable', 'string', 'max:50000'],
        'answers'       => ['nullable', 'array'],   // for essay/quiz multi-question
        'answers.*'     => ['nullable', 'string', 'max:5000'],
        'audio_file'    => ['nullable', 'file', 'mimes:mp3,wav,ogg,m4a,aac,webm,weba,mp4', 'max:51200'],
    ]);

    $assignment = Assignment::query()
        ->where('id', $data['assignment_id'])
        ->where('assigned_user_id', $student->id)
        ->where('status', 'published')
        ->firstOrFail();

    $filePath = null;
    if ($assignment->type === 'audio') {
        if (! $request->hasFile('audio_file')) {
            return back()
                ->withErrors(['audio_file' => 'Rekaman audio wajib diisi sebelum dikirim.'])
                ->withInput();
        }

        $uploadedFile = $request->file('audio_file');

        // ── Server-side duration validation ───────────────────────────────────
        $limitSeconds = min(max((int) ($assignment->estimated_minutes ?: 1), 1), 7) * 60;
        try {
            $getID3 = new \getID3();
            $info   = $getID3->analyze($uploadedFile->getRealPath());
            $duration = (float) ($info['playtime_seconds'] ?? 0);
            if ($duration > ($limitSeconds + 5)) { // +5s grace
                return back()
                    ->withErrors(['audio_file' =>
                        'Durasi rekaman ('.round($duration).'s) melebihi batas '.
                        $assignment->estimated_minutes.' menit. Silakan rekam ulang.'])
                    ->withInput();
            }
        } catch (\Throwable $e) {
            // If analysis fails, allow the upload (client-side check already ran)
            \Illuminate\Support\Facades\Log::warning('getid3 audio analysis failed: '.$e->getMessage());
        }

        $filePath = $uploadedFile->store('submissions/audio/'.$student->id, 'local'); // explicitly private
    }

    if ($assignment->type === 'listening' && trim((string) ($data['response'] ?? '')) === '') {
        return back()
            ->withErrors(['response' => 'Jawaban listening wajib diisi sebelum dikirim.'])
            ->withInput();
    }

    // Sesi live yang sudah ditutup tidak menerima pengumpulan susulan.
    if (! $assignment->bolehDikerjakan()) {
        return redirect()->route('portal.assignments')
            ->with('status', 'Sesi tugas ini sudah ditutup guru, jadi jawabannya tidak bisa dikirim lagi.');
    }

    // Essay/quiz: simpan answers array sebagai JSON
    $responseText = $data['response'] ?? '';
    if (!empty($data['answers']) && in_array($assignment->type, ['quiz', 'essay', 'flashcard', 'paket'])) {
        $responseText = json_encode($data['answers'], JSON_UNESCAPED_UNICODE);
    }

    Submission::query()->updateOrCreate(
        [
            'assignment_id' => $assignment->id,
            'user_id'       => $student->id,
        ],
        [
            'response'     => $responseText,
            'file_path'    => $filePath,
            'submitted_at' => now(),
        ],
    );

    if ($assignment->type === 'audio') {
        return redirect()->route('portal.assignments.audio', $assignment)->with('status', 'Rekaman berhasil dikirim ke teacher!');
    }

    if ($assignment->type === 'listening') {
        return redirect()->route('portal.assignments.listening', $assignment)->with('status', 'Jawaban listening berhasil dikirim ke teacher!');
    }

    if ($assignment->type === 'paket') {
        return redirect()->route('portal.assignments.paket', $assignment)->with('status', 'Paket tugas berhasil dikirim ke teacher!');
    }

    return redirect()->route('portal.assignments')->with('status', 'Tugas berhasil dikirim ke teacher!');
})->name('submissions.store');

Route::post('/admin/assignments', function (Request $request) {
    abort_unless(grovehill_is_staff(), 403);

    $data = $request->validate([
        'course_id'          => ['required', 'exists:courses,id'],
        'assigned_user_id'   => ['required', 'exists:users,id'],
        'title'              => ['required', 'string', 'max:255'],
        'type'               => ['required', 'string', 'max:255'],
        'skill_focus'        => ['required', 'string', 'max:255'],
        'brief'              => ['required', 'string', 'max:2000'],
        'status'             => ['required', 'in:draft,published'],
        'publication_days'   => ['required', 'integer', 'min:1', 'max:365'],
    ]);

    // Policy: max 1 tugas publikasi aktif per siswa
    if ($data['status'] === 'published') {
        $hasActive = Assignment::query()
            ->where('assigned_user_id', $data['assigned_user_id'])
            ->where('status', 'published')
            ->whereRaw('DATE_ADD(published_at, INTERVAL publication_days DAY) >= NOW()')
            ->exists();

        if ($hasActive) {
            $studentName = User::find($data['assigned_user_id'])?->nickname ?? 'Siswa ini';
            return back()->withInput()->with('status_error',
                "❌ {$studentName} sudah punya tugas aktif. Tunggu periode habis atau publish sebagai Draft dulu."
            );
        }
    }

    $publishedAt = $data['status'] === 'published' ? now() : null;
    Assignment::query()->create([
        ...$data,
        'lesson_id'         => null,
        'due_on'            => $publishedAt?->copy()->addDays((int) $data['publication_days']),
        'unlock_on'         => null,
        'estimated_minutes' => 0,
        'points'            => 0,
        'published_at'      => $publishedAt,
    ]);

    return back()->with('status', $data['status'] === 'published' ? 'Tugas dipublish.' : 'Tugas disimpan sebagai Draft.');
})->name('admin.assignments.store');

Route::post('/admin/materials', function (Request $request) {
    abort_unless(grovehill_is_staff(), 403);

    $data = $request->validate([
        'assigned_user_id'  => ['required', 'exists:users,id'],
        'title'             => ['required', 'string', 'max:255'],
        'summary'           => ['required', 'string', 'max:2000'],
        'content_text'      => ['nullable', 'string'],
        'skill_focus'       => ['required', 'string', 'max:255'],
        'estimated_minutes' => ['required', 'integer', 'min:1', 'max:240'],
        'published_on'      => ['required', 'date'],
        'url'               => ['nullable', 'url', 'max:500'],
        'file'              => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'max:20480'],
    ]);

    $filePath = null;
    if ($request->hasFile('file')) {
        $filePath = $request->file('file')->store('materials/'.$data['assigned_user_id'], 'public');
    }

    ResourceItem::query()->create([
        'assigned_user_id'  => $data['assigned_user_id'],
        'instructor_name'   => Auth::user()->nickname ?? Auth::user()->name,
        'title'             => $data['title'],
        'type'              => 'individual',
        'level'             => '-',
        'summary'           => $data['summary'],
        'content_text'      => $data['content_text'] ?? null,
        'skill_focus'       => $data['skill_focus'],
        'estimated_minutes' => $data['estimated_minutes'],
        'published_on'      => $data['published_on'],
        'url'               => $data['url'] ?? null,
        'file_path'         => $filePath,
        'is_required'       => true,
    ]);

    return back()->with('status', 'Materi individual berhasil dipublish.');
})->name('admin.materials.store');

Route::post('/admin/quizzes', function (Request $request) {
    abort_unless(grovehill_is_staff(), 403);

    $data = $request->validate([
        'course_id' => ['required', 'exists:courses,id'],
        'lesson_id' => ['nullable', 'exists:lessons,id'],
        'assigned_user_id' => ['required', 'exists:users,id'],
        'title' => ['required', 'string', 'max:255'],
        'level' => ['required', 'string', 'max:255'],
        'skill_focus' => ['required', 'string', 'max:255'],
        'instructions' => ['required', 'string', 'max:2000'],
        'question_prompt' => ['required', 'string', 'max:500'],
        'choice_a' => ['required', 'string', 'max:255'],
        'choice_b' => ['required', 'string', 'max:255'],
        'choice_c' => ['required', 'string', 'max:255'],
        'answer' => ['required', 'string', 'max:255'],
        'time_limit_minutes' => ['required', 'integer', 'min:1', 'max:120'],
        'points' => ['required', 'integer', 'min:1', 'max:500'],
        'due_on' => ['nullable', 'date'],
    ]);

    Quiz::query()->create([
        ...collect($data)->except(['question_prompt', 'choice_a', 'choice_b', 'choice_c', 'answer'])->all(),
        'questions' => [[
            'prompt' => $data['question_prompt'],
            'choices' => [$data['choice_a'], $data['choice_b'], $data['choice_c']],
            'answer' => $data['answer'],
        ]],
    ]);

    return back()->with('status', 'Individual quiz published.');
})->name('admin.quizzes.store');

Route::post('/admin/invoices', function (Request $request) {
    abort_unless(grovehill_is_staff(),403);
    $data=$request->validate(['user_id'=>['required','exists:users,id'],'paid_amount'=>['nullable','integer','min:0'],'paid_on'=>['nullable','date'],'payment_method'=>['nullable','string','max:20']]);
    $student=User::findOrFail($data['user_id']);
    \App\Support\PackageBilling::refreshFor($student);
    $account=DB::table('report_card_app_billingaccount')->where('student_id',$student->backend_student_id)->where('enabled',1)->orderByDesc('id')->first();
    $package=$account?DB::table('report_card_app_billingpackage')->where('account_id',$account->id)->where('state','active')->first():null;
    if(!$package)return back()->withErrors(['user_id'=>'Belum ada paket belajar yang sedang berjalan. Jadwalkan sesi pertama melalui panel Django.']);
    if($package->is_free)return back()->with('status','Paket ini gratis dan tidak ditagih.');
    if($package->price<=0)return back()->withErrors(['user_id'=>'Biaya paket belum diatur. Lengkapi pengaturan paket di Django.']);
    DB::transaction(function()use($request,$data,$student,$package){
        $pay=DB::table('report_card_app_payment')->where('billing_package_id',$package->id)->lockForUpdate()->first();
        $paid=(int)($data['paid_amount']??($pay->jumlah_dibayar??0));
        if($paid>$package->price||($pay&&$paid<$pay->jumlah_dibayar))throw \Illuminate\Validation\ValidationException::withMessages(['paid_amount'=>'Jumlah diterima tidak boleh melebihi biaya paket atau mengurangi penerimaan yang telah tercatat.']);
        $status=$paid===$package->price?'lunas':($paid>0?'sebagian':'belum');
        $attrs=['jumlah_dibayar'=>$paid,'status'=>$status,'tanggal_bayar'=>$paid>0?($data['paid_on']??$pay?->tanggal_bayar??now('Asia/Makassar')->toDateString()):null,'updated_at'=>now('UTC')];
        if(array_key_exists('payment_method',$data))$attrs['via']=$data['payment_method']??'';
        if(!$pay)throw \Illuminate\Validation\ValidationException::withMessages(['user_id'=>'Tagihan paket belum tersedia. Perbarui paket melalui Django.']);
        DB::table('report_card_app_payment')->where('id',$pay->id)->update($attrs);
    });
    return back()->with('status','Pembayaran paket '.$package->package_no.' tersimpan, mengikuti tanggal sesi belajar.');
})->name('admin.invoices.store');

Route::post('/admin/reports', function (Request $request) {
    abort_unless(grovehill_is_staff(), 403);

    $data = $request->validate([
        'user_id' => ['required', 'exists:users,id'],
        'course_id' => ['nullable', 'exists:courses,id'],
        'title' => ['required', 'string', 'max:255'],
        'period_month' => ['required', 'string', 'max:20'],
        'period_year' => ['required', 'integer', 'min:2020', 'max:2100'],
        'cefr_level' => ['required', 'string', 'max:20'],
        'target_level' => ['nullable', 'string', 'max:20'],
        'final_grade' => ['required', 'string', 'max:20'],
        'listening' => ['required', 'string', 'max:20'],
        'reading' => ['required', 'string', 'max:20'],
        'writing' => ['required', 'string', 'max:20'],
        'speaking' => ['required', 'string', 'max:20'],
        'grammar' => ['required', 'string', 'max:20'],
        'vocabulary' => ['required', 'string', 'max:20'],
        'instructor_note' => ['nullable', 'string', 'max:3000'],
        'recommendation' => ['nullable', 'string', 'max:3000'],
        'published_on' => ['required', 'date'],
    ]);

    StudentReport::query()->create([
        ...collect($data)->except(['listening', 'reading', 'writing', 'speaking', 'grammar', 'vocabulary'])->all(),
        'report_number' => 'RPT-GH-'.now()->format('YmdHis').'-'.$data['user_id'],
        'score_summary' => collect($data)->only(['listening', 'reading', 'writing', 'speaking', 'grammar', 'vocabulary'])->all(),
        'can_do' => [
            ['skill' => 'Goal', 'desc' => $data['recommendation'] ?: 'Continue the published learning plan.', 'status' => 'next'],
        ],
    ]);

    return back()->with('status', 'Laporan progress sudah diterbitkan.');
})->name('admin.reports.store');

Route::post('/admin/plans', function (Request $request) {
    abort_unless(grovehill_is_staff(), 403);

    $data = $request->validate([
        'user_id' => ['required', 'exists:users,id'],
        'course_id' => ['nullable', 'exists:courses,id'],
        'current_level' => ['required', 'string', 'max:20'],
        'target_level' => ['required', 'string', 'max:20'],
        'primary_goal' => ['required', 'string', 'max:3000'],
        'focus_skills' => ['required', 'string', 'max:500'],
        'weekly_routine' => ['required', 'string', 'max:2000'],
        'teacher_note' => ['nullable', 'string', 'max:2000'],
        'review_on' => ['nullable', 'date'],
    ]);

    LearningPlan::query()->create([
        ...collect($data)->except(['focus_skills', 'weekly_routine'])->all(),
        'focus_skills' => collect(explode(',', $data['focus_skills']))->map(fn ($skill) => trim($skill))->filter()->values()->all(),
        'weekly_routine' => collect(preg_split('/\r\n|\r|\n/', $data['weekly_routine']))
            ->mapWithKeys(function ($line, $index) {
                [$day, $routine] = array_pad(explode(':', $line, 2), 2, null);

                return [trim($day ?: 'Step '.($index + 1)) => trim($routine ?: $line)];
            })
            ->all(),
        'status' => 'active',
    ]);

    return back()->with('status', 'Rencana belajar siswa sudah diterbitkan.');
})->name('admin.plans.store');

Route::get('/admin/plans/{plan}/preview', function (LearningPlan $plan) {
    abort_unless(grovehill_is_staff(), 403);
    $student = User::findOrFail($plan->user_id);
    return view('portal.plan-view', ['student' => $student, 'plan' => $plan]);
})->name('admin.plans.preview');

Route::delete('/admin/plans/{plan}', function (LearningPlan $plan) {
    abort_unless(grovehill_is_staff(), 403);
    $plan->delete();
    return back()->with('status', 'Rencana belajar dihapus.');
})->name('admin.plans.destroy');

Route::post('/admin/meet/{student}', function (Request $request, User $student) {
    abort_unless(grovehill_is_staff(), 403);
    $data = $request->validate([
        'meet_link'     => ['nullable', 'url', 'max:500'],
        'meet_unlocked' => ['nullable', 'boolean'],
        'package'       => ['nullable', 'in:Starter,Reguler,Intensif'],
    ]);
    $student->update([
        'meet_link'     => $data['meet_link'] ?? $student->meet_link,
        'meet_unlocked' => isset($data['meet_unlocked']) ? (bool) $data['meet_unlocked'] : $student->meet_unlocked,
        'package'       => $data['package'] ?? $student->package,
    ]);
    return back()->with('status', 'Data '.$student->nickname.' diperbarui.');
})->name('admin.meet.update');

Route::get('/admin/bloom', [\App\Http\Controllers\BloomSkillsController::class, 'admin'])->name('admin.bloom');
Route::post('/admin/bloom', [\App\Http\Controllers\BloomSkillsController::class, 'store'])->name('admin.bloom.store');

Route::get('/admin', function () {
    if (! Auth::check()) {
        return redirect()->route('login')->with('status', 'Please log in to open the admin dashboard.');
    }

    abort_unless(grovehill_is_staff(), 403);

    // Sinkronisasi dijalankan setelah izin diperiksa.
    grovehill_sync_backend();

    return view('admin', [
        'authInstructor' => Auth::user()->nickname ?? Auth::user()->name,
        'courses' => Course::query()->with('program')->withCount(['lessons', 'enrollments', 'assignments'])->get(),
        'students' => User::query()->where('role', 'student')->with(['enrollments.course', 'learningPlans', 'invoices', 'reports'])->get(),
        'studentSessions' => LessonSession::query()->with(['user', 'course'])->whereBetween('scheduled_at', [now()->startOfMonth(), now()->endOfMonth()])->orderBy('scheduled_at')->get(),
        'lessons' => Lesson::query()->with('course')->orderBy('course_id')->orderBy('week')->get(),
        'personalAssignments' => Assignment::query()->with(['assignedUser', 'course'])->whereNotNull('assigned_user_id')->latest()->take(8)->get(),
        'personalMaterials' => ResourceItem::query()->with(['assignedUser', 'course'])->whereNotNull('assigned_user_id')->latest()->take(8)->get(),
        'personalQuizzes' => Quiz::query()->with(['assignedUser', 'course'])->whereNotNull('assigned_user_id')->latest()->take(8)->get(),
        'invoices' => StudentInvoice::query()->with('user')->latest('issued_on')->take(12)->get(),
        'reports' => StudentReport::query()->with(['user', 'course'])->latest('published_on')->take(12)->get(),
        'inquiries' => Inquiry::query()->latest()->get(),
        'appointments' => Appointment::query()->latest()->get(),
        'assignmentsDue' => Assignment::query()->with('course')->orderBy('due_on')->take(5)->get(),
    ]);
})->name('admin');

// Layar kelas (TV ruang kelas): slide otomatis sebelum les (/layar-kelas) dan
// sesudah les (/layar-kelas/selesai). Halaman mandiri tanpa layout situs, publik
// tapi noindex. QR dibuat di server (SVG sebaris) karena CSP hanya 'self'.
Route::get('/layar-kelas/{sesi?}', function (?string $sesi = null) {
    $basis = rtrim((string) config('app.url'), '/') ?: rtrim(url('/'), '/');
    $qr = function (string $alamat) {
        try {
            $svg = (new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(
                new \BaconQrCode\Renderer\RendererStyle\RendererStyle(360, 1),
                new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
            )))->writeString($alamat, \BaconQrCode\Encoder\Encoder::DEFAULT_BYTE_MODE_ECODING, \BaconQrCode\Common\ErrorCorrectionLevel::M());
            return preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg);
        } catch (\Throwable $e) {
            return null; // tayangan tetap jalan walau QR gagal dibuat
        }
    };
    return response()->view('layar.kelas', [
        'mode'     => $sesi === 'selesai' ? 'selesai' : 'mulai',
        'qrDaftar' => $qr($basis.'/daftar'),
        'qrLms'    => $qr($basis.'/login'),
    ])->header('X-Robots-Tag', 'noindex, nofollow');
})->where('sesi', 'mulai|selesai')->name('layar.kelas');


// Layar kelas versi AUTUMN (musim gugur). Isi & QR sama dengan /layar-kelas.
Route::get('/layar-autumn/{sesi?}', function (?string $sesi = null) {
    $basis = rtrim((string) config('app.url'), '/') ?: rtrim(url('/'), '/');
    $qr = function (string $alamat) {
        try {
            $svg = (new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(
                new \BaconQrCode\Renderer\RendererStyle\RendererStyle(360, 1),
                new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
            )))->writeString($alamat, \BaconQrCode\Encoder\Encoder::DEFAULT_BYTE_MODE_ECODING, \BaconQrCode\Common\ErrorCorrectionLevel::M());
            return preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg);
        } catch (\Throwable $e) {
            return null;
        }
    };
    return response()->view('layar.autumn', [
        'mode'     => $sesi === 'selesai' ? 'selesai' : 'mulai',
        'qrDaftar' => $qr($basis.'/daftar'),
        'qrLms'    => $qr($basis.'/login'),
    ])->header('X-Robots-Tag', 'noindex, nofollow');
})->where('sesi', 'mulai|selesai')->name('layar.autumn');

// Layar kelas bernomor: /layar/1, /layar/2, ... (+ /selesai untuk setelah les).
// Tiap nomor = satu layout di resources/views/layar/gaya{nomor}.blade.php; isi slide
// bersama ada di layar/_isi.blade.php. Tambah layout baru cukup dengan file gaya{n}.
Route::get('/layar/{nomor}/{sesi?}', function (int $nomor, ?string $sesi = null) {
    abort_unless(view()->exists('layar.gaya'.$nomor), 404);
    $basis = rtrim((string) config('app.url'), '/') ?: rtrim(url('/'), '/');
    $qr = function (string $alamat) {
        try {
            $svg = (new \BaconQrCode\Writer(new \BaconQrCode\Renderer\ImageRenderer(
                new \BaconQrCode\Renderer\RendererStyle\RendererStyle(360, 1),
                new \BaconQrCode\Renderer\Image\SvgImageBackEnd()
            )))->writeString($alamat, \BaconQrCode\Encoder\Encoder::DEFAULT_BYTE_MODE_ECODING, \BaconQrCode\Common\ErrorCorrectionLevel::M());
            return preg_replace('/^<\?xml[^>]*\?>\s*/', '', $svg);
        } catch (\Throwable $e) {
            return null;
        }
    };
    return response()->view('layar.gaya'.$nomor, [
        'mode'     => $sesi === 'selesai' ? 'selesai' : 'mulai',
        'qrDaftar' => $qr($basis.'/daftar'),
        'qrLms'    => $qr($basis.'/login'),
    ])->header('X-Robots-Tag', 'noindex, nofollow');
})->whereNumber('nomor')->where('sesi', 'mulai|selesai')->name('layar.nomor');
// Live Quiz: murid mengirim jawaban kuis di halaman sesi. Skor DIHITUNG ULANG di server
// dari kunci jawaban blok "quiz" (klien tidak dipercaya). Satu baris per murid per kuis
// per pertemuan (report_card_app_quizresult); kirim ulang = attempts+1, best_score dipertahankan.
Route::post('/portal/sessions/{sessionNumber}/quiz', function (Request $request, int $sessionNumber) {
    $student = Auth::user();
    abort_unless($student, 401);
    if (! \Illuminate\Support\Facades\Schema::hasTable('report_card_app_quizresult')) {
        return response()->json(['ok' => false, 'message' => 'Penyimpanan hasil kuis belum siap.'], 503);
    }

    $data = $request->validate([
        'quiz_index' => ['required', 'integer', 'min:0', 'max:200'],
        'answers' => ['required', 'array', 'max:200'],
        'answers.*' => ['nullable', 'integer', 'min:0', 'max:20'],
    ]);

    $session = LessonSession::query()
        ->where('user_id', $student->id)
        ->where('session_number', $sessionNumber)
        ->firstOrFail();
    $blocks = \App\Models\BackendSession::find($session->id)?->blocks() ?? [];
    $quiz = $blocks[$data['quiz_index']] ?? null;
    abort_unless(is_array($quiz) && ($quiz['type'] ?? '') === 'quiz', 404);

    $items = array_values(array_filter($quiz['items'] ?? [], fn ($it) => is_array($it) && ! empty($it['q'])
        && is_array($it['options'] ?? null) && count($it['options']) >= 2));
    $total = count($items);
    abort_unless($total > 0 && count($data['answers']) === $total, 422);

    $score = 0;
    foreach ($items as $n => $it) {
        if (isset($data['answers'][$n]) && (int) $data['answers'][$n] === (int) ($it['answer'] ?? -1)) {
            $score++;
        }
    }

    $now = now();
    $key = ['user_id' => $student->id, 'session_id' => $session->id, 'quiz_index' => $data['quiz_index']];
    $row = DB::table('report_card_app_quizresult')->where($key)->first();
    if ($row) {
        DB::table('report_card_app_quizresult')->where('id', $row->id)->update([
            'score' => $score, 'total' => $total, 'best_score' => max($score, (int) $row->best_score),
            'attempts' => (int) $row->attempts + 1, 'answers' => json_encode(array_values($data['answers'])),
            'last_submitted_at' => $now, 'updated_at' => $now,
        ]);
        $best = max($score, (int) $row->best_score);
        $attempts = (int) $row->attempts + 1;
    } else {
        DB::table('report_card_app_quizresult')->insert($key + [
            'student_id' => $student->backend_student_id, 'score' => $score, 'total' => $total,
            'best_score' => $score, 'attempts' => 1, 'answers' => json_encode(array_values($data['answers'])),
            'first_submitted_at' => $now, 'last_submitted_at' => $now, 'created_at' => $now, 'updated_at' => $now,
        ]);
        $best = $score;
        $attempts = 1;
    }

    return response()->json(['ok' => true, 'score' => $score, 'total' => $total, 'best' => $best, 'attempts' => $attempts]);
})->whereNumber('sessionNumber')->middleware('throttle:30,1')->name('portal.sessions.quiz');

// Funtime: game pelatihan guru (satu layar, tanpa database)
Route::get('/funtime', [\App\Http\Controllers\FuntimeController::class, 'index'])->name('funtime');
Route::get('/funtime/duel-gambar', [\App\Http\Controllers\FuntimeController::class, 'duel'])->name('funtime.duel');
Route::get('/funtime/admin', [\App\Http\Controllers\FuntimeController::class, 'enterPage'])->name('funtime.admin');
Route::get('/funtime/hp/{code}', [\App\Http\Controllers\FuntimeController::class, 'phone'])->name('funtime.hp');
// Sinkron layar <-> HP: tanpa sesi/CSRF/middleware situs (dipanggil berkali-kali per detik, tidak boleh menyentuh DB)
Route::withoutMiddleware([
    \Illuminate\Session\Middleware\StartSession::class, \Illuminate\View\Middleware\ShareErrorsFromSession::class,
    \Illuminate\Foundation\Http\Middleware\ValidateCsrfToken::class, \Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class,
    \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class,
    \Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse::class, \Illuminate\Cookie\Middleware\EncryptCookies::class,
    \App\Http\Middleware\SetLocale::class, \App\Http\Middleware\RestrictParentPortal::class,
    \App\Http\Middleware\ArchiveMonthlyRecaps::class, \App\Http\Middleware\EnsureMonthlyPartnerBilling::class,
])->group(function () {
    Route::post('/funtime/sesi', [\App\Http\Controllers\FuntimeController::class, 'create'])->middleware('throttle:20,1');
    Route::post('/funtime/masuk', [\App\Http\Controllers\FuntimeController::class, 'enter'])->middleware('throttle:20,1');
    Route::post('/funtime/sesi/{code}/sync', [\App\Http\Controllers\FuntimeController::class, 'sync']);
    Route::get('/funtime/sesi/{code}/lihat', [\App\Http\Controllers\FuntimeController::class, 'watch']);
    Route::post('/funtime/sesi/{code}/perintah', [\App\Http\Controllers\FuntimeController::class, 'command'])->middleware('throttle:240,1');
});
Route::redirect('/gamebudaya', '/funtime', 301);
Route::redirect('/gamebudaya/{any}', '/funtime', 301)->where('any', '.*');
