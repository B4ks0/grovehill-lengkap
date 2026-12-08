@php
    $taskType = $type ?? ($assignment->type ?? 'editorial');
    [$ruleTitle, $ruleText] = match ($taskType) {
        'audio' => [
            'Aturan speaking',
            'Jawab spontan dan percaya diri. Jangan baca teks, menghafal, atau pakai AI sebagai naskah.',
        ],
        'listening' => [
            'Aturan listening',
            'Dengarkan dulu, lalu jawab dari pemahamanmu. Jangan pakai transkrip, subtitle, atau AI.',
        ],
        'essay' => [
            'Aturan essay',
            'Pakai kata-katamu sendiri. AI/web boleh untuk belajar, bukan untuk disalin.',
        ],
        'quiz' => [
            'Aturan quiz',
            'Kerjakan sendiri tanpa AI atau bantuan teman. Pilih sesuai pemahamanmu sekarang.',
        ],
        'flashcard' => [
            'Aturan flashcard',
            'Cocokkan dari ingatan sendiri. Jangan buka kamus/AI saat bermain; salah itu data belajar.',
        ],
        default => [
            'Aturan jawaban',
            'Tulis dari pengalamanmu sendiri. AI boleh membantu belajar, bukan menggantikan jawabanmu.',
        ],
    };
@endphp

<div class="rounded-[14px] border border-amber-200 bg-amber-50 px-3 py-2 text-xs leading-5 text-amber-900">
    <p class="font-black">{{ $ruleTitle }}</p>
    <p class="mt-0.5">{{ $ruleText }}</p>
</div>
