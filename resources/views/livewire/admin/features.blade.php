<div>
    @include('admin._nav', ['active' => 'features'])
    <h1>Функции сайта</h1>
    @include('partials.flash')
    <p class="muted">Выключатели работают сразу. Данные не удаляются: когда функция понадобится, её достаточно включить.</p>

    <div class="card" style="max-width:720px">
        <label class="check" style="display:flex;gap:10px;align-items:flex-start;margin-bottom:18px">
            <input type="checkbox" wire:model="subscriptions">
            <span><b>Подписки и автопродление</b>
                <span class="muted small" style="display:block">Выключено: подписки нигде не показываются и не продаются, автопродление не работает. Уже оплаченные подписки доживают свой срок, а возвраты по ним остаются доступны. Продаются только пакеты вакансий.</span>
            </span>
        </label>
        <label class="check" style="display:flex;gap:10px;align-items:flex-start;margin-bottom:18px">
            <input type="checkbox" wire:model="promo">
            <span><b>Промокоды</b>
                <span class="muted small" style="display:block">Выключено: поля промокода не показываются, скидки не применяются. Сами коды в разделе «Промокоды» сохраняются.</span>
            </span>
        </label>
        <label class="check" style="display:flex;gap:10px;align-items:flex-start;margin-bottom:18px">
            <input type="checkbox" wire:model="priority">
            <span><b>Приоритетное размещение вакансий</b>
                <span class="muted small" style="display:block">Выключено: платный приоритет не продаётся и нигде не показывается, вакансии не поднимаются. Ранее купленные дни не удаляются и возвращаются по запросу, уже идущий приоритет доработает свой срок.</span>
            </span>
        </label>
        <button type="button" class="btn btn-primary" wire:click="save">Сохранить</button>
    </div>
</div>
