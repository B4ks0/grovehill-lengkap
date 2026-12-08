<?php
namespace App\Support;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

final class MonthlyBloomProgress
{
 public static function forStudent(User $student, CarbonImmutable $month): array {
  $empty=['skills'=>[],'target_count'=>0,'rated_count'=>0,'achieved_count'=>0,'average'=>null,'session_count'=>0,'material_count'=>0];
  if(!$student->backend_student_id || !Schema::hasTable('report_card_app_lessonsession') || !Schema::hasTable('bloom_session_skills')) return $empty;
  $group=Schema::hasTable('report_card_app_student') ? DB::table('report_card_app_student')->where('id',$student->backend_student_id)->value('class_group_id') : null;
  $sessions=DB::table('report_card_app_lessonsession')->where('status','completed')
   ->whereBetween('tanggal',[$month->startOfMonth()->toDateString(),$month->endOfMonth()->min(CarbonImmutable::now(MonthlyParentRecap::TIMEZONE))->toDateString()])
   ->where(function($q)use($student,$group){$q->where(function($own)use($student){$own->where('student_id',$student->backend_student_id)->whereNull('class_group_id');});if($group)$q->orWhere('class_group_id',$group);})
   ->orderBy('tanggal')->get(['id','tanggal','topik'])->keyBy('id');
  $materials=Schema::hasTable('report_card_app_sessionlibrary') ? DB::table('report_card_app_sessionlibrary as sl')->join('report_card_app_libraryitem as m','m.id','=','sl.library_item_id')->whereIn('sl.session_id',$sessions->keys())->get(['sl.session_id','m.id','m.title']) : collect();
  $rows=DB::table('bloom_session_skills as l')->join('bloom_indicators as i','i.skill_key','=','l.skill_key')
   ->leftJoin('bloom_skill_assessments as a',function($join){$join->on('a.id','=','l.assessment_id')->on('a.student_id','=','l.student_id')->on('a.skill_key','=','l.skill_key');})
   ->where('l.student_id',$student->id)->whereIn('l.session_id',$sessions->keys())
   ->get(['l.session_id','l.basis','i.skill_key','i.title',Schema::hasColumn('bloom_indicators','title_en')?'i.title_en':DB::raw('NULL as title_en'),'i.cefr_level','i.bloom_level','i.area','a.id as assessment_id','a.score','a.assessed_on','a.evidence']);
  $skills=$rows->groupBy('skill_key')->map(function($links)use($sessions,$materials){
   $rated=$links->filter(fn($r)=>$r->assessment_id && $r->assessed_on<=today()->toDateString() && $r->score>=0 && $r->score<=100)->sortByDesc(fn($r)=>$r->assessed_on.sprintf('%020d',$r->assessment_id));
   $r=$rated->first() ?? $links->first();
   $source=$links->map(fn($l)=>['session_id'=>$l->session_id,'date'=>$sessions[$l->session_id]->tanggal,'title'=>$materials->where('session_id',$l->session_id)->pluck('title')->first() ?: $sessions[$l->session_id]->topik,'basis'=>$l->basis,'materials'=>$materials->where('session_id',$l->session_id)->pluck('title')->values()->all()])->unique('session_id')->values()->all();
   return ['key'=>$r->skill_key,'title'=>$r->title,'cefr'=>$r->cefr_level,'bloom'=>$r->bloom_level,'area'=>$r->area,'score'=>$rated->isEmpty()?null:(int)$r->score,'stars'=>$rated->isEmpty()?null:(float)$r->score/20,'assessed_on'=>$rated->isEmpty()?null:$r->assessed_on,'evidence'=>$rated->isEmpty()?null:$r->evidence,'sources'=>$source];
  })->sortByDesc(fn($s)=>$s['score']??-1)->values();
  $rated=$skills->whereNotNull('score');
  return ['skills'=>$skills->all(),'target_count'=>$skills->count(),'rated_count'=>$rated->count(),'achieved_count'=>$rated->filter(fn($s)=>$s['score']>=80)->count(),'average'=>$rated->isEmpty()?null:$rated->avg('stars'),'session_count'=>$sessions->count(),'material_count'=>$materials->pluck('id')->unique()->count()];
 }
}
