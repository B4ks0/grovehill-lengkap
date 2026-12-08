<x-layouts.app title="Bloom Ratings - Grovehill LMS">
    <style>
        .ba-wrap{max-width:1060px;margin:auto;padding:24px 14px 110px;color:var(--gh-ink)}
        .ba-hero{border-radius:25px;background:var(--gh-blue-bg);padding:clamp(20px,4vw,35px)}
        .ba-hero h1{font:600 clamp(28px,4vw,42px) Fredoka,sans-serif;margin:6px 0 10px}.ba-hero p{color:var(--gh-body);font-size:13px;line-height:1.6;max-width:720px}
        .ba-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-top:20px}.ba-card{background:#fff;border:1px solid var(--gh-line);border-radius:20px;padding:20px}
        .ba-card h2{font:600 22px Fredoka,sans-serif;margin:0 0 15px}.ba-field{display:grid;gap:6px;margin:12px 0;font-size:12px;font-weight:900;color:var(--gh-body)}
        .ba-field input,.ba-field select,.ba-field textarea{width:100%;min-height:43px;border:1px solid var(--gh-line);border-radius:12px;padding:9px 12px;background:white;color:var(--gh-ink);font:700 13px Nunito,sans-serif}
        .ba-field textarea{min-height:94px;resize:vertical}.ba-save{background:var(--gh-green);color:#fff;border:0;border-radius:999px;padding:12px 23px;font:900 13px Nunito,sans-serif;cursor:pointer}
        .ba-help{font-size:12px;line-height:1.65;color:var(--gh-muted)}.ba-preview{border-radius:14px;background:var(--gh-mint);padding:14px;font-size:12px;color:var(--gh-green-dark);line-height:1.6}
        .ba-history{margin-top:20px}.ba-row{border-top:1px solid var(--gh-line);padding:12px 0}.ba-row strong{display:block;font-size:13px}.ba-row small{color:var(--gh-muted)}.ba-row p{font-size:12px;line-height:1.5;color:var(--gh-body);margin:6px 0}
        .ba-errors{border-radius:14px;background:#fff0ee;color:#ad4136;padding:14px;margin-top:15px;font-size:13px}
        .ba-levels{display:flex;gap:8px;overflow-x:auto;margin-top:18px;padding-bottom:6px}.ba-levels a{flex:none;padding:9px 13px;border:1px solid var(--gh-line);border-radius:12px;background:#fff;color:var(--gh-ink);font-size:12px;font-weight:900}.ba-levels a[aria-current=page]{background:var(--gh-green);color:#fff;border-color:var(--gh-green)}
        .ba-stars{display:inline-flex;flex-direction:row-reverse;gap:4px}.ba-stars input{position:absolute;opacity:0;width:1px;height:1px}.ba-stars label{font-size:42px;line-height:1;color:#d9dee3;cursor:pointer;transition:color .12s}.ba-stars input:checked~label,.ba-stars label:hover,.ba-stars label:hover~label{color:#f5b61e}.ba-stars input:focus-visible+label{outline:3px solid var(--gh-blue);border-radius:8px}
        .gh-bintang{color:#f5b61e;font-size:20px;line-height:1;letter-spacing:.06em;white-space:nowrap;vertical-align:-2px}.gh-bintang .redup{color:#d9dee3}
        @media(max-width:720px){.ba-grid{grid-template-columns:1fr}.ba-card{padding:16px}}
    </style>
    <main class="ba-wrap">
        <header class="ba-hero"><p class="gh-kicker">Instructor · Skills map</p><h1>Bloom ratings</h1><p>Rate one skill you have actually observed. Every new rating is saved as history; the student's LMS shows the latest rating for each skill.</p><a class="inline-block mt-3 text-sm font-black text-[color:var(--gh-green-dark)] underline" href="{{ route('admin') }}">← Instructor dashboard</a></header>
        @if(session('status'))<p class="ba-preview mt-4">{{ session('status') }}</p>@endif
        @if(isset($errors) && $errors->any())<div class="ba-errors"><strong>Please check:</strong><ul class="list-disc pl-5">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <nav class="ba-levels" aria-label="CEFR level">@foreach(\App\Support\BloomCurriculum::CEFR as $level)<a href="{{ route('admin.bloom',['student'=>$student?->id,'cefr'=>$level]) }}" @if($cefr===$level) aria-current="page" @endif>{{ $level }} · {{ $counts->get($level,0) }}</a>@endforeach</nav>
        <div class="ba-grid">
            <section class="ba-card">
                <h2>1. Choose a student</h2>
                <form method="GET" action="{{ route('admin.bloom') }}"><input type="hidden" name="cefr" value="{{ $cefr }}">
                    <label class="ba-field">Student<select name="student" onchange="this.form.submit()">@foreach($students as $item)<option value="{{ $item->id }}" @selected($student?->id === $item->id)>{{ $item->nickname ?: $item->name }} · {{ $item->email }}</option>@endforeach</select></label>
                    <noscript><button class="ba-save" type="submit">Open student</button></noscript>
                </form>
                @if($student)
                    <p class="ba-help">Selected: <strong>{{ $student->name }}</strong>. Level {{ $cefr }} has {{ $catalog->count() }} skills across six Bloom processes. The student page only shows ratings recorded by an instructor.</p>
                    <div class="ba-preview"><strong>Grovehill star scale</strong><br>★–★★ needs practice · ★★★ developing · ★★★★ achieved · ★★★★★ mastered. A rating is never automatic from pages read or exercises opened.</div>
                @else<p class="ba-help">No student accounts to rate yet.</p>@endif
            </section>
            @if($student)
            <section class="ba-card">
                <h2>2. Record a rating</h2>
                <form method="POST" action="{{ route('admin.bloom.store') }}">@csrf<input type="hidden" name="student_id" value="{{ $student->id }}">
                    <label class="ba-field">Skill<select name="skill_key" id="ba-skill" required>@foreach(\App\Support\BloomCatalog::LEVELS as $level=>$meta)<optgroup label="{{ $meta['label'] }}">@foreach($catalog->where('level',$level) as $skill)<option value="{{ $skill['key'] }}" @selected(old('skill_key')===$skill['key'])>{{ $skill['title'] }} · {{ \App\Support\BloomCatalog::AREAS[$skill['area']] }}</option>@endforeach</optgroup>@endforeach</select></label>
                    <div class="ba-preview" id="ba-criteria" aria-live="polite"></div>
                    <div class="ba-field">Tap a star<div class="ba-stars" role="radiogroup" aria-label="Rate this skill">@foreach([5,4,3,2,1] as $n)<input type="radio" id="ba-star-{{ $n }}" name="stars" value="{{ $n }}" required @checked((int) old('stars')===$n)><label for="ba-star-{{ $n }}" title="{{ $n }} {{ $n === 1 ? 'star' : 'stars' }}">★</label>@endforeach</div></div>
                    <label class="ba-field">Date rated<input type="date" name="assessed_on" max="{{ today()->toDateString() }}" value="{{ old('assessed_on',today()->toDateString()) }}" required></label>
                    <label class="ba-field">Evidence or observation (optional)<textarea name="evidence" maxlength="2000" placeholder="e.g. Summarised 3 main points from the reading, kept the meaning and used her own words.">{{ old('evidence') }}</textarea></label>
                    <label class="ba-field">Follow-up note (optional)<textarea name="note" maxlength="2000" placeholder="What still needs work, or the next step.">{{ old('note') }}</textarea></label>
                    <button type="submit" class="ba-save">Save rating</button>
                </form>
            </section>
            @endif
        </div>
        @if($student)
        <section class="ba-card ba-history"><h2>Riwayat {{ $student->nickname ?: $student->name }}</h2>
            @forelse($history as $entry)
                @php($skill=$catalogByKey->get($entry->skill_key))
                <article class="ba-row">@php($bintang=\App\Support\BloomCatalog::stars((int)$entry->score))<strong>{{ $skill['title'] ?? $entry->skill_key }} · <span class="gh-bintang" aria-label="{{ $bintang }} out of 5 stars">{{ str_repeat('★',$bintang) }}<span class="redup">{{ str_repeat('★',5-$bintang) }}</span></span> · {{ \App\Support\BloomCatalog::status((int)$entry->score) }}</strong><small>{{ \Carbon\Carbon::parse($entry->assessed_on)->locale('en')->translatedFormat('j M Y') }} · {{ $entry->assessor_name ?: 'Instructor' }}</small>@if(filled($entry->evidence))<p>{{ $entry->evidence }}</p>@endif @if($entry->note)<p>Note: {{ $entry->note }}</p>@endif</article>
            @empty<p class="ba-help">No Bloom ratings for this student yet.</p>@endforelse
        </section>
        @endif
    </main>
    <script>
    (()=>{const select=document.getElementById('ba-skill'), box=document.getElementById('ba-criteria');if(!select||!box)return;
        const catalog=@json($catalog->mapWithKeys(fn($skill)=>[$skill['key']=>['description'=>$skill['description'],'criteria'=>$skill['criteria'],'example'=>$skill['example'] ?? null]]));
        const show=()=>{const item=catalog[select.value];if(!item)return;box.replaceChildren();const intro=document.createElement('strong');intro.textContent=item.description;box.append(intro);const list=document.createElement('ol');list.style.paddingLeft='18px';item.criteria.forEach(value=>{const li=document.createElement('li');li.textContent=value;list.append(li)});box.append(list);if(item.example){const ex=document.createElement('p');ex.style.margin='6px 0 0';const t=document.createElement('strong');t.textContent='Example: ';ex.append(t,document.createTextNode(item.example));box.append(ex)}};
        select.addEventListener('change',show);show();
    })();
    </script>
</x-layouts.app>
