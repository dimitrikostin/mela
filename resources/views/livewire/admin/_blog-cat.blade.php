@if($catEditId === $c->id)
    <span class="row" style="gap:6px;display:inline-flex;align-items:center">
        <input class="input" wire:model="catEditName" maxlength="120" style="width:260px">
        <button type="button" class="btn btn-primary btn-sm" wire:click="saveCategory">Сохранить</button>
        <button type="button" class="btn btn-ghost btn-sm" wire:click="$set('catEditId', null)">Отмена</button>
    </span>
    @error('catEditName')<p class="err">{{ $message }}</p>@enderror
@else
    <b>{{ $c->name }}</b> <span class="muted small">/blog/razdel/{{ $c->slug }}</span>
    <button type="button" class="link-btn small" wire:click="editCategory('{{ $c->id }}')">Переименовать</button>
    <button type="button" class="link-btn small" wire:click="deleteCategory('{{ $c->id }}')" data-confirm="Удалить «{{ $c->name }}»{{ $c->parent_id ? '' : ' вместе с его категориями' }}?">Удалить</button>
@endif
