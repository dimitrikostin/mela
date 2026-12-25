<x-layouts.app :title="$ok ? 'Оплата прошла' : 'Оплата не завершена'">
    <div class="auth panel" style="text-align: center">
        @if ($ok)
            <div style="font-size: 52px">🎉</div>
            <h2>Спасибо за оплату!</h2>
            <p class="muted">
                @if ($paid)
                    Услуга «{{ $payment->packageConfig()['title'] ?? '' }}» уже применена к объявлению.
                @else
                    Платёж обрабатывается — услуга включится через несколько секунд после подтверждения от Robokassa.
                @endif
            </p>
        @else
            <div style="font-size: 52px">😕</div>
            <h2>Оплата не завершена</h2>
            <p class="muted">Платёж отменён или не прошёл. Можно попробовать ещё раз.</p>
        @endif

        <div class="row" style="justify-content: center; margin-top: 16px">
            @if ($payment?->listing)
                <a href="{{ $payment->listing->url() }}" class="btn btn-primary">К объявлению</a>
                @unless ($ok)
                    <a href="{{ route('listings.promote', $payment->listing) }}" class="btn btn-ghost">Попробовать снова</a>
                @endunless
            @endif
            <a href="{{ route('listings.mine') }}" class="btn btn-ghost">Мои объявления</a>
        </div>
    </div>
</x-layouts.app>
