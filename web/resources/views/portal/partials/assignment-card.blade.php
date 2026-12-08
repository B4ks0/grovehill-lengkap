{{-- Satu kartu tugas. Dipakai daftar bulanan maupun bagian sesi live, supaya
     pemetaan jenis tugas ke ikon/warna/rute hanya ada di SATU tempat.
     $a         = tugasnya
     $sorotLive = true kalau ini sesi live yang sedang dibuka

     Namanya SENGAJA bukan $sorotLive: @include mewariskan seluruh variabel induk,
     dan halaman Tugas punya koleksi bernama $sesiLive. Kalau namanya sama,
     kartu tugas biasa ikut membaca koleksi itu — dan koleksi kosong pun tetap
     sebuah objek, yang di PHP selalu bernilai true. Akibatnya SEMUA kartu
     tertandai live. Karena itu diperiksa identik dengan true, bukan truthy. --}}
@php
    $sorotLive = ($sorotLive ?? false) === true;
    $submitted = $a->submissions->isNotEmpty();
    $scored = $a->submissions->first(fn ($s) => $s->score !== null);
    $meta = match ($a->type) {
        'paket'     => ['📦', 'Paket Tugas',  'var(--gh-mint)',      'var(--gh-green-dark)'],
        'quiz'      => ['🧩', 'Quiz',         'var(--gh-yellow-bg)', 'var(--gh-yellow-dark)'],
        'flashcard' => ['🃏', 'Flashcard',    'var(--gh-blue-bg)',   'var(--gh-blue-dark)'],
        'essay'     => ['📝', 'Menulis',      'var(--gh-cream)',     'var(--gh-body)'],
        'editorial' => ['✏️', 'Menulis',      'var(--gh-cream)',     'var(--gh-body)'],
        'audio'     => ['🎤', 'Speaking',     'var(--gh-cream)',     'var(--gh-body)'],
        'listening' => ['🎧', 'Listening',    'var(--gh-cream)',     'var(--gh-body)'],
        default     => ['📄', 'Tugas',        'var(--gh-cream)',     'var(--gh-body)'],
    };
    $routeName = match ($a->type) {
        'paket'     => 'portal.assignments.paket',
        'audio'     => 'portal.assignments.audio',
        'listening' => 'portal.assignments.listening',
        default     => 'portal.assignments.exam',
    };
    $openUrl = \Illuminate\Support\Facades\Route::has($routeName)
        ? route($routeName, $a)
        : route('portal.assignments.exam', $a);
    $count = null; $noun = '';
    if (in_array($a->type, ['paket', 'quiz', 'flashcard'])) {
        $decoded = json_decode($a->brief, true);
        if (is_array($decoded)) {
            // jangan hitung elemen sumber materi ({"sumber": [...]}) sbg soal/kartu
            $count = count(array_filter($decoded, fn ($e) => ! (is_array($e) && array_key_exists('sumber', $e))));
            $noun = $a->type === 'paket' ? 'tugas' : ($a->type === 'flashcard' ? 'kosakata' : 'soal');
        }
    }
@endphp
<a href="{{ $openUrl }}"
   class="gh-card flex items-center gap-3 p-3 transition hover:border-[var(--gh-green)] {{ $sorotLive ? 'gh-live-card' : '' }}">
    <span class="flex h-11 w-11 shrink-0 items-center justify-center rounded-[14px] text-xl"
          style="background:{{ $sorotLive ? '#FEE2E2' : $meta[2] }}">{{ $meta[0] }}</span>
    <span class="min-w-0 flex-1">
        <span class="flex flex-wrap items-center gap-2">
            @if ($sorotLive)
                <span class="gh-pill inline-flex items-center gap-1 px-2 py-0.5 text-[10px] font-black"
                      style="background:#DC2626;color:#fff">
                    <span class="gh-live-dot"></span>SEDANG BERLANGSUNG
                </span>
            @endif
            <span class="gh-pill inline-flex px-2 py-0.5 text-[10px] font-black"
                  style="background:{{ $meta[2] }};color:{{ $meta[3] }}">{{ $meta[1] }}</span>
            @if ($scored)
                <span class="gh-pill inline-flex bg-[var(--gh-mint)] px-2 py-0.5 text-[10px] font-black text-[color:var(--gh-green-dark)]">Dinilai · {{ $scored->score }} poin</span>
            @elseif ($submitted)
                <span class="gh-pill inline-flex bg-[var(--gh-mint)] px-2 py-0.5 text-[10px] font-black text-[color:var(--gh-green-dark)]">Selesai</span>
            @endif
        </span>
        <span class="mt-1 block truncate text-sm font-black text-[color:var(--gh-ink)]">{{ $a->title }}</span>
        @if ($count !== null)
            <span class="mt-0.5 block text-[11px] font-black uppercase text-[color:var(--gh-muted)]">{{ $count }} {{ $noun }}</span>
        @endif
    </span>
    <span class="shrink-0 text-xs font-black {{ $sorotLive ? 'text-[#DC2626]' : 'text-[color:var(--gh-green-dark)]' }}">{{ $submitted ? 'Lihat →' : 'Mulai →' }}</span>
</a>
