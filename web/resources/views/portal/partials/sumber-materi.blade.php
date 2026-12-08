{{--
    Kartu "Sumber materi untuk review".
    Sumber dibaca dari brief tugas ($assignment->brief), mendukung 2 format:
      1) Marker teks   : [[sumber|N|Label]]  (dipakai essay / editorial / audio — brief teks biasa)
      2) Elemen JSON   : {"sumber": [[N, "Label"], ...]}  (dipakai quiz / flashcard — brief array JSON)
    N = nomor pertemuan (session_number) -> link ke /portal/sessions/N (halaman Materi).
    Host blade cukup: @include('portal.partials.sumber-materi')
--}}
@php
    $__ghRaw = $assignment->brief ?? '';
    $__ghSumber = [];

    // (1) marker teks: [[sumber|N|Label]] — bisa lebih dari satu
    if (preg_match_all('/\[\[\s*sumber\s*\|\s*(\d+)\s*\|\s*([^\]]+?)\s*\]\]/u', $__ghRaw, $__ghM, PREG_SET_ORDER)) {
        foreach ($__ghM as $__x) {
            $__ghSumber[] = ['n' => (int) $__x[1], 'label' => trim($__x[2])];
        }
    }

    // (2) elemen JSON {"sumber": [[N,"Label"], ...]} di dalam array brief
    $__ghJson = json_decode($__ghRaw, true);
    if (is_array($__ghJson)) {
        foreach ($__ghJson as $__el) {
            if (is_array($__el) && isset($__el['sumber']) && is_array($__el['sumber'])) {
                foreach ($__el['sumber'] as $__s) {
                    if (is_array($__s) && count($__s) >= 2) {
                        $__ghSumber[] = ['n' => (int) $__s[0], 'label' => trim((string) $__s[1])];
                    }
                }
            }
        }
    }

    // buang duplikat & nomor tidak valid
    $__ghSeen = [];
    $__ghSumber = array_values(array_filter($__ghSumber, function ($s) use (&$__ghSeen) {
        if ($s['n'] <= 0 || isset($__ghSeen[$s['n']])) return false;
        $__ghSeen[$s['n']] = true;
        return true;
    }));
@endphp

@if (!empty($__ghSumber))
{{-- Ringkas: satu baris sitasi, menyatu di bawah teks tugas --}}
<p style="margin:6px 0 14px;font-size:12.5px;line-height:1.7;color:#64748b;">
    <span style="opacity:.7;">📎 Belum yakin? Lihat materi</span>
    @foreach ($__ghSumber as $__i => $__s)
        <a href="{{ route('portal.sessions.show', $__s['n']) }}" style="color:var(--gh-green-dark);font-weight:800;text-decoration:underline;text-underline-offset:2px;">{{ $__s['label'] }}</a>@if ($__i < count($__ghSumber) - 1)<span style="opacity:.5;"> · </span>@endif
    @endforeach
</p>
@endif
