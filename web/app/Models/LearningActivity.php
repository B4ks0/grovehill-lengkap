<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable([
    'category', 'level', 'title', 'summary', 'instructions',
    'estimated_minutes', 'questions', 'is_published', 'sort_order',
])]
class LearningActivity extends Model
{
    protected function casts(): array
    {
        return [
            'questions' => 'array',
            'is_published' => 'boolean',
            'estimated_minutes' => 'integer',
            'sort_order' => 'integer',
        ];
    }

}
