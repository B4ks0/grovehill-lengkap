<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\MonthlyParentRecap;
use Carbon\CarbonImmutable;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\RefreshTestDatabase;
use Tests\TestCase;

class MonthlyParentRecapTest extends TestCase
{
    use RefreshTestDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(CarbonImmutable::parse('2026-10-02 09:00:00', MonthlyParentRecap::TIMEZONE));
    }

    public function test_default_is_previous_month_and_current_vocabulary_is_not_backdated(): void
    {
        $user=User::factory()->create(['role'=>'student','nickname'=>'Dika']);
        DB::table('student_learning_profiles')->insert(['user_id'=>$user->id,'vocabulary_estimate'=>2000,'vocabulary_is_lower_bound'=>true,'created_at'=>now(),'updated_at'=>now()]);
        $this->actingAs($user)->get('/orang-tua')->assertOk()->assertSee('Dika bulan September 2026')
            ->assertViewHas('monthlyStory', fn($data)=>!isset($data['profile']->vocabulary_estimate))
            ->assertViewHas('recapLabel','September 2026');
        $october=json_decode(DB::table('student_monthly_recaps')->where('user_id',$user->id)->where('period_start','2026-10-01')->value('data'),true);
        $this->assertSame(2000,$october['metrics']['vocabulary_estimate']);
        $this->assertTrue($october['metrics']['vocabulary_is_lower_bound']);
        $this->get('/orang-tua?month=2026-10')->assertUnprocessable();
        $this->get('/orang-tua?month=2026-13')->assertSessionHasErrors('month');
    }

    public function test_monthly_observation_survives_a_later_profile_update_and_is_owner_scoped(): void
    {
        $user=User::factory()->create(['role'=>'student']);
        $other=User::factory()->create(['role'=>'student']);
        DB::table('student_learning_profiles')->insert(['user_id'=>$user->id,'vocabulary_estimate'=>1800,'vocabulary_assessed_on'=>'2026-09-29','updated_at'=>now()]);
        $service=app(MonthlyParentRecap::class);
        $september=CarbonImmutable::parse('2026-09-01');
        $this->assertSame(1800,$service->capture($user,$september)['metrics']['vocabulary_estimate']);
        DB::table('student_learning_profiles')->where('user_id',$user->id)->update(['vocabulary_estimate'=>2100,'vocabulary_assessed_on'=>'2026-10-02']);
        $this->assertSame(1800,$service->capture($user,$september)['metrics']['vocabulary_estimate']);
        $this->assertSame(2100,$service->capture($user,CarbonImmutable::parse('2026-10-01'))['metrics']['vocabulary_estimate']);
        $this->actingAs($other)->get('/orang-tua?month=2026-09&user_id='.$user->id)->assertOk()
            ->assertViewHas('monthlyStory',fn($data)=>!isset($data['profile']->vocabulary_estimate));
    }

    public function test_report_period_is_used_even_when_published_next_month(): void
    {
        $user=User::factory()->create(['role'=>'student']);
        foreach ([['September','A2','Catatan September'],['Oktober','B1','Catatan Oktober']] as [$month,$level,$note]) {
            DB::table('student_reports')->insert(['user_id'=>$user->id,'report_number'=>uniqid('monthly'),'title'=>'Laporan '.$month,
                'period_month'=>$month,'period_year'=>2026,'cefr_level'=>$level,'final_grade'=>'B','score_summary'=>'{"listening":"B"}',
                'can_do'=>'[{"desc":"Memahami instruksi","status":"ok"}]','instructor_note'=>$note,'published_on'=>'2026-10-01','status'=>'published']);
        }
        $this->actingAs($user)->get('/orang-tua?month=2026-09')->assertOk()->assertViewHas('monthlyStory',fn($data)=>
            $data['cefr']==='A2' && $data['latestReport']->instructor_note==='Catatan September' && $data['skills']->first()['grade']==='B');
        $this->assertSame(5,app(MonthlyParentRecap::class)->reportMonth('Mei'));
        $this->assertSame(9,app(MonthlyParentRecap::class)->reportMonth('09'));
    }

    public function test_sessions_are_counted_only_in_selected_month_and_actual_completed_status(): void
    {
        Schema::create('report_card_app_lessonsession',function(Blueprint $table){
            $table->id();$table->integer('student_id');$table->date('tanggal');$table->string('status');$table->string('topik');$table->text('progress')->nullable();$table->integer('durasi')->nullable();
        });
        $user=User::factory()->create(['role'=>'student','backend_student_id'=>45]);
        foreach ([['2026-09-15','completed'],['2026-09-20','scheduled'],['2026-10-01','completed']] as [$date,$status])
            DB::table('report_card_app_lessonsession')->insert(['student_id'=>45,'tanggal'=>$date,'status'=>$status,'topik'=>$date]);
        $data=app(MonthlyParentRecap::class)->capture($user,CarbonImmutable::parse('2026-09-01'));
        $this->assertSame(1,$data['completedCount']);
        $this->assertSame('2026-09-15',$data['sessions'][0]->topik);
        $this->assertSame('15 hari',$data['duration']);
    }

    public function test_local_first_day_and_year_rollover_select_the_finished_month(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-31 16:30:00','UTC'));
        $user=User::factory()->create(['role'=>'student']);
        $this->actingAs($user)->get('/orang-tua')->assertOk()->assertViewHas('recapLabel','Desember 2026');
        $this->assertDatabaseHas('student_monthly_recaps',['user_id'=>$user->id,'period_start'=>'2027-01-01']);
    }

    public function test_daily_archive_is_idempotent_and_records_utc_timestamp_in_local_month(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-09-30 16:30:00','UTC'));
        $user=User::factory()->create(['role'=>'student']);
        DB::table('student_learning_profiles')->insert(['user_id'=>$user->id,'vocabulary_estimate'=>0,'updated_at'=>'2026-09-30 16:30:00']);
        $this->artisan('parent:archive-monthly')->assertSuccessful();
        $this->artisan('parent:archive-monthly')->assertSuccessful();
        $this->assertDatabaseCount('student_monthly_recaps',2);
        $september=json_decode(DB::table('student_monthly_recaps')->where('period_start','2026-09-01')->value('data'),true);
        $october=json_decode(DB::table('student_monthly_recaps')->where('period_start','2026-10-01')->value('data'),true);
        $this->assertArrayNotHasKey('vocabulary_estimate',$september['metrics']);
        $this->assertSame(0,$october['metrics']['vocabulary_estimate']);
    }
}
