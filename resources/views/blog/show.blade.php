<x-layouts.app :title="$post->title">
    @if($preview || ($fromAdmin ?? false))
        <div class="alert alert-warn">
            @if($preview)Предпросмотр: статья не опубликована и не видна посетителям. Показана последняя сохранённая версия.@elseПредпросмотр из админки: статья опубликована, так её видят посетители.@endif
            @if($fromAdmin ?? false) <a href="{{ route('admin.blog') }}">Вернуться в админку</a>@endif
        </div>
    @endif

    <p class="muted small" style="margin-bottom:8px">
        <a href="{{ route('home') }}">Главная</a> → <a href="{{ route('blog.index') }}">Блог</a>
        @if($post->category?->parent) → <a href="{{ route('blog.category', $post->category->parent->slug) }}">{{ $post->category->parent->name }}</a>@endif
        @if($post->category) → <a href="{{ route('blog.category', $post->category->slug) }}">{{ $post->category->name }}</a>@endif
    </p>

    <article class="bl-article">
        @if($post->coverUrl())
            <header class="bl-hero" style="background-image:url('{{ $post->coverUrl() }}')">
                <h1 class="bl-hero-title" style="background:{{ $post->bandRgba() }};color:{{ $post->titleColor() }}">{{ $post->title }}</h1>
            </header>
        @else
            <h1 style="margin-bottom:8px">{{ $post->title }}</h1>
        @endif

        <p class="muted small" style="margin:12px 0 22px">{{ $post->published_at?->translatedFormat('j F Y') }}@if($post->updated_at && $post->published_at && $post->updated_at->gt($post->published_at->copy()->addDay())) · обновлено {{ $post->updated_at->translatedFormat('j F Y') }}@endif</p>

        <div class="bl-body">{!! $body !!}</div>

        @if($target)
            <aside class="card bl-target" aria-label="По теме">
                <h2 style="font-size:1.15rem;margin:0 0 4px"><a href="{{ $target['url'] }}">{{ $target['title'] }}</a></h2>
                <p class="muted small" style="margin:0 0 12px">{{ $target['lead'] }}</p>
                @if($target['items'])
                    <ul class="bl-target-list">
                        @foreach($target['items'] as $it)
                            <li><a href="{{ $it['url'] }}">{{ $it['title'] }}</a>@if($it['sub'])<span class="muted small"> · {{ $it['sub'] }}</span>@endif</li>
                        @endforeach
                    </ul>
                @endif
                <a class="btn btn-primary btn-sm" href="{{ $target['url'] }}">Смотреть все</a>
            </aside>
        @endif
    </article>

    @if($related->isNotEmpty())
        <section style="margin-top:36px">
            <h2 style="font-size:1.2rem">Читайте также</h2>
            <div class="bl-grid">
                @foreach($related as $p)
                    <a class="bl-card" href="{{ route('blog.show', $p->slug) }}">
                        <span class="bl-cover" @if($p->coverUrl()) style="background-image:url('{{ $p->coverUrl() }}')" @endif aria-hidden="true"></span>
                        <span class="bl-card-body"><b class="bl-title">{{ $p->title }}</b><span class="bl-date">{{ $p->published_at?->translatedFormat('j F Y') }}</span></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</x-layouts.app>
