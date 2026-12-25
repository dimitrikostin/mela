<div class="section">
    <h1>Избранное</h1>

    @if ($listings->isEmpty())
        <div class="empty">
            <div class="empty__icon">🤍</div>
            Здесь появятся объявления, которые вы отметите сердечком.
        </div>
    @else
        <div class="grid">
            @foreach ($listings as $listing)
                <x-listing-card :listing="$listing" />
            @endforeach
        </div>
        {{ $listings->links() }}
    @endif
</div>
