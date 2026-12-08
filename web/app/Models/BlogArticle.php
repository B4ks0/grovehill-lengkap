<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class BlogArticle extends Model
{
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'is_featured' => 'boolean'];
    }

    public const CATEGORIES = [
        'karier' => ['id' => 'Karier & peluang', 'en' => 'Careers & opportunities'],
        'pendidikan' => ['id' => 'Pendidikan', 'en' => 'Education'],
        'belajar' => ['id' => 'Strategi belajar', 'en' => 'Learning strategies'],
    ];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published')->whereNotNull('published_at')->where('published_at', '<=', now());
    }

    public function sources(): HasMany
    {
        return $this->hasMany(BlogArticleSource::class, 'article_id')->orderBy('sort_order')->orderBy('id');
    }

    public function hasEnglish(): bool
    {
        return filled($this->title_en) && filled($this->summary_en) && filled($this->body_en);
    }

    public function text(string $field): string
    {
        return (string) (app()->getLocale() === 'en' && filled($this->getAttribute($field.'_en')) ? $this->getAttribute($field.'_en') : $this->getAttribute($field));
    }

    public function readingMinutes(): int
    {
        return max(1, (int) ceil(str_word_count(strip_tags($this->text('body'))) / 200));
    }

    public function renderedBody(): string
    {
        return Str::markdown($this->text('body'), ['html_input' => 'strip', 'allow_unsafe_links' => false, 'max_nesting_level' => 20]);
    }

    public function categoryLabel(): string
    {
        return self::CATEGORIES[$this->category][app()->getLocale()] ?? $this->category;
    }
}
