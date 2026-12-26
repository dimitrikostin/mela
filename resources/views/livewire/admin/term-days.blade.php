<div class="card" style="margin-bottom:20px">
    @include('partials.flash')
    <h2 style="margin-top:0">{{ $kind === 'service' ? 'Срок оплаченного размещения услуги' : 'Срок размещения вакансии' }}</h2>
    <form wire:submit="save" style="display:flex;gap:10px;align-items:flex-end;flex-wrap:wrap">
        <div class="field" style="max-width:200px;margin:0">
            <label for="term-{{ $kind }}">Дней</label>
            <input id="term-{{ $kind }}" class="input" type="number" min="1" max="365" step="1" wire:model="days">
            @error('days')<div class="err">{{ $message }}</div>@enderror
        </div>
        <button class="btn btn-primary" type="submit">Сохранить</button>
    </form>
    <p class="muted small" style="margin:10px 0 0">
        @if($kind === 'service')
            Сколько дней действует одна оплата услуги. Новый срок применяется к новым оплатам; уже оплаченные услуги сохраняют свой срок. В финансах каждая оплата делится на доход по тому сроку, за который заплатили.
        @else
            Сколько дней вакансия висит после одобрения. Новый срок применяется к новым публикациям; уже размещённые вакансии сохраняют свою дату окончания. В финансах публикация пакета становится доходом по окончании фактического срока её вакансии.
        @endif
    </p>
</div>
