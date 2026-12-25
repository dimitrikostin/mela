<div class="section">
    <div class="panel profile">
        <span class="avatar avatar--lg">{{ mb_substr($user->name, 0, 1) }}</span>
        <div>
            <h1 style="margin: 0">{{ $user->name }}</h1>
            <p class="muted" style="margin: 0">На сайте с {{ $user->created_at->translatedFormat('F Y') }}</p>
        </div>
    </div>

    <div class="section__head" style="margin-top: 24px"><h2>Объявления продавца</h2></div>

    @if ($listings->isEmpty())
        <div class="empty"><div class="empty__icon">📭</div>Активных объявлений нет.</div>
    @else
        <div class="grid">
            @foreach ($listings as $listing)
                <x-listing-card :listing="$listing" />
            @endforeach
        </div>
        {{ $listings->links() }}
    @endif
</div>
