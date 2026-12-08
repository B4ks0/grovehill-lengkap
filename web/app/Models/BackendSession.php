<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class BackendSession extends Model
{
    protected $table = 'report_card_app_lessonsession';

    public $timestamps = false;

    protected $guarded = [];

    public function linkedMaterials(): BelongsToMany
    {
        return $this->belongsToMany(
            LibraryItem::class,
            'report_card_app_sessionlibrary',
            'session_id',
            'library_item_id'
        )->withPivot('sort_order')
            ->where('report_card_app_libraryitem.status', 'published')
            ->orderBy('report_card_app_sessionlibrary.sort_order');
    }

    /**
     * Materi tersimpan sebagai JSON blok editorial (heading/paragraph/quote/...).
     * Teks lama non-JSON dibungkus sebagai satu paragraf agar tetap tampil.
     */
    public function blocks(): array
    {
        $raw = trim((string) $this->materi);

        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        if (is_array($decoded) && array_is_list($decoded)) {
            foreach ($decoded as $block) {
                if (! is_array($block) || empty($block['type'])) {
                    return [['type' => 'paragraph', 'text' => $raw]];
                }
            }

            return $decoded;
        }

        return [['type' => 'paragraph', 'text' => $raw]];
    }
}
