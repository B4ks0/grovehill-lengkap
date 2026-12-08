<?php
namespace App\Http\Controllers;
use App\Models\BlogArticle;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public function index(Request $request)
    {
        app()->setLocale($request->routeIs('en.blog.*') ? 'en' : 'id');
        $filters = $request->validate(['q' => 'nullable|string|max:120', 'category' => 'nullable|in:'.implode(',', array_keys(BlogArticle::CATEGORIES))]);
        $query = BlogArticle::published()->select(['id', 'slug', 'title', 'summary', 'title_en', 'summary_en', 'category', 'author_name', 'published_at', 'is_featured']);
        // Keep listing queries light; translated cards require a complete English version.
        if (app()->getLocale() === 'en') {
            $query->whereNotNull('title_en')->where('title_en', '<>', '')->whereNotNull('summary_en')->where('summary_en', '<>', '')->whereNotNull('body_en')->where('body_en', '<>', '');
        }
        if ($category = $filters['category'] ?? null) $query->where('category', $category);
        if ($search = trim($filters['q'] ?? '')) {
            $title = app()->getLocale() === 'en' ? 'title_en' : 'title';
            $summary = app()->getLocale() === 'en' ? 'summary_en' : 'summary';
            $literal = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $search);
            $query->where(fn ($q) => $q->whereRaw("$title LIKE ? ESCAPE '!'", ['%'.$literal.'%'])->orWhereRaw("$summary LIKE ? ESCAPE '!'", ['%'.$literal.'%']));
        }
        $articles = $query->orderByDesc('is_featured')->orderByDesc('published_at')->orderByDesc('id')->paginate(9)->withQueryString();
        $pages = $articles->currentPage() === 1
            ? \App\Support\PublicPageSearch::search($filters['q'] ?? '')
            : collect();
        return view('blog.index', compact('articles', 'filters', 'pages'));
    }

    public function show(Request $request, string $slug)
    {
        app()->setLocale($request->routeIs('en.blog.*') ? 'en' : 'id');
        $article = BlogArticle::published()->with('sources')->where('slug', $slug)->firstOrFail();
        abort_if(app()->getLocale() === 'en' && ! $article->hasEnglish(), 404);
        $related = BlogArticle::published()->where('id', '<>', $article->id);
        if (app()->getLocale() === 'en') $related->whereNotNull('title_en')->where('title_en', '<>', '')->whereNotNull('summary_en')->where('summary_en', '<>', '')->whereNotNull('body_en')->where('body_en', '<>', '');
        $related = $related->orderByRaw('CASE WHEN category = ? THEN 0 ELSE 1 END', [$article->category])->orderByDesc('published_at')->limit(3)->get(['slug', 'title', 'title_en', 'summary', 'summary_en', 'category', 'body_en']);
        return view('blog.show', compact('article', 'related'));
    }
}
