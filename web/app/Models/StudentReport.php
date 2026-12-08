<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentReport extends Model
{
    protected $table = 'v_student_reports';
    public $timestamps = false;
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'score_summary' => 'array',
            'can_do' => 'array',
            'published_on' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function course(): BelongsTo
    {
        return $this->belongsTo(Course::class);
    }
}
