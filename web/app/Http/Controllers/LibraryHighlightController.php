<?php
namespace App\Http\Controllers;

use App\Models\LibraryItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class LibraryHighlightController
{
    private function language(Request $request, LibraryItem $item): string
    {
        abort_unless($item->kind === 'artikel' && $item->status === 'published', 404);
        $user = $request->user();
        abort_if($user && $user->role === 'student' && $user->getAttribute('is_active') !== null && (int) $user->getAttribute('is_active') === 0, 403, 'Akun LMS sedang tidak aktif.');
        return $request->validate(['language' => ['required', 'in:id,en']])['language'];
    }

    private function state(?object $row): array
    {
        return ['version' => (int) ($row->version ?? 0), 'highlights' => $row ? json_decode($row->highlights, true, 512, JSON_THROW_ON_ERROR) : []];
    }

    public function index(Request $request, LibraryItem $item)
    {
        $language = $this->language($request, $item);
        $row = DB::table('library_article_highlights')->where('user_id', $request->user()->id)
            ->where('library_item_id', $item->id)->where('language', $language)->first();
        return response()->json(['state' => $this->state($row)])->header('Cache-Control', 'private, no-store');
    }

    public function save(Request $request, LibraryItem $item)
    {
        // Middleware Laravel merapikan spasi input. Sorotan perlu teks dan konteks persis dari artikel.
        if ($request->isJson()) {
            try { $raw = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR); }
            catch (\JsonException $e) { abort(400, 'Data sorotan tidak dapat dibaca.'); }
            if (is_array($raw) && array_key_exists('highlights', $raw)) $request->merge(['highlights' => $raw['highlights']]);
        }
        $language = $this->language($request, $item);
        $data = $request->validate([
            'version' => ['required', 'integer', 'min:0'],
            'highlights' => ['present', 'array', 'max:500'],
            'highlights.*' => ['required', 'array:id,start,end,quote,prefix,suffix,color'],
            'highlights.*.id' => ['required', 'uuid', 'distinct'],
            'highlights.*.start' => ['required', 'integer', 'min:0', 'max:1000000'],
            'highlights.*.end' => ['required', 'integer', 'min:1', 'max:1000000'],
            'highlights.*.quote' => ['required', 'string', 'max:5000'],
            'highlights.*.prefix' => ['present', 'nullable', 'string', 'max:80'],
            'highlights.*.suffix' => ['present', 'nullable', 'string', 'max:80'],
            'highlights.*.color' => ['required', 'in:yellow,green,blue,pink,purple'],
        ]);
        $highlights = [];
        foreach ($data['highlights'] as $i => $mark) {
            // Offset peramban memakai unit UTF-16. Jangan izinkan rentang rusak atau teks kontrol.
            $length = strlen(mb_convert_encoding($mark['quote'], 'UTF-16LE', 'UTF-8')) / 2;
            if ($mark['end'] - $mark['start'] !== (int) $length || trim($mark['quote']) === '' || preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', $mark['quote'])) {
                throw ValidationException::withMessages(["highlights.$i.quote" => 'Teks sorotan tidak valid. Pilih ulang teks artikel.']);
            }
            $highlights[] = ['id' => $mark['id'], 'start' => (int) $mark['start'], 'end' => (int) $mark['end'], 'quote' => $mark['quote'], 'prefix' => (string) ($mark['prefix'] ?? ''), 'suffix' => (string) ($mark['suffix'] ?? ''), 'color' => $mark['color']];
        }
        $userId = $request->user()->id;
        return DB::transaction(function () use ($item, $language, $data, $highlights, $userId) {
            // Mengunci pemilik juga menutup balapan saat dua perangkat membuat catatan pertama.
            DB::table('users')->where('id', $userId)->lockForUpdate()->first();
            $scope = DB::table('library_article_highlights')->where('user_id', $userId)->where('library_item_id', $item->id)->where('language', $language);
            $row = (clone $scope)->lockForUpdate()->first();
            if ((int) ($row->version ?? 0) !== (int) $data['version']) {
                return response()->json(['error' => 'conflict', 'state' => $this->state($row)], 409)->header('Cache-Control', 'private, no-store');
            }
            $attributes = ['highlights' => json_encode($highlights, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR), 'version' => (int) $data['version'] + 1, 'updated_at' => now('UTC')];
            if ($row) $scope->update($attributes);
            else DB::table('library_article_highlights')->insert($attributes + ['user_id' => $userId, 'library_item_id' => $item->id, 'language' => $language, 'created_at' => now('UTC')]);
            return response()->json(['state' => ['version' => $attributes['version'], 'highlights' => $highlights]])->header('Cache-Control', 'private, no-store');
        });
    }
}
