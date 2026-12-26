<x-layouts.app :title="$current ? $current->name : 'Блог'">
    <p class="muted small" style="margin-bottom:8px"><a href="{{ route('home') }}">Главная</a> → @if($current)<a href="{{ route('blog.index') }}">Блог</a> → {{ $current->name }}@else Блог @endif</p>
    <h1 style="margin-bottom:14px">{{ $current ? $current->name : 'Блог' }}</h1>

    @if($categories->isNotEmpty())
        <nav class="chips" style="justify-content:flex-start;margin-bottom:22px" aria-label="Разделы блога">
            <a class="chip {{ $current ? '' : 'on' }}" href="{{ route('blog.index') }}">Все статьи</a>
            @foreach($categories as $c)
                <a class="chip {{ $current?->id === $c->id ? 'on' : '' }}" href="{{ route('blog.category', $c->slug) }}">{{ $c->parent_id ? '· ' : '' }}{{ $c->name }}</a>
            @endforeach
        </nav>
    @endif

    @if($posts->isEmpty())
        <div class="card" style="text-align:center"><p class="muted" style="margin:0">Статей пока нет.</p></div>
    @else
        <div class="bl-grid">
            @foreach($posts as $p)
                <a class="bl-card" href="{{ route('blog.show', $p->slug) }}">
                    <span class="bl-cover" @if($p->coverUrl()) style="background-image:url('{{ $p->coverUrl() }}')" @endif aria-hidden="true"></span>
                    <span class="bl-card-body">
                        @if($p->category)<span class="bl-cat">{{ $p->category->name }}</span>@endif
                        <b class="bl-title">{{ $p->title }}</b>
                        <span class="bl-excerpt">{{ $p->excerpt(140) }}</span>
                        <span class="bl-date">{{ $p->published_at?->translatedFormat('j F Y') }}</span>
                    </span>
                </a>
            @endforeach
        </div>
        <div style="margin-top:20px">{{ $posts->links() }}</div>
    @endif
</x-layouts.app>
