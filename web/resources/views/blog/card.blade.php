                <article class="gh-blog-card {{ !empty($headline) ? 'gh-blog-headline' : '' }}">
                    @php
                        $thumbnail = config('grovehill_blog_thumbnails.articles.'.$post->slug)
                            ?? config('grovehill_blog_thumbnails.categories.'.$post->category)
                            ?? config('grovehill_blog_thumbnails.default');
                        $photoBase = $thumbnail['url'].'?auto=format&fit=crop&h=540&q=75';
                    @endphp
                    <a class="gh-blog-thumbnail" href="{{ route($en ? 'en.blog.show' : 'blog.show', $post->slug) }}"
                       aria-label="{{ $post->text('title') }}">
                        <img class="gh-blog-photo" src="{{ $photoBase }}&w=960"
                             srcset="{{ $thumbnail['url'] }}?auto=format&fit=crop&w=480&h=270&q=75 480w, {{ $photoBase }}&w=960 960w"
                             sizes="{{ !empty($headline) ? '(max-width:767px) calc(100vw - 32px), 650px' : '(max-width:767px) calc(100vw - 32px), (max-width:850px) calc((100vw - 60px)/2), 350px' }}"
                             width="960" height="540" loading="{{ !empty($headline) || $loop->first ? 'eager' : 'lazy' }}" decoding="async"
                             alt="{{ $thumbnail[$en ? 'alt_en' : 'alt_id'] }}">
                    </a>
                    <p class="gh-blog-photo-credit">{{ $en ? 'Photo:' : 'Foto:' }} <a href="{{ $thumbnail['page'] }}" target="_blank" rel="noopener noreferrer">{{ $thumbnail['photographer'] }} / Unsplash</a></p>
                    <div class="gh-blog-card-body">
                        @if (!empty($headline))<p class="gh-blog-kicker">{{ $en ? 'Featured story' : 'Sorotan utama' }}</p>@endif
                        <div class="gh-blog-meta"><span class="gh-blog-category">{{ $post->categoryLabel() }}</span><time datetime="{{ $post->published_at->toDateString() }}">{{ $post->published_at->locale($en ? 'en' : 'id')->translatedFormat('j F Y') }}</time></div>
                        <h2><a href="{{ route($en ? 'en.blog.show' : 'blog.show', $post->slug) }}">{{ $post->text('title') }}</a></h2>
                        <p>{{ $post->text('summary') }}</p>
                        <a class="gh-blog-read" href="{{ route($en ? 'en.blog.show' : 'blog.show', $post->slug) }}">{{ $en ? 'Read article' : 'Baca artikel' }} <span aria-hidden="true">→</span><span class="sr-only">: {{ $post->text('title') }}</span></a>
                    </div>
                </article>
