<x-layouts.app title="Избранное">
    @if(! auth()->user()->isAdmin())@include('me._nav', ['active' => 'favorites'])@endif
    <h1>Избранное</h1>
    @if($items->isEmpty())
        <div class="kv-empty">
            <p>Пока пусто. Нажмите на сердечко на карточке объявления, и оно появится здесь.</p>
            <a class="btn btn-primary" href="{{ route('catalog') }}">Смотреть объявления</a>
        </div>
    @else
        <div class="kv-grid">
            @foreach($items as $l)
                @include('partials.listing-card', ['l' => $l])
            @endforeach
        </div>
    @endif
</x-layouts.app>
