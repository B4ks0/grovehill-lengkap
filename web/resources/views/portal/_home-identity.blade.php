<style>
.gh-home-student-identity{min-width:0;color:var(--gh-ink)}
.gh-home-student-identity h1{margin:0;font-size:18px;font-weight:800;line-height:1.3;overflow-wrap:anywhere}
.gh-home-student-meta{display:flex;flex-wrap:wrap;align-items:center;gap:3px 10px;margin-top:3px;font-size:12px;line-height:1.5;color:var(--gh-muted)}
.gh-home-student-meta>span{overflow-wrap:anywhere;min-width:0}
.gh-home-student-identity .gh-home-average-stars{margin-top:0!important;font-size:12px!important}
</style>
<div class="gh-home-student-identity">
    <h1 class="gh-student-full-name">{{ $student->name }}</h1>
    <div class="gh-home-student-meta">
        @if ($student->english_level)<span>Level {{ $student->english_level }}</span>@endif
        @if ($student->instructor_name)<span>{{ $student->instructor_name }}</span>@endif
        @if (strtolower($student->program ?? '') === 'classroom' && $student->package)<span>{{ $student->package }}</span>@endif
        @include('portal._average-stars')
    </div>
</div>
