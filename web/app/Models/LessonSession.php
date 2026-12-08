<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class LessonSession extends Model
{
    protected $table = 'v_lesson_sessions';
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }

    public function lesson(): BelongsTo
    {
        return $this->belongsTo(Lesson::class);
    }

    public function libraryItems(): BelongsToMany
    {
        return $this->belongsToMany(
            LibraryItem::class,
            'report_card_app_sessionlibrary',
            'session_id',
            'library_item_id'
        )->where('report_card_app_libraryitem.status', 'published');
    }
}
