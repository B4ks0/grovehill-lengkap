<?php
namespace App\Support;
use App\Models\LibraryItem;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class LibrarySearch
{
    public function find(string $search): LengthAwarePaginator
    {
        $literal = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
        $pattern = '%'.$literal.'%';
        return LibraryItem::query()->where('status', 'published')
            ->where(function ($query) use ($pattern) {
                foreach (['title', 'title_en', 'summary', 'summary_en', 'category', 'subcategory', 'body', 'body_en'] as $column) {
                    $query->orWhereRaw("$column LIKE ? ESCAPE '!'", [$pattern]);
                }
            })
            ->orderByRaw("CASE WHEN title LIKE ? ESCAPE '!' OR title_en LIKE ? ESCAPE '!' THEN 0 ELSE 1 END", [$pattern, $pattern])
            ->orderBy('title')->orderBy('id')
            ->paginate(15, ['id', 'title', 'title_en', 'summary', 'summary_en', 'category', 'subcategory', 'cover_emoji', 'kind', 'level', 'reading_minutes'])
            ->withQueryString();
    }
}
