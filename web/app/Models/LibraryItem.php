<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LibraryItem extends Model
{
    protected $table = 'report_card_app_libraryitem';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'published_at' => 'datetime',
        'is_featured'  => 'boolean',
    ];

    /**
     * Untuk kind 'artikel': body tersimpan sbg JSON blok editorial (sama seperti materi).
     * Teks non-JSON dibungkus jadi satu paragraf agar tetap tampil.
     */
    public function blocks(): array
    {
        return $this->uraiBlok($this->body);
    }

    /* ==================== DWIBAHASA ====================
     * body      = versi Indonesia
     * body_en   = versi Inggris
     * lang_asal = bahasa asli tulisan ini ('id' atau 'en')
     *
     * 24 artikel memang DITULIS dalam bahasa Inggris, jadi untuk artikel itu
     * justru versi Indonesianya yang belum ada. Karena itu ketersediaan tiap
     * bahasa diperiksa terpisah, bukan diasumsikan Indonesia selalu ada.
     */

    /** Apakah artikel ini benar-benar tersedia dalam bahasa yang diminta. */
    public function bahasaTersedia(string $bahasa): bool
    {
        if ($bahasa === 'en') {
            return trim((string) $this->body_en) !== '';
        }

        // Versi Indonesia dianggap ada kalau tulisan aslinya memang Indonesia.
        return (string) ($this->lang_asal ?: 'id') !== 'en';
    }

    /** Judul dalam bahasa diminta; jatuh ke judul asli kalau belum ada. */
    public function judulBahasa(string $bahasa): string
    {
        if ($bahasa === 'en' && trim((string) $this->title_en) !== '') {
            return (string) $this->title_en;
        }

        return (string) $this->title;
    }

    /** Ringkasan dalam bahasa diminta; jatuh ke ringkasan asli kalau belum ada. */
    public function ringkasBahasa(string $bahasa): string
    {
        if ($bahasa === 'en' && trim((string) $this->summary_en) !== '') {
            return (string) $this->summary_en;
        }

        return (string) $this->summary;
    }

    /** Blok isi dalam bahasa diminta; jatuh ke isi asli kalau belum ada. */
    public function blokBahasa(string $bahasa): array
    {
        if ($bahasa === 'en' && trim((string) $this->body_en) !== '') {
            return $this->uraiBlok($this->body_en);
        }

        return $this->uraiBlok($this->body);
    }

    /**
     * Untuk kind 'artikel': isi tersimpan sbg JSON blok editorial (sama seperti
     * materi). Teks non-JSON dibungkus jadi satu paragraf agar tetap tampil.
     */
    private function uraiBlok($mentah): array
    {
        $raw = trim((string) $mentah);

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

    /** URL embed YouTube kalau media_url tautan YouTube; selain itu null. */
    public function youtubeEmbed(): ?string
    {
        $url = trim((string) $this->media_url);
        if ($url === '') {
            return null;
        }
        if (preg_match('~youtu\.be/([A-Za-z0-9_-]{6,})~', $url, $m)
            || preg_match('~[?&]v=([A-Za-z0-9_-]{6,})~', $url, $m)
            || preg_match('~youtube\.com/embed/([A-Za-z0-9_-]{6,})~', $url, $m)
            || preg_match('~youtube\.com/shorts/([A-Za-z0-9_-]{6,})~', $url, $m)) {
            return 'https://www.youtube.com/embed/'.$m[1];
        }
        return null;
    }
}
