<x-layouts.app title="Кабинет">
    @include('cabinet._nav', ['active' => 'dashboard'])

    @php
        $__steps = $company->profileSteps();
        $__done = collect($__steps)->where('done', true)->count();
        $__pct = (int) round($__done / max(1, count($__steps)) * 100);
    @endphp
    @if($company->verification_status === 'draft')
        <div class="alert alert-warn"><b>Заполните профиль и отправьте магазин на проверку.</b> Пока вы не нажали «Отправить на проверку», администратор его не проверяет. Объявления можно готовить в черновиках.</div>
    @elseif($company->verification_status === 'pending')
        <div class="alert alert-warn"><b>Магазин на проверке.</b> Обычно это занимает немного времени. После одобрения вы сможете публиковать объявления; пока можно готовить их в черновиках.</div>
    @elseif($company->verification_status === 'rejected')
        <div class="alert alert-danger"><b>Магазин не прошло проверку.</b> {{ $company->verification_note }}</div>
    @elseif($company->verification_status === 'blocked')
        <div class="alert alert-danger"><b>Магазин заблокировано.</b> Причина: {{ $company->verification_note }}. Опубликованные объявления сняты с показа. Если вы не согласны, <a href="{{ route('cabinet.support') }}">напишите в поддержку</a>.</div>
    @endif


    @if(in_array($company->verification_status, ['draft', 'pending', 'approved'], true) && $__pct < 100)
        <div class="card" style="margin-bottom:18px;border-color:var(--primary)">
            <div class="between" style="gap:12px;flex-wrap:wrap">
                <h3 style="margin:0">{{ $company->verification_status === 'draft' ? 'Заполните профиль и отправьте магазин на проверку' : ($company->verification_status === 'pending' ? 'Пока идёт проверка, дополните профиль компании' : 'Профиль компании заполнен на '.$__pct.'%') }}</h3>
                <a class="btn btn-primary btn-sm" href="{{ route('cabinet.company') }}">{{ $company->verification_status === 'draft' ? 'Заполнить и отправить' : 'Заполнить профиль' }}</a>
            </div>
            <p class="muted small" style="margin:8px 0 12px">Заполненный профиль внушает доверие: объявления с логотипом и описанием магазина выглядят надёжнее и привлекают больше откликов. Это займёт пару минут.</p>
            <div style="height:8px;border-radius:99px;background:var(--surface2);overflow:hidden" role="progressbar" aria-valuenow="{{ $__pct }}" aria-valuemin="0" aria-valuemax="100" aria-label="Заполненность профиля">
                <div style="height:100%;width:{{ max($__pct, 4) }}%;background:var(--primary);border-radius:99px"></div>
            </div>
            <ul style="list-style:none;margin:14px 0 0;padding:0;display:grid;gap:8px">
                @foreach($__steps as $__s)
                    <li style="display:flex;gap:10px;align-items:flex-start">
                        <span aria-hidden="true" style="flex:0 0 20px;height:20px;border-radius:50%;display:inline-flex;align-items:center;justify-content:center;font-size:12px;{{ $__s['done'] ? 'background:var(--ok);color:#fff' : 'border:2px solid var(--border)' }}">{{ $__s['done'] ? '✓' : '' }}</span>
                        <span><b style="{{ $__s['done'] ? 'text-decoration:line-through;opacity:.65' : '' }}">{{ $__s['label'] }}</b>@unless($__s['done'])<br><span class="muted small">{{ $__s['hint'] }}</span>@endunless</span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="between"><h1>{{ $company->name }}</h1><span class="badge {{ $company->badgeClass() }}">{{ $company->statusLabel() }}</span></div>

    <div class="grid grid-2" style="margin-top:18px">
        <div class="card">
            <h3>Объявления магазина</h3>
            <p class="muted small">Подача объявлений из кабинета появится в ближайшем обновлении.</p>
        </div>
        <div class="card">
            <h3>О магазине</h3>
            <p class="muted small">{{ $company->typeLabel() }} · ИНН {{ $company->inn }}@if($company->city) · {{ $company->city }}@endif</p>
            <p>{{ $company->description ?: 'Добавьте краткое описание магазина — оно показывается на страницах объявлений.' }}</p>
            <a class="btn btn-ghost" href="{{ route('cabinet.company') }}">Редактировать</a>
        </div>
    </div>
</x-layouts.app>
