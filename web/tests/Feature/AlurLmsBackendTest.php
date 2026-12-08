<?php

namespace Tests\Feature;

use App\Models\Assignment;
use App\Models\Course;
use App\Models\Enrollment;
use App\Models\LearningPlan;
use App\Models\Quiz;
use App\Models\StudentInvoice;
use App\Models\StudentReport;
use App\Models\User;
use App\Support\BackendProgressSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AlurLmsBackendTest extends TestCase
{
    use RefreshDatabase;

    /**
     * Uji di bawah ini menelusuri alur nyata LMS lewat BackendProgressSync,
     * yang membaca tabel report_card_app_* milik panel Django. Tabel itu tidak
     * ada di SQLite, jadi di luar MySQL uji ini dilewati — bukan dianggap lulus.
     */
    protected function setUp(): void
    {
        parent::setUp();

        if (! in_array(\Illuminate\Support\Facades\DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Butuh MySQL beserta tabel report_card_app_* milik panel Django.');
        }
    }

    private function syncBackend(): User
    {
        BackendProgressSync::sync();

        return User::query()->where('email', 'murid.demo@example.com')->firstOrFail();
    }

    private function createStaff(string $role = 'admin'): User
    {
        return User::query()->create([
            'name' => ucfirst($role).' Grovehill',
            'email' => "{$role}@grovehill.com",
            'password' => Hash::make('password'),
            'role' => $role,
        ]);
    }

    public function test_the_application_returns_a_successful_response(): void
    {
        BackendProgressSync::sync();

        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_course_catalog_and_detail_are_available(): void
    {
        BackendProgressSync::sync();

        $this->get('/courses')->assertOk()->assertSee('ESL courses and learning paths');
        $this->get('/courses/backend-private-lesson')->assertOk()->assertSee('Backend Private Lesson');
    }

    public function test_admin_can_log_in_to_dashboard(): void
    {
        BackendProgressSync::sync();
        $this->createStaff();

        $this->get('/admin')->assertRedirect('/login');

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ])->assertRedirect('/admin');

        $this->get('/admin')->assertOk()->assertSee('Grovehill teaching dashboard');
    }

    public function test_student_portal_has_personal_lms_pages(): void
    {
        $this->syncBackend();

        $this->post('/login', [
            'email' => 'murid.demo@example.com',
            'password' => 'password',
        ])->assertRedirect('/portal');

        $this->get('/portal')->assertOk()->assertSee('Student app');
        $this->get('/portal/plan')->assertOk()->assertSee('Backend Private Lesson');
        $this->get('/portal/materials')->assertOk()->assertSee('Belum ada materi bulan ini');
        $this->get('/portal/assignments')->assertOk()->assertSee('Belum ada tugas bulan ini');
        $this->get('/portal/quizzes')->assertOk()->assertSee('Belum ada quiz di backend');
        $this->get('/portal/sessions')->assertOk()->assertSee('Histori les');
        $this->get('/portal/billing')->assertOk()->assertSee('INV-BE-');
        $this->get('/portal/reports')->assertOk()->assertSee('Backend Progress Report');
        $this->get('/portal/calendar')->assertOk()->assertSee('Daftar sesi')->assertSee('7/8 Pertemuan')->assertDontSee('Kalender ringkas');
        $this->get('/portal/sessions/1')->assertOk()->assertSee('Session 1');
    }

    public function test_student_can_submit_assignment_and_quiz(): void
    {
        $student = $this->syncBackend();
        $course = Course::query()->where('code', 'GH-BACKEND')->firstOrFail();

        $this->post('/login', [
            'email' => 'murid.demo@example.com',
            'password' => 'password',
        ]);

        Enrollment::query()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'status' => 'active',
        ]);

        $assignment = Assignment::query()->create([
            'assigned_user_id' => $student->id,
            'course_id' => $course->id,
            'title' => 'Backend QA assignment',
            'type' => 'Writing',
            'skill_focus' => 'Grammar',
            'brief' => 'Write a short answer.',
            'due_on' => now()->addDay()->toDateString(),
            'estimated_minutes' => 10,
            'points' => 20,
        ]);
        $quiz = Quiz::query()->create([
            'assigned_user_id' => $student->id,
            'course_id' => $course->id,
            'title' => 'Backend QA quiz',
            'level' => 'A1',
            'skill_focus' => 'Vocabulary',
            'instructions' => 'Choose the answer.',
            'questions' => [['prompt' => 'Greeting', 'choices' => ['Hello', 'Blue'], 'answer' => 'Hello']],
            'time_limit_minutes' => 5,
            'points' => 10,
        ]);

        $this->post('/submissions', [
            'assignment_id' => $assignment->id,
            'response' => 'QA answer from Murid Contoh with an audio link.',
        ])->assertRedirect();

        $this->assertDatabaseHas('submissions', [
            'assignment_id' => $assignment->id,
            'user_id' => $student->id,
            'response' => 'QA answer from Murid Contoh with an audio link.',
        ]);

        $this->post("/portal/quizzes/{$quiz->id}/attempts", [
            'answers' => collect($quiz->questions)->pluck('answer')->all(),
        ])->assertRedirect("/portal/quizzes/{$quiz->id}");

        $this->assertDatabaseHas('quiz_attempts', [
            'quiz_id' => $quiz->id,
            'user_id' => $student->id,
            'score' => $quiz->points,
        ]);
    }

    public function test_admin_can_publish_individual_material_assignment_and_quiz(): void
    {
        $student = $this->syncBackend();
        $this->createStaff();

        $course = Course::query()->where('code', 'GH-BACKEND')->firstOrFail();

        $this->post('/login', [
            'email' => 'admin@example.com',
            'password' => 'password',
        ]);

        $this->post('/admin/materials', [
            'assigned_user_id' => $student->id,
            'course_id' => $course->id,
            'title' => 'QA Android reading card',
            'type' => 'Reading card',
            'level' => 'A2',
            'summary' => 'A short reading card for QA verification.',
            'skill_focus' => 'Reading',
            'estimated_minutes' => 7,
            'published_on' => now()->toDateString(),
        ])->assertRedirect();

        $this->post('/admin/assignments', [
            'assigned_user_id' => $student->id,
            'course_id' => $course->id,
            'title' => 'QA personal homework',
            'type' => 'Writing',
            'skill_focus' => 'Sentence building',
            'brief' => 'Write five sentences for QA verification.',
            'due_on' => now()->addDays(2)->toDateString(),
            'estimated_minutes' => 15,
            'points' => 40,
        ])->assertRedirect();

        $this->post('/admin/quizzes', [
            'assigned_user_id' => $student->id,
            'course_id' => $course->id,
            'title' => 'QA mini quiz',
            'level' => 'A2',
            'skill_focus' => 'Vocabulary',
            'instructions' => 'Pick the correct answer.',
            'question_prompt' => 'Choose a greeting.',
            'choice_a' => 'Hello',
            'choice_b' => 'Blue',
            'choice_c' => 'Table',
            'answer' => 'Hello',
            'time_limit_minutes' => 5,
            'points' => 10,
        ])->assertRedirect();

        $this->assertDatabaseHas('resource_items', ['title' => 'QA Android reading card', 'assigned_user_id' => $student->id]);
        $this->assertDatabaseHas('assignments', ['title' => 'QA personal homework', 'assigned_user_id' => $student->id]);
        $this->assertDatabaseHas('quizzes', ['title' => 'QA mini quiz', 'assigned_user_id' => $student->id]);
    }

    public function test_billing_reports_and_plans_have_pdf_downloads(): void
    {
        $student = $this->syncBackend();
        $course = Course::query()->where('code', 'GH-BACKEND')->firstOrFail();

        $this->post('/login', [
            'email' => 'murid.demo@example.com',
            'password' => 'password',
        ]);

        $invoice = StudentInvoice::query()->create([
            'user_id' => $student->id,
            'invoice_number' => 'INV-TEST-1',
            'receipt_number' => 'RCPT-TEST-1',
            'period_month' => 'Juni',
            'period_year' => 2026,
            'issued_on' => '2026-06-01',
            'due_on' => '2026-06-10',
            'item_name' => 'Backend test invoice',
            'amount' => 800000,
            'paid_amount' => 800000,
            'status' => 'paid',
            'payment_method' => 'Transfer bank',
            'paid_on' => '2026-06-02',
        ]);
        $report = StudentReport::query()->where('user_id', $student->id)->firstOrFail();
        $plan = LearningPlan::query()->create([
            'user_id' => $student->id,
            'course_id' => $course->id,
            'current_level' => 'A1',
            'target_level' => 'A1',
            'primary_goal' => 'Backend test plan',
            'focus_skills' => ['grammar'],
            'weekly_routine' => ['Week' => 'Practice'],
            'status' => 'active',
        ]);

        $this->get("/portal/billing/{$invoice->id}/invoice.pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get("/portal/billing/{$invoice->id}/receipt.pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get("/portal/reports/{$report->id}/pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->get("/portal/plans/{$plan->id}/pdf")
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_admin_can_publish_invoice_report_and_plan(): void
    {
        $student = $this->syncBackend();
        $this->createStaff('instructor');

        $course = Course::query()->where('code', 'GH-BACKEND')->firstOrFail();

        $this->post('/login', [
            'email' => 'instruktur@example.com',
            'password' => 'password',
        ])->assertRedirect('/admin');

        $this->post('/admin/invoices', [
            'user_id' => $student->id,
            'period_month' => 'Juli',
            'period_year' => 2026,
            'issued_on' => '2026-07-01',
            'due_on' => '2026-07-10',
            'item_name' => 'Tagihan les Juli 2026',
            'description' => 'QA invoice',
            'amount' => 800000,
            'paid_amount' => 0,
            'status' => 'unpaid',
        ])->assertRedirect();

        $this->post('/admin/reports', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'title' => 'QA Progress Report',
            'period_month' => 'Juli',
            'period_year' => 2026,
            'cefr_level' => 'A1',
            'target_level' => 'A2',
            'final_grade' => 'B',
            'listening' => 'B',
            'reading' => 'B',
            'writing' => 'B',
            'speaking' => 'C',
            'grammar' => 'B',
            'vocabulary' => 'A',
            'instructor_note' => 'QA report note',
            'recommendation' => 'QA recommendation',
            'published_on' => '2026-07-02',
        ])->assertRedirect();

        $this->post('/admin/plans', [
            'user_id' => $student->id,
            'course_id' => $course->id,
            'current_level' => 'A1',
            'target_level' => 'A2',
            'primary_goal' => 'QA learning goal',
            'focus_skills' => 'speaking, grammar',
            'weekly_routine' => "Mon: Grammar review\nWed: Speaking recording",
            'teacher_note' => 'QA plan note',
            'review_on' => '2026-07-30',
        ])->assertRedirect();

        $this->assertDatabaseHas('student_invoices', ['item_name' => 'Tagihan les Juli 2026', 'user_id' => $student->id]);
        $this->assertDatabaseHas('student_reports', ['title' => 'QA Progress Report', 'user_id' => $student->id]);
        $this->assertDatabaseHas('learning_plans', ['primary_goal' => 'QA learning goal', 'user_id' => $student->id]);
    }

    public function test_public_intake_register_and_trial_booking_flows(): void
    {
        BackendProgressSync::sync();

        $this->post('/inquiries', [
            'parent_name' => 'QA Parent',
            'student_name' => 'QA Child',
            'email' => 'qa-parent@example.com',
            'age_group' => 'Ages 7-12',
            'current_level' => 'A1',
            'learning_goals' => 'QA placement goal.',
        ])->assertRedirect();

        $this->post('/appointments', [
            'student_name' => 'QA Child',
            'email' => 'qa-parent@example.com',
            'phone' => '+65 9000 0000',
            'goal' => 'Trial lesson QA',
            'preferred_slot' => 'Saturday morning',
            'notes' => 'QA trial notes.',
        ])->assertRedirect();

        $this->post('/register', [
            'name' => 'QA Learner',
            'guardian_name' => 'QA Parent',
            'email' => 'qa-learner@example.com',
            'phone' => '+65 9111 2222',
            'english_level' => 'A1',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertRedirect('/portal');

        $this->assertDatabaseHas('inquiries', ['student_name' => 'QA Child']);
        $this->assertDatabaseHas('appointments', ['student_name' => 'QA Child']);
        $this->assertDatabaseHas('users', ['email' => 'qa-learner@example.com', 'role' => 'student']);
    }
}

