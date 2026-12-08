@php
    $en = app()->getLocale() === 'en';
    $blogTitle = $en ? 'Stories, ideas and opportunities with English' : 'Cerita, wawasan, dan peluang lewat bahasa Inggris';
    $description = $en ? 'Grovehill articles about English, education and careers, with clear references and practical learning ideas.' : 'Artikel Grovehill tentang bahasa Inggris, pendidikan, dan karier, dengan rujukan jelas dan ide belajar yang praktis.';
@endphp
<x-layouts.app :title="'Blog — Grovehill & Co'" :seo-description="$description">
    @include('blog.styles')
    <section class="gh-blog">
        @if (trim($filters['q'] ?? '') === '')
        <header class="gh-blog-intro">
            <p class="gh-blog-kicker">Grovehill Journal</p>
            <h1>{{ $blogTitle }}</h1>
            <p class="gh-blog-lead">{{ $description }}</p>
        </header>
        @endif
        @php
            $headline = $articles->currentPage() === 1 && empty($filters['q']) && empty($filters['category']) ? $articles->first() : null;
        @endphp
        @if ($headline)
            @include('blog.card', ['post' => $headline, 'headline' => true])
        @endif
        <nav class="gh-blog-topics" aria-label="{{ $en ? 'Article topics' : 'Topik artikel' }}">
            <a href="{{ route($en ? 'en.blog.index' : 'blog.index', array_filter(['q' => $filters['q'] ?? null])) }}" @if(empty($filters['category'])) aria-current="page" @endif>{{ $en ? 'All' : 'Semua' }}</a>
            @foreach (\App\Models\BlogArticle::CATEGORIES as $key => $label)
                <a href="{{ route($en ? 'en.blog.index' : 'blog.index', array_filter(['category' => $key, 'q' => $filters['q'] ?? null])) }}" @if(($filters['category'] ?? '') === $key) aria-current="page" @endif>{{ $label[$en ? 'en' : 'id'] }}</a>
            @endforeach
        </nav>
        @if (!empty($filters['q']))
            <p class="gh-blog-search-result">{{ $en ? 'Search results for:' : 'Hasil pencarian:' }} <strong>{{ $filters['q'] }}</strong> · <a href="{{ route($en ? 'en.blog.index' : 'blog.index') }}">Reset</a></p>
        @endif
        @if ($pages->isNotEmpty())
            <section aria-label="{{ $en ? 'Website pages' : 'Halaman website' }}" style="margin-bottom:28px">
                <div class="gh-blog-grid">
                    @foreach ($pages as $page)
                        <article class="gh-blog-card">
                            <div class="gh-blog-card-body">
                                <span class="gh-blog-category">{{ $en ? 'Page' : 'Halaman' }}</span>
                                <h2><a href="{{ $page['url'] }}">{{ $page['title'] }}</a></h2>
                                <p>{{ $page['summary'] }}</p>
                                <a class="gh-blog-read" href="{{ $page['url'] }}">{{ $en ? 'Open page' : 'Buka halaman' }} →</a>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        @endif
        <div class="gh-blog-grid">
            @forelse ($articles as $post)
                @if (!$headline || $post->id !== $headline->id)
                    @include('blog.card', ['headline' => false])
                @endif
            @empty
                @if ($pages->isEmpty())
                <p class="gh-blog-empty">{{ $en ? 'No articles found. Try another topic or search.' : 'Belum ada artikel yang cocok. Coba topik atau kata pencarian lain.' }}</p>
                @endif
            @endforelse
        </div>
        <div class="gh-blog-pages">{{ $articles->links() }}</div>
    </section>
</x-layouts.app>
