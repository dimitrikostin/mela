<div class="narrow">
    <h1>{{ $listing ? 'Редактирование объявления' : 'Подать объявление' }}</h1>

    <form wire:submit="save" class="stack">
        <div class="panel">
            <h3>Категория</h3>
            <div class="row" style="align-items: flex-start">
                <div class="field" style="flex: 1; min-width: 220px">
                    <select class="select" wire:model.live="rootCategoryId">
                        <option value="">— выберите раздел —</option>
                        @foreach ($tree as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->icon }} {{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @error('rootCategoryId') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field" style="flex: 1; min-width: 220px">
                    <select class="select" wire:model="categoryId" @disabled($children->isEmpty())>
                        <option value="">— подкатегория —</option>
                        @foreach ($children as $child)
                            <option value="{{ $child->id }}">{{ $child->name }}</option>
                        @endforeach
                    </select>
                    @error('categoryId') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>
        </div>

        <div class="panel">
            <div class="field">
                <label class="label" for="title">Заголовок</label>
                <input id="title" class="input" wire:model="title" maxlength="120" placeholder="Например, iPhone 13 128 ГБ, синий">
                @error('title') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <label class="label" for="description">Описание</label>
                <textarea id="description" class="textarea" wire:model="description" maxlength="5000"
                          placeholder="Состояние, комплектация, причина продажи…"></textarea>
                @error('description') <div class="error">{{ $message }}</div> @enderror
            </div>

            <div class="field">
                <span class="label">Состояние</span>
                <div class="segmented">
                    <label><input type="radio" value="" wire:model="condition"> Не указано</label>
                    <label><input type="radio" value="new" wire:model="condition"> Новое</label>
                    <label><input type="radio" value="used" wire:model="condition"> Б/у</label>
                </div>
            </div>
        </div>

        <div class="panel">
            <h3>Фотографии <span class="muted small">до {{ config('media.max_photos') }} шт., JPG/PNG/WebP до {{ intdiv(config('media.max_upload_kb'), 1024) }} МБ — мы сами уменьшим и сожмём</span></h3>

            <div class="photo-grid" style="margin-bottom: 12px">
                @foreach ($existingImages as $img)
                    <div class="photo-tile {{ in_array($img->id, $removeImageIds) ? 'is-removed' : '' }}" wire:key="img-{{ $img->id }}">
                        @if ($img->isReady())
                            <img src="{{ $img->url('sm') }}" alt="" loading="lazy">
                        @else
                            <span class="photo-tile__status">{{ $img->status === 'failed' ? '⚠️ ошибка' : '⏳ обработка' }}</span>
                        @endif
                        <button type="button" wire:click="toggleRemoveImage({{ $img->id }})"
                                title="{{ in_array($img->id, $removeImageIds) ? 'Вернуть' : 'Удалить' }}">
                            {{ in_array($img->id, $removeImageIds) ? '↺' : '×' }}
                        </button>
                    </div>
                @endforeach

                @foreach ($photos as $i => $photo)
                    <div class="photo-tile" wire:key="new-{{ $i }}">
                        @if (method_exists($photo, 'isPreviewable') && $photo->isPreviewable())
                            <img src="{{ $photo->temporaryUrl() }}" alt="">
                        @endif
                        <button type="button" wire:click="removePhoto({{ $i }})" title="Убрать">×</button>
                    </div>
                @endforeach
            </div>

            <label class="dropzone">
                <input type="file" wire:model="photos" multiple accept="image/jpeg,image/png,image/webp">
                <span wire:loading.remove wire:target="photos">📷 Нажмите, чтобы добавить фото</span>
                <span wire:loading wire:target="photos">Загружаем…</span>
            </label>
            @error('photos') <div class="error">{{ $message }}</div> @enderror
            @error('photos.*') <div class="error">{{ $message }}</div> @enderror
        </div>

        <div class="panel">
            <h3>Цена</h3>
            <div class="field">
                <div class="segmented">
                    <label><input type="radio" value="fixed" wire:model.live="priceType"> Указать цену</label>
                    <label><input type="radio" value="negotiable" wire:model.live="priceType"> Договорная</label>
                    <label><input type="radio" value="free" wire:model.live="priceType"> Отдам даром</label>
                </div>
            </div>
            @if ($priceType === 'fixed')
                <div class="field">
                    <input type="number" min="1" step="1" class="input" wire:model="price" placeholder="Цена, ₽" style="max-width: 260px">
                    @error('price') <div class="error">{{ $message }}</div> @enderror
                </div>
            @endif
        </div>

        <div class="panel">
            <h3>Место и контакты</h3>
            <div class="row" style="align-items: flex-start">
                <div class="field" style="flex: 1; min-width: 220px">
                    <label class="label">Город</label>
                    <select class="select" wire:model="cityId">
                        @foreach ($cities as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                    <div class="muted small" style="margin-top: 5px">Нет нужного? Смените город в шапке сайта.</div>
                    @error('cityId') <div class="error">{{ $message }}</div> @enderror
                </div>
                <div class="field" style="flex: 1; min-width: 220px">
                    <label class="label">Телефон</label>
                    <input class="input" wire:model="phone" placeholder="+7 900 000-00-00" inputmode="tel">
                    @error('phone') <div class="error">{{ $message }}</div> @enderror
                </div>
            </div>
            <label class="check"><input type="checkbox" wire:model="delivery"> 🚚 Готов отправить доставкой (СДЭК, Почта, Boxberry…)</label>
        </div>

        <div class="row">
            <button class="btn btn-primary btn-lg" wire:loading.attr="disabled" wire:target="save,photos">
                <span wire:loading.remove wire:target="save">{{ $listing ? 'Сохранить' : 'Опубликовать' }}</span>
                <span wire:loading wire:target="save">Сохраняем…</span>
            </button>
            @if ($listing)
                <a href="{{ $listing->url() }}" class="btn btn-ghost btn-lg">Отмена</a>
            @endif
        </div>
    </form>
</div>
