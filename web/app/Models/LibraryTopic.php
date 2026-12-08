<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Topik di dalam satu rak Perpustakaan (mis. Grammar > Tenses).
 *
 * Berdiri sendiri, BUKAN turunan dari isi: sebuah topik boleh belum punya
 * satu pun artikel dan tetap tampil di submenu. Urutannya ditentukan guru
 * lewat category_order (urutan rak) dan sort_order (urutan topik di rak itu).
 */
class LibraryTopic extends Model
{
    protected $table = 'report_card_app_librarytopic';

    public $timestamps = false;

    protected $guarded = [];

    protected $casts = [
        'category_order' => 'integer',
        'sort_order'     => 'integer',
    ];
}
