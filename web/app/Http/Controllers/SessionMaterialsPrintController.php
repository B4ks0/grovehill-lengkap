<?php
namespace App\Http\Controllers;
use App\Models\LessonSession;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
final class SessionMaterialsPrintController
{
 public function __invoke(Request $request)
 {
  grovehill_sync_backend();
  $student=$request->user();
  if(!$student)return redirect()->route('login');
  $request->validate(['month'=>['required','date_format:Y-m'],'bahasa'=>['nullable','in:id,en'],'session_ids'=>['sometimes','array','min:1','max:100'],'session_ids.*'=>['required','integer','distinct','min:1']]);
  $month=Carbon::createFromFormat('!Y-m',$request->query('month'))->startOfMonth();
  $sessions=LessonSession::query()->where('user_id',$student->id)->whereBetween('scheduled_at',[$month->copy()->startOfMonth(),$month->copy()->endOfMonth()])->orderBy('scheduled_at')->orderBy('id')->get();
  $sessionNumbers=$sessions->values()->mapWithKeys(fn($session,$index)=>[$session->id=>$index+1]);
  $selected=$request->query('session_ids');
  if($selected!==null){$ids=array_map('intval',$selected);abort_if(count(array_diff($ids,$sessions->pluck('id')->map(fn($id)=>(int)$id)->all()))>0,404);$sessions=$sessions->whereIn('id',$ids)->values();}
  abort_if($sessions->isEmpty(),404,'Tidak ada sesi pada bulan yang dipilih.');
  $articles=collect();$seen=[];
  foreach($sessions as $session){
   $materials=$session->libraryItems()->withPivot('sort_order')->orderBy('report_card_app_sessionlibrary.sort_order')->orderBy('report_card_app_libraryitem.id')->get();
   foreach($materials as $item){
    if(isset($seen[$item->id])){$index=$seen[$item->id];$entry=$articles->get($index);$entry['meeting_numbers'][]=$sessionNumbers[$session->id];$entry['meeting_numbers']=array_values(array_unique($entry['meeting_numbers']));$articles->put($index,$entry);continue;}
    $seen[$item->id]=$articles->count();
    $articles->push(['item'=>$item,'meeting_numbers'=>[$sessionNumbers[$session->id]],'label'=>$student->name.' · '.$month->copy()->locale('id')->translatedFormat('F Y').' · '.$session->scheduled_at->format('d M Y'),'qr'=>null,'address'=>url('/portal/perpustakaan/'.$item->id)]);
   }
  }
  abort_if($articles->isEmpty(),422,'Sesi yang dipilih belum memiliki materi Pustaka untuk dicetak.');
  return response()->view('portal.library-print',['printArticles'=>$articles,'printTitle'=>'Materi '.$student->name.' — '.$month->copy()->locale('id')->translatedFormat('F Y'),'backUrl'=>route('portal.sessions',['month'=>$month->format('Y-m')]),'cetak'=>config('grovehill_info.cetak')])->header('Cache-Control','private, no-store');
 }
}
