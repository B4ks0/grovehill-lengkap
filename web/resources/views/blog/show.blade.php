@php
    $en = app()->getLocale() === 'en';
    $articleLd = ['@context' => 'https://schema.org', '@type' => 'BlogPosting', 'headline' => $article->text('title'), 'description' => $article->text('summary'), 'datePublished' => $article->published_at->toIso8601String(), 'dateModified' => $article->updated_at->toIso8601String(), 'author' => ['@type' => 'Organization', 'name' => $article->author_name], 'publisher' => ['@type' => 'Organization', 'name' => 'Grovehill & Co', 'url' => 'https://grovehill.co.id'], 'inLanguage' => $en ? 'en' : 'id', 'mainEntityOfPage' => 'https://grovehill.co.id'.($en ? '/en' : '').'/blog/'.$article->slug];
@endphp
@push('head')
    <script type="application/ld+json">{!! json_encode($articleLd, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
@endpush
<x-layouts.app :title="$article->text('title').' — Grovehill & Co'" :seo-description="$article->text('summary')" :blog-english-available="$article->hasEnglish()">
    @include('blog.styles')
    <article class="gh-blog gh-blog-reading">
        <a class="gh-blog-back" href="{{ route($en ? 'en.blog.index' : 'blog.index') }}">← {{ $en ? 'All articles' : 'Semua artikel' }}</a>
        <header>
            <p class="gh-blog-kicker">{{ $article->categoryLabel() }}</p>
            <h1>{{ $article->text('title') }}</h1>
            <p class="gh-blog-lead">{{ $article->text('summary') }}</p>
            <div class="gh-blog-meta"><span>{{ $article->author_name }}</span><time datetime="{{ $article->published_at->toDateString() }}">{{ $article->published_at->locale($en ? 'en' : 'id')->translatedFormat('j F Y') }}</time><span>{{ $article->readingMinutes() }} {{ $en ? 'min read' : 'menit baca' }}</span></div>
        </header>
        <div class="gh-blog-prose">{!! $article->renderedBody() !!}</div>
        @if ($article->sources->isNotEmpty())
            <section class="gh-blog-sources" aria-labelledby="blog-sources-title">
                <h2 id="blog-sources-title">{{ $en ? 'Sources and further reading' : 'Sumber & bacaan lanjutan' }}</h2>
                <ol>@foreach ($article->sources as $source)<li>@if ($source->safeUrl())<a href="{{ $source->safeUrl() }}" target="_blank" rel="noopener noreferrer">{{ $source->title }} ↗</a>@else<span>{{ $source->title }}</span>@endif<small>{{ $source->publisher }}@if ($source->published_on) · {{ $en ? 'Published' : 'Terbit' }} {{ $source->published_on->format('j M Y') }}@endif @if ($source->accessed_on) · {{ $en ? 'Accessed' : 'Diakses' }} {{ $source->accessed_on->format('j M Y') }}@endif</small></li>@endforeach</ol>
            </section>
        @endif
        @if ($related->isNotEmpty())<section class="gh-blog-related"><h2>{{ $en ? 'Keep reading' : 'Baca juga' }}</h2>@foreach ($related as $post)<a href="{{ route($en ? 'en.blog.show' : 'blog.show', $post->slug) }}">{{ $post->text('title') }} →</a>@endforeach</section>@endif
    </article>
</x-layouts.app>
