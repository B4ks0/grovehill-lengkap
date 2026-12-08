<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Tests\RefreshTestDatabase;
use Tests\TestCase;

class ParentDashboardTest extends TestCase
{
    use RefreshTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.recaptcha.secret_key' => 'test-secret']);
        // Recaptcha::validate menuntut hostname jawaban CAPTCHA sama dengan host
        // aplikasi. Jangan ditulis mati 'localhost': phpunit.xml tidak menimpa
        // APP_URL, jadi host saat tes mengikuti .env (grovehill.co.id) dan
        // palsunya akan meleset. Ambil dari konfigurasi supaya selalu cocok.
        Http::fake(['https://www.google.com/recaptcha/api/siteverify' => Http::response([
            'success' => true, 'score' => 0.9, 'action' => 'login',
            'hostname' => parse_url((string) config('app.url'), PHP_URL_HOST) ?: 'localhost',
        ])]);
    }

    private function credentials(User $user, string $mode = 'parent'): array
    {
        return ['email' => $user->email, 'password' => 'password', 'portal_mode' => $mode, 'g-recaptcha-response' => 'test-token'];
    }

    public function test_guest_gets_parent_login_and_login_has_both_modes(): void
    {
        $this->get('/orang-tua')->assertRedirect(route('login', ['mode' => 'parent']));
        $this->get('/login?mode=parent')->assertOk()->assertSee('Orang tua')->assertSee('name="portal_mode"', false);
    }

    public function test_same_credentials_open_parent_mode_and_override_student_intended_url(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $this->withSession(['url.intended' => '/portal/assignments'])
            ->postJson('/login', $this->credentials($user))
            ->assertOk()->assertJson(['redirect' => route('parent.dashboard')])->assertSessionHas('portal_mode', 'parent');
        $this->assertAuthenticatedAs($user);
        $this->get('/portal')->assertRedirect(route('parent.dashboard'));
    }

    public function test_student_login_and_staff_login_keep_their_destinations(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $this->postJson('/login', $this->credentials($user, 'student'))->assertJson(['redirect' => route('portal')]);
        $this->post('/logout');
        $staff = User::factory()->create(['role' => 'admin']);
        $this->postJson('/login', $this->credentials($staff))->assertJson(['redirect' => route('admin')]);
        $this->get('/orang-tua')->assertRedirect(route('admin'));
    }

    public function test_invalid_password_mode_and_captcha_cannot_bypass_authentication(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $this->postJson('/login', array_replace($this->credentials($user), ['password' => 'wrong']))->assertUnprocessable()->assertJsonValidationErrors('email');
        $this->assertGuest();
        $this->postJson('/login', $this->credentials($user, 'admin'))->assertUnprocessable()->assertJsonValidationErrors('portal_mode');
        $this->assertGuest();
        $this->postJson('/login', array_replace($this->credentials($user), ['g-recaptcha-response' => '']))->assertUnprocessable()->assertJsonValidationErrors('g-recaptcha-response');
        $this->assertGuest();
    }

    public function test_empty_dashboard_does_not_invent_cefr_vocabulary_or_skill_percentages(): void
    {
        $user = User::factory()->create(['role' => 'student', 'english_level' => 'A1']);
        $this->actingAs($user)->get('/orang-tua')->assertOk()
            ->assertSee('CEFR belum dinilai')->assertSee('Jumlah kata belum dinilai')
            ->assertSee('Tanggal mulai belum tercatat')->assertDontSee('aria-valuenow', false)
            ->assertViewHas('cefr', null)->assertViewHas('duration', null)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->assertDatabaseCount('student_learning_profiles', 0);
        $this->assertDatabaseCount('student_skill_progress', 0);
    }

    public function test_records_are_owner_scoped_and_explicit_zero_is_not_missing(): void
    {
        $mine = User::factory()->create(['role' => 'student']);
        $other = User::factory()->create(['role' => 'student']);
        DB::table('student_learning_profiles')->insert([
            ['user_id' => $mine->id, 'vocabulary_estimate' => 0, 'cefr_level' => 'A2', 'summary' => 'Catatan saya'],
            ['user_id' => $other->id, 'vocabulary_estimate' => 9999, 'cefr_level' => 'C2', 'summary' => 'Catatan rahasia siswa lain'],
        ]);
        DB::table('student_skill_progress')->insert([
            ['user_id' => $mine->id, 'skill_key' => 'listening', 'percentage' => 0, 'status' => 'developing'],
            ['user_id' => $other->id, 'skill_key' => 'speaking', 'percentage' => 95, 'status' => 'mastered'],
        ]);
        $this->actingAs($mine)->get('/orang-tua?user_id='.$other->id)->assertOk()->assertSee('Catatan saya')
            ->assertDontSee('Catatan rahasia siswa lain')->assertDontSee('9.999')->assertSee('0%')
            ->assertSee('aria-valuenow="0"', false)->assertViewHas('cefr', 'A2')
            ->assertViewHas('skills', fn ($skills) => $skills['speaking']['percentage'] === null);
    }

    public function test_reports_display_letter_grades_and_can_do_without_invented_percentages(): void
    {
        $mine = User::factory()->create(['role' => 'student']);
        $other = User::factory()->create(['role' => 'student']);
        foreach ([[$mine, 'Laporan milik saya', today()->toDateString()], [$other, 'Laporan rahasia', today()->toDateString()], [$mine, 'Laporan masa depan', today()->addMonth()->toDateString()]] as [$user, $title, $date]) {
            DB::table('student_reports')->insert([
                'user_id' => $user->id, 'report_number' => uniqid('test'), 'title' => $title, 'period_month' => 10,
                'period_year' => 2026, 'cefr_level' => 'B1', 'final_grade' => 'B',
                'score_summary' => json_encode(['listening' => 'A']),
                'can_do' => json_encode([['desc' => 'Memahami instruksi pendek', 'status' => 'ok']]),
                'published_on' => $date, 'status' => 'published',
            ]);
        }
        $this->actingAs($mine)->get('/orang-tua')->assertOk()->assertSee('Laporan milik saya')
            ->assertSee('Nilai laporan: A')->assertSee('Memahami instruksi pendek')
            ->assertDontSee('Laporan rahasia')->assertDontSee('Laporan masa depan')->assertDontSee('aria-valuenow', false)
            ->assertViewHas('cefr', 'B1');
    }

    public function test_actual_session_status_and_attendance_are_scoped_not_inferred_from_past_dates(): void
    {
        Schema::create('report_card_app_lessonsession', function (Blueprint $table) {
            $table->id(); $table->integer('student_id'); $table->date('tanggal'); $table->string('status');
            $table->string('topik'); $table->text('progress')->nullable(); $table->integer('durasi')->nullable(); $table->string('mode')->nullable();
        });
        Schema::create('report_card_app_classattendance', function (Blueprint $table) {
            $table->id(); $table->integer('student_id'); $table->date('attendance_date'); $table->string('status'); $table->string('note')->nullable();
        });
        $mine = User::factory()->create(['role' => 'student', 'backend_student_id' => 41]);
        foreach ([[41, 'completed', 'Sesi nyata'], [41, 'scheduled', 'Belum dikonfirmasi'], [42, 'completed', 'Sesi rahasia']] as [$id, $status, $title]) {
            DB::table('report_card_app_lessonsession')->insert(['student_id' => $id, 'tanggal' => today()->subDays(20), 'status' => $status, 'topik' => $title]);
        }
        DB::table('report_card_app_classattendance')->insert(['student_id' => 42, 'attendance_date' => today(), 'status' => 'hadir', 'note' => 'Absensi rahasia']);
        $this->actingAs($mine)->get('/orang-tua')->assertOk()->assertSee('Sesi nyata')->assertDontSee('Sesi rahasia')
            ->assertDontSee('Belum dikonfirmasi')->assertDontSee('Absensi rahasia')
            ->assertViewHas('completedCount', 1)->assertViewHas('duration', '20 hari');
    }

    public function test_parent_cannot_open_student_pages_switch_modes_or_submit_student_actions(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        $this->actingAs($user)->withSession(['portal_mode' => 'parent']);
        foreach ([route('portal'), route('portal.library'), route('portal.assignments'), route('portal.profile'), route('portal.sessions'), route('login')] as $path) {
            $this->get($path)->assertRedirect(route('parent.dashboard'));
        }
        $this->post('/portal/mode', ['portal_mode' => 'student'])->assertForbidden()->assertSessionHas('portal_mode', 'parent');
        $this->postJson('/portal/profile/password', [])->assertForbidden();
        $this->postJson('/submissions', [])->assertForbidden();
        $this->postJson('/login', $this->credentials($user, 'student'))->assertForbidden();
        $this->get('/orang-tua')->assertOk()->assertDontSee('Buka LMS anak')->assertDontSee('action="'.route('portal.mode').'"', false);
        $this->post('/logout')->assertRedirect(route('login'));
        $this->assertGuest();
        $this->get('/orang-tua')->assertRedirect(route('login', ['mode' => 'parent']));
    }

    public function test_vocabulary_lower_bound_is_displayed_as_plus_without_assuming_an_exact_count(): void
    {
        $user = User::factory()->create(['role' => 'student']);
        DB::table('student_learning_profiles')->insert(['user_id' => $user->id, 'vocabulary_estimate' => 2000, 'vocabulary_is_lower_bound' => true]);
        $this->actingAs($user)->get('/orang-tua')->assertOk()->assertSee('2.000+');
    }

    public function test_parent_report_download_is_scoped_and_published_only(): void
    {
        $mine = User::factory()->create(['role' => 'student']);
        $other = User::factory()->create(['role' => 'student']);
        $ids = [];
        foreach ([[$mine, today()], [$other, today()], [$mine, today()->addMonth()]] as [$user, $date]) {
            $ids[] = DB::table('student_reports')->insertGetId([
                'user_id' => $user->id, 'report_number' => uniqid('parent'), 'title' => 'Laporan',
                'period_month' => '10', 'period_year' => 2026, 'cefr_level' => 'A1', 'final_grade' => 'B',
                'score_summary' => '{}', 'published_on' => $date->toDateString(), 'status' => 'published',
            ]);
        }
        $this->actingAs($mine)->withSession(['portal_mode' => 'parent']);
        $this->get('/orang-tua/laporan/'.$ids[0].'/pdf')->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->get('/orang-tua/laporan/'.$ids[1].'/pdf')->assertForbidden();
        $this->get('/orang-tua/laporan/'.$ids[2].'/pdf')->assertNotFound();
        $this->get('/portal/reports/'.$ids[0].'/pdf')->assertRedirect(route('parent.dashboard'));
    }
}
