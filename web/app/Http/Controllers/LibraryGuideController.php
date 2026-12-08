<?php
namespace App\Http\Controllers;
use App\Models\{LibraryItem,LibraryGuide,LibraryGuideProgress};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
final class LibraryGuideController
{
 private function guide(LibraryItem $item): LibraryGuide
 {
  abort_unless($item->kind==='artikel'&&$item->status==='published',404);
  $guide=LibraryGuide::where('library_item_id',$item->id)->where('status','published')->with('steps')->firstOrFail();
  abort_if($guide->steps->isEmpty(),404);
  return $guide;
 }
 private function state(LibraryGuide $guide,?LibraryGuideProgress $progress): array
 {
  $ids=$guide->steps->pluck('id')->map(fn($id)=>(string)$id)->all();$answers=$progress?->answers??[];
  $completed=array_values(array_filter(array_map('strval',$progress?->completed_step_ids??[]),fn($id)=>in_array($id,$ids,true)&&trim((string)($answers[$id]??''))!==''));
  $current=(string)($progress?->current_step_id??$ids[0]);if(!in_array($current,$ids,true))$current=$ids[0];
  return ['version'=>$progress?->version??0,'definition_version'=>$guide->revision,'answers'=>(object)array_intersect_key($answers,array_flip($ids)),'completed_step_ids'=>$completed,'current_step_id'=>$current,'updated_at'=>$progress?->updated_at?->toIso8601String()];
 }
 public function show(Request $request,LibraryItem $item)
 {
  $guide=$this->guide($item);$student=$request->user();
  $progress=LibraryGuideProgress::where('user_id',$student->id)->where('guide_id',$guide->id)->first();
  $query=['bahasa'=>grovehill_bahasa_pustaka()];
  if((int)$request->query('dari_sesi')>0 && \App\Models\LessonSession::where('user_id',$student->id)->where('session_number',(int)$request->query('dari_sesi'))->exists())$query['dari_sesi']=(int)$request->query('dari_sesi');
  if((int)$request->query('dari')>0 && LibraryItem::whereKey((int)$request->query('dari'))->where('status','published')->exists())$query['dari']=(int)$request->query('dari');
  $articleBackUrl=route('portal.library.show',array_merge(['item'=>$item->id],$query));
  return response()->view('portal.library-guide',['student'=>$student,'item'=>$item,'guide'=>$guide,'guideState'=>$this->state($guide,$progress),'language'=>grovehill_bahasa_pustaka(),'articleBackUrl'=>$articleBackUrl])->header('Cache-Control','private, no-store');
 }
 public function print(Request $request,LibraryItem $item)
 {
  $guide=$this->guide($item);
  $language=grovehill_bahasa_pustaka();
  $title=$language==='en'&&trim((string)$guide->title_en)!==''?$guide->title_en:$guide->title;
  return response()->view('portal.library-print',['item'=>$item,'printGuide'=>$guide,'printTitle'=>$title,'backUrl'=>route('portal.library.guide',['item'=>$item->id,'bahasa'=>$language]),'printArticles'=>collect([['item'=>$item,'address'=>route('portal.library.guide',['item'=>$item->id,'bahasa'=>$language])]]),'cetak'=>config('grovehill_info.cetak')])->header('Cache-Control','private, no-store');
 }
 public function save(Request $request,LibraryItem $item)
 {
  $guide=$this->guide($item);
  $data=$request->validate(['step_id'=>['required','integer'],'answer'=>['present','nullable','string','max:5000'],'completed'=>['required','boolean'],'current_step_id'=>['required','integer'],'version'=>['required','integer','min:0'],'definition_version'=>['required','integer','min:1']]);
  $ids=$guide->steps->pluck('id')->map(fn($id)=>(int)$id)->all();
  abort_unless(in_array((int)$data['step_id'],$ids,true)&&in_array((int)$data['current_step_id'],$ids,true),422,'Langkah tidak tersedia pada panduan ini.');
  $userId=$request->user()->id;$answer=(string)($data['answer']??'');
  if(preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u',$answer)||preg_match('/[^\S\n]{4,}|\n(?:[^\S\n]*\n){2,}/u',$answer)||substr_count($answer,"\n")>=50){
   return response()->json(['message'=>'Gunakan maksimal 50 baris, satu baris kosong, dan tiga spasi beruntun. / Use at most 50 lines, one blank line, and three consecutive spaces.'],422);
  }
  if($data['completed']&&trim($answer)==='')return response()->json(['message'=>'Isi jawaban sebelum menyelesaikan langkah.'],422);
  return DB::transaction(function()use($guide,$data,$userId,$answer){
   // Lock the definition as well so an instructor edit cannot race with a save.
   $definition=LibraryGuide::whereKey($guide->id)->lockForUpdate()->firstOrFail();
   $progress=LibraryGuideProgress::where('user_id',$userId)->where('guide_id',$guide->id)->lockForUpdate()->first();
   if($definition->revision!==(int)$data['definition_version']||$definition->status!=='published')return response()->json(['error'=>'definition_changed','message'=>'Panduan diperbarui. Muat ulang untuk melanjutkan.','state'=>$this->state($guide,$progress)],409);
   if(($progress?->version??0)!==(int)$data['version'])return response()->json(['error'=>'conflict','message'=>'Ada perubahan dari tab atau perangkat lain.','state'=>$this->state($guide,$progress)],409);
   if(!$progress)$progress=new LibraryGuideProgress(['user_id'=>$userId,'guide_id'=>$guide->id,'answers'=>[],'completed_step_ids'=>[],'version'=>0]);
   $key=(string)$data['step_id'];$answers=$progress->answers??[];$answers[$key]=$answer;$progress->answers=$answers;
   $completed=array_values(array_diff(array_map('strval',$progress->completed_step_ids??[]),[$key]));if($data['completed'])$completed[]=$key;
   $progress->completed_step_ids=$completed;$progress->current_step_id=$data['current_step_id'];$progress->version++;$progress->save();
   return response()->json(['state'=>$this->state($guide,$progress)])->header('Cache-Control','private, no-store');
  });
 }
}
