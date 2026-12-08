<?php
namespace App\Support;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Collection;

/** Kuota dan penagihan dibaca dari engine yang juga digunakan Django. */
class PackageBilling
{
    public static function refreshFor(User $student): void
    {
        if (!$student->backend_student_id) return;
        $source=DB::table('report_card_app_student')->where('id',$student->backend_student_id)->first();
        if (!$source) return;
        $group=$source->class_group_id?DB::table('report_card_app_classgroup')->where('id',$source->class_group_id)->first():null;
        $scope=DB::table('report_card_app_billingaccount')->where('enabled',1)->where(function($q)use($source,$group){
            $q->where('student_id',$source->id);
            if ($group && $group->billing_mode==='lembaga')$q->orWhere(fn($q)=>$q->whereNull('student_id')->where('class_group_id',$group->id));
        });
        $ids=$scope->pluck('id');
        // Data baru yang dimasukkan langsung ke database tetap mendapat pengaturan dari sesi sumber.
        if ($ids->isEmpty()) {
            $sessions=DB::table('report_card_app_lessonsession');
            if ($group)$sessions->where('class_group_id',$group->id)->whereDate('tanggal','>=',substr($source->created_at,0,10));
            else $sessions->whereNull('class_group_id')->where('student_id',$source->id);
            $first=$sessions->min('tanggal');
            if ($first && (!$group || $group->billing_mode!=='lembaga')) {
                $key='student:'.$source->id.':'.($group?'class:'.$group->id:'private');
                $last=DB::table('report_card_app_payment')->where('student_id',$source->id)->orderByDesc('tahun')->orderByDesc('id')->first();
                DB::table('report_card_app_billingaccount')->insertOrIgnore(['source_key'=>$key,'student_id'=>$source->id,'class_group_id'=>$group?->id,'label'=>$group?->name??'Privat','anchor_date'=>$first,'session_quota'=>$group?->meetings_per_month??8,'price'=>$group?->fee_per_student??($last->jumlah??0),'excused_limit'=>2,'enabled'=>1,'created_at'=>now('UTC'),'updated_at'=>now('UTC')]);
                $ids=DB::table('report_card_app_billingaccount')->where('source_key',$key)->where('enabled',1)->pluck('id');
            }
        }
        $today=now('Asia/Makassar')->toDateString();
        foreach($ids as $id)DB::transaction(fn()=>DB::statement('CALL gh_refresh_billing(?,?)',[$id,$today]));
    }

    public static function rowsFor(User $student): Collection
    {
        $source=DB::table('report_card_app_student')->where('id',$student->backend_student_id)->first();
        if (!$source)return collect();
        $packages=DB::table('report_card_app_billingpackage as bp')->join('report_card_app_billingaccount as a','a.id','=','bp.account_id')
            ->leftJoin('report_card_app_payment as p','p.billing_package_id','=','bp.id')
            ->where(function($q)use($source){$q->where('a.student_id',$source->id);if($source->class_group_id)$q->orWhere(fn($q)=>$q->whereNull('a.student_id')->where('a.class_group_id',$source->class_group_id));})
            ->where(fn($q)=>$q->whereIn('bp.state',['active','completed'])->orWhere('bp.is_free',1)->orWhere('p.jumlah_dibayar','>',0)->orWhere('p.status','lunas')->orWhere(fn($q)=>$q->whereNotNull('p.prepared_on')->where('bp.is_free',0)))
            ->get(['bp.*','bp.id as package_id','a.label as program_label','a.student_id as billed_student_id','a.partner_id as billed_partner_id','p.id as invoice_id','p.status as payment_status','p.jumlah as invoice_amount','p.jumlah_dibayar as paid_amount','p.prepared_on']);
        foreach($packages as $p){
            $p->reference=$p->invoice_id&&!$p->is_free?'INV-'.$p->invoice_id:'PKG-'.$p->id;
            $p->covered_by_partner=$p->billed_student_id===null && $p->billed_partner_id!==null;
            $p->amount=($p->is_free||$p->covered_by_partner)?0:(int)($p->invoice_amount??$p->price);
            $p->display_title='Paket '.$p->package_no;
            $p->period_label=$p->starts_on?\Carbon\Carbon::parse($p->starts_on)->locale('id')->translatedFormat('d M Y'):'Menunggu jadwal';
            $p->free_label=$p->covered_by_partner?'Dibiayai mitra':($p->is_free?'Gratis':($p->price<=0?'Biaya belum diatur':null));
            if (($p->prepared_on??null) && $p->state==='planned') $p->period_label='Tanggal penagihan belum ditentukan';
            $p->sort_date=$p->starts_on??'0000-01-01';
        }
        $legacy=\App\Models\StudentInvoice::where('user_id',$student->id)->whereNull('billing_package_id')->get();
        foreach($legacy as $i){$i->package_id=null;$i->invoice_id=$i->id;$i->reference=$i->invoice_number;$i->display_title='Riwayat';$i->period_label=$i->period_month.' '.$i->period_year;$i->sort_date=$i->issued_on?->format('Y-m-d')??'0000-01-01';$i->free_label=null;$i->covered_by_partner=false;}
        return $packages->concat($legacy)->sortByDesc('sort_date')->values();
    }

    public static function packageFor(User $student,int $id): object
    {
        $row=self::rowsFor($student)->first(fn($row)=>(int)($row->package_id??0)===$id);
        abort_unless($row,404);
        return $row;
    }
}
