<div>
    @include('admin._nav', ['active' => 'trash'])
    <h1>Удалённые вакансии</h1>
    <p class="muted">Компании видят эти вакансии как удалённые, но в базе они сохраняются.</p>
    @include('partials.flash')

    @forelse($vacancies as $v)
        <div class="card" wire:key="t{{ $v->id }}">
            <div class="between">
                <div>
                    <h3 style="margin-bottom:4px">{{ $v->title }}</h3>
                    <div class="vmeta"><span>{{ $v->company?->name }}</span><span>·</span><span>удалена {{ $v->deleted_at->format('d.m.Y H:i') }}</span><span>·</span><span>👁 {{ $v->views_count }}</span><span>↗ {{ $v->clicks_count }}</span></div>
                </div>
                <button type="button" class="btn btn-ghost btn-sm" wire:click="restore('{{ $v->id }}')" data-confirm="Восстановить вакансию?">Восстановить</button>
            </div>
        </div>
    @empty
        <div class="card" style="text-align:center"><p class="muted">Корзина пуста.</p></div>
    @endforelse

    {{ $vacancies->links() }}
</div>
