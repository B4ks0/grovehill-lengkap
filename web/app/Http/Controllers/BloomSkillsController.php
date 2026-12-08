<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\BloomCatalog;
use App\Support\BloomCurriculum;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class BloomSkillsController extends Controller
{
    private function latestFor(User $student)
    {
        return DB::table('bloom_skill_assessments')
            ->where('student_id',$student->id)
            ->whereDate('assessed_on','<=',today())
            ->orderByDesc('assessed_on')->orderByDesc('id')->get()
            ->unique('skill_key')->keyBy('skill_key');
    }

    private function selectedCefr(Request $request, ?User $student): string
    {
        $requested = $request->query('cefr');
        if (in_array($requested, BloomCurriculum::CEFR, true)) return $requested;
        $current = strtoupper(trim((string) ($student?->english_level ?? '')));
        return in_array($current, BloomCurriculum::CEFR, true) ? $current : 'A1';
    }

    private function catalogFor(User $student, string $cefr, string $language = 'en'): array
    {
        $latest = $this->latestFor($student);
        $catalog = BloomCatalog::all($language);
        $skills = $catalog->where('cefr',$cefr)->values()->map(function (array $skill) use ($latest) {
            $assessment = $latest->get($skill['key']);
            return $skill + ['assessment'=>$assessment,
                'score'=>$assessment ? (int) $assessment->score : null,
                'status'=>BloomCatalog::status($assessment ? (int) $assessment->score : null)];
        });
        $assessed = $skills->filter(fn ($skill)=>$skill['score'] !== null);
        $counts = $catalog->countBy('cefr');
        return compact('skills','assessed','cefr','counts') + ['groups'=>$skills->groupBy('level')];
    }

    private function skillLanguage(Request $request): string
    {
        if (! $request->routeIs('parent.bloom*')) return 'en';
        $choice = $request->query('lang');
        if (in_array($choice, ['id','en'], true)) $request->session()->put('parent_bloom_language', $choice);
        return $request->session()->get('parent_bloom_language', 'id') === 'en' ? 'en' : 'id';
    }

    public function student(Request $request)
    {
        $student = Auth::user();
        if (! $student) return redirect()->route('login');
        abort_unless($student->role === 'student',403);
        $bloomRoute = $request->routeIs('parent.bloom*') ? 'parent.bloom' : 'portal.bloom';
        $cefr = $this->selectedCefr($request,$student);
        $bloomLanguage = $this->skillLanguage($request);
        $data = $this->catalogFor($student,$cefr,$bloomLanguage);
        $availableTopics = $data['skills']->pluck('topics')->flatten()->unique()->sort()->values();
        $filters = [
            'q' => is_string($request->query('q')) ? Str::limit(trim($request->query('q')),80,'') : '',
            'bloom' => is_string($request->query('bloom')) && isset(BloomCatalog::LEVELS[$request->query('bloom')]) ? $request->query('bloom') : '',
            'area' => is_string($request->query('area')) && isset(BloomCatalog::AREAS[$request->query('area')]) ? $request->query('area') : '',
            'topic' => is_string($request->query('topic')) && $availableTopics->contains($request->query('topic')) ? $request->query('topic') : '',
            'status' => in_array($request->query('status'),['none','progress','achieved'],true) ? $request->query('status') : '',
        ];
        $matching = $data['skills']->filter(function ($skill) use ($filters) {
            if ($filters['bloom'] && $skill['level'] !== $filters['bloom']) return false;
            if ($filters['area'] && $skill['area'] !== $filters['area']) return false;
            if ($filters['topic'] && ! in_array($filters['topic'],$skill['topics'] ?? [],true)) return false;
            if ($filters['status'] && ($skill['score'] === null ? 'none' : ($skill['score'] >= 75 ? 'achieved' : 'progress')) !== $filters['status']) return false;
            return ! $filters['q'] || Str::contains(Str::lower($skill['title'].' '.$skill['description'].' '.implode(' ',$skill['topics'] ?? [])),Str::lower($filters['q']));
        })->values();
        $perPage = 12;
        $lastPage = max(1,(int) ceil($matching->count()/$perPage));
        $page = min($lastPage,max(1,(int) $request->query('page',1)));
        $paginated = new LengthAwarePaginator($matching->forPage($page,$perPage)->values(),$matching->count(),$perPage,$page,[
            'path'=>route($bloomRoute),'query'=>$request->except('page') + ($request->routeIs('parent.bloom*') ? ['lang'=>$bloomLanguage] : []),
        ]);
        return response()->view('portal.bloom-skills', $data + ['bloomLanguage'=>$bloomLanguage,'bloomRoute'=>$bloomRoute,'student'=>$student,'filters'=>$filters,'paginated'=>$paginated,'availableTopics'=>$availableTopics])
            ->header('Cache-Control','private, no-store');
    }

    public function studentDetail(Request $request, string $key)
    {
        $student = Auth::user();
        if (! $student) return redirect()->route('login');
        abort_unless($student->role === 'student',403);
        $bloomLanguage = $this->skillLanguage($request);
        $skill = BloomCatalog::find($key,$bloomLanguage);
        abort_unless($skill,404);
        $assessment = $this->latestFor($student)->get($key);
        $score = $assessment ? (int) $assessment->score : null;
        $bloomRoute = $request->routeIs('parent.bloom*') ? 'parent.bloom' : 'portal.bloom';
        $back = route($bloomRoute,array_filter([
            'lang'=>$request->routeIs('parent.bloom*') ? $bloomLanguage : null,'cefr'=>$skill['cefr'],'page'=>$request->query('page'),'q'=>$request->query('q'),
            'bloom'=>$request->query('bloom'),'area'=>$request->query('area'),'topic'=>$request->query('topic'),'status'=>$request->query('status'),
        ],fn ($value)=>is_string($value) || is_int($value)));
        return response()->view('portal.bloom-skill-detail',compact('student','skill','assessment','score','back') + [
            'bloomLanguage'=>$bloomLanguage,'bloomRoute'=>$bloomRoute,'status'=>BloomCatalog::status($score),
        ])->header('Cache-Control','private, no-store');
    }

    public function admin(Request $request)
    {
        if (! Auth::check()) return redirect()->route('login');
        abort_unless(grovehill_is_staff(),403);
        $students = User::where('role','student')->orderBy('name')->get(['id','name','nickname','email']);
        $studentId = $request->query('student', $students->first()?->id);
        $student = $studentId ? User::where('role','student')->findOrFail($studentId) : null;
        $history = $student ? DB::table('bloom_skill_assessments as a')
            ->leftJoin('users as assessor','assessor.id','=','a.assessor_id')
            ->where('a.student_id',$student->id)->orderByDesc('a.assessed_on')->orderByDesc('a.id')
            ->limit(30)->get(['a.*','assessor.name as assessor_name']) : collect();
        $cefr = $this->selectedCefr($request,$student);
        $all = BloomCatalog::all();
        $catalog = $all->where('cefr',$cefr)->values();
        return view('admin.bloom-skills', [
            'students'=>$students,'student'=>$student,'history'=>$history,'catalog'=>$catalog,
            'latest'=>$student ? $this->latestFor($student) : collect(),'cefr'=>$cefr,
            'counts'=>$all->countBy('cefr'),'catalogByKey'=>$all->keyBy('key'),
        ]);
    }

    public function store(Request $request)
    {
        if (! Auth::check()) return redirect()->route('login');
        abort_unless(grovehill_is_staff(),403);
        $catalog = BloomCatalog::all();
        $data=$request->validate([
            'student_id'=>['required','integer','exists:users,id'],
            'skill_key'=>['required','string',Rule::in($catalog->pluck('key')->all())],
            'stars'=>['required','integer','between:1,5'],
            'assessed_on'=>['required','date','before_or_equal:today'],
            'evidence'=>['nullable','string','max:2000'],
            'note'=>['nullable','string','max:2000'],
        ]);
        $student=User::where('role','student')->findOrFail($data['student_id']);
        DB::table('bloom_skill_assessments')->insert([
            'student_id'=>$student->id,'assessor_id'=>Auth::id(),
            'skill_key'=>$data['skill_key'],'score'=>(int)$data['stars'] * 20,
            'assessed_on'=>$data['assessed_on'],'evidence'=>trim((string) ($data['evidence'] ?? '')),
            'note'=>isset($data['note']) ? trim($data['note']) : null,
            'created_at'=>now(),'updated_at'=>now(),
        ]);
        return redirect()->route('admin.bloom',['student'=>$student->id,'cefr'=>$catalog->firstWhere('key',$data['skill_key'])['cefr']])
            ->with('status','Rating saved. Earlier ratings stay in the history.');
    }
}
