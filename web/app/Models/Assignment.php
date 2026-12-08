<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

class Assignment extends Model
{
    protected $table = 'v_assignments';
    public $timestamps = false;
    protected $guarded = [];

    /**
     * Tugas milik-kelompok (class group) muncul sebagai SATU id dengan BANYAK baris
     * di v_assignments — satu per anggota (assigned_user_id berbeda). Route binding
     * default (find by id) bisa mengembalikan baris anggota lain sehingga guard
     * `assigned_user_id === auth id` gagal. Maka: saat resolve, pilih baris milik
     * user yang login. (Tugas privat/per-murid hanya punya 1 baris → tak terpengaruh.)
     */
    public function resolveRouteBinding($value, $field = null)
    {
        $query = $this->newQuery()->where($field ?? $this->getRouteKeyName(), $value);
        if ($uid = optional(Auth::user())->id) {
            $query->where('assigned_user_id', $uid);
        }
        return $query->first();
    }

    protected function casts(): array
    {
        return [
            'due_on'         => 'date',
            'unlock_on'      => 'date',
            'published_at'   => 'datetime',
            'is_live'        => 'boolean',
            'live_opened_at' => 'datetime',
            'live_closed_at' => 'datetime',
        ];
    }

    /*
     |--------------------------------------------------------------------------
     | Aturan tayang
     |--------------------------------------------------------------------------
     | Dua jalur yang sengaja dipisah, supaya menambah Live Assignment tidak
     | menyentuh perilaku tugas yang sudah berjalan sama sekali.
     |
     |   Tugas biasa : status published DAN masih di dalam jendela publikasi.
     |                 Ditentukan tanggal, persis seperti sebelumnya.
     |   Tugas live  : satu saklar saja — live_state = 'open'. Tanggal tidak
     |                 dilihat, dan status tidak perlu diatur guru, supaya
     |                 tidak ada dua tombol yang harus diingat.
     |
     | Sasaran tugas TIDAK diatur di sini: v_assignments yang menyebarkannya —
     | tugas privat ke satu murid, tugas kelompok ke seluruh anggotanya.
     */
    public function scopeBiasaAktif($query)
    {
        return $query->where('is_live', 0)
            ->where('status', 'published')
            ->whereRaw('DATE_ADD(published_at, INTERVAL publication_days DAY) >= NOW()');
    }

    public function scopeLiveTerbuka($query)
    {
        return $query->where('is_live', 1)->where('live_state', 'open');
    }

    /**
     * Jawaban yang boleh dilihat murid: yang belum dikunci.
     *
     * Sesi live yang sudah ditutup mengisi locked_at pada seluruh barisnya.
     * Sesudah itu murid tidak boleh membacanya lagi dalam bentuk apa pun —
     * itu memang inti permintaan fitur ini, jadi penyaringnya ditaruh di sini
     * supaya tidak ada pemanggil yang lupa memasangnya.
     */
    /**
     * Boleh dibuka dan dikerjakan murid saat ini?
     *
     * Tugas biasa selalu boleh (aturan lama tidak berubah). Tugas live hanya
     * boleh selama sesinya dibuka — begitu guru menutup, halamannya ikut
     * tertutup walaupun murid menyimpan tautannya.
     */
    public function bolehDikerjakan(): bool
    {
        return ! $this->is_live || $this->live_state === 'open';
    }

    public function scopeDenganJawabanMurid($query, $muridId, bool $hanyaTerkumpul = true)
    {
        return $query->with(['submissions' => function ($q) use ($muridId, $hanyaTerkumpul) {
            $q->where('user_id', $muridId)->whereNull('locked_at');
            if ($hanyaTerkumpul) {
                $q->whereNotNull('submitted_at');
            }
        }]);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(Submission::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function assignedUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_user_id');
    }
}
