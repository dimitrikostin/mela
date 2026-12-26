<div>
    @include('admin._nav', ['active' => 'blog'])
    <h1>Блог</h1>
    <p class="muted small">Статьи о работе, поиске сотрудников и услугах. Пункт «Блог» в меню сайта появляется, когда опубликована хотя бы одна статья. Опубликованные статьи сразу попадают в sitemap.xml.</p>
    @include('partials.flash')

    @if($editId)
        <div class="card" wire:key="blog-edit-{{ $editId }}">
            <h2 style="margin-top:0">{{ $editId === 'new' ? 'Новая статья' : 'Статья' }}</h2>

            <div class="field"><label for="b-title">Заголовок (H1)</label>
                <input id="b-title" class="input" wire:model.live.debounce.500ms="title" maxlength="200" placeholder="Например: Работа во Владимире без опыта — где искать и что предлагают">
                @error('title')<p class="err">{{ $message }}</p>@enderror</div>

            <div class="field"><label for="b-slug">Адрес страницы</label>
                <div class="row" style="gap:6px;align-items:center"><span class="muted small">{{ \App\Support\Seo::base() }}/blog/</span>
                    <input id="b-slug" class="input" style="flex:1" wire:model.blur="slug" maxlength="120" placeholder="sozdaetsya-iz-zagolovka"></div>
                <small class="muted">Создаётся из заголовка, можно поправить: латиница, цифры, дефис. После публикации лучше не менять — ссылка может быть уже в поиске.</small>
                @error('slug')<p class="err">{{ $message }}</p>@enderror</div>

            <div class="field"><label for="b-cat">Раздел или категория</label>
                <select id="b-cat" class="input" wire:model="categoryId">
                    <option value="">Без категории</option>
                    @foreach($sections as $sec)
                        <option value="{{ $sec->id }}">{{ $sec->name }}</option>
                        @foreach($sec->children as $ch)<option value="{{ $ch->id }}">— {{ $ch->name }}</option>@endforeach
                    @endforeach
                </select>
                @error('categoryId')<p class="err">{{ $message }}</p>@enderror</div>

            <fieldset class="field" style="border:1px solid var(--border);border-radius:10px;padding:12px 14px">
                <legend class="small" style="padding:0 6px">Обложка: картинка во всю ширину, заголовок на ней</legend>
                @if($coverPreview && ! $removeCover)
                    <div class="bl-hero" style="background-image:url('{{ $coverPreview }}');min-height:200px;margin-bottom:10px">
                        <h1 class="bl-hero-title" style="background:{{ (new \App\Models\BlogPost(['cover_band' => $coverBand, 'cover_band_opacity' => $coverBandOpacity]))->bandRgba() }};color:{{ $coverTitleColor }}">{{ $title ?: 'Заголовок статьи' }}</h1>
                    </div>
                @endif
                <input type="file" wire:model="cover" accept="image/jpeg,image/png,image/webp">
                <div wire:loading wire:target="cover" class="muted small">Загружаем…</div>
                @error('cover')<p class="err">{{ $message }}</p>@enderror
                <div class="row" style="gap:16px;flex-wrap:wrap;margin-top:10px;align-items:center">
                    <label class="small">Подложка заголовка <input type="color" wire:model.live="coverBand"></label>
                    <label class="small">Прозрачность подложки <input type="range" min="0" max="95" step="5" wire:model.live="coverBandOpacity"> {{ $coverBandOpacity }}%</label>
                    <label class="small">Цвет заголовка <input type="color" wire:model.live="coverTitleColor"></label>
                    @if($editing?->cover_path)<label class="check small" style="margin:0"><input type="checkbox" wire:model.live="removeCover"> <span>Убрать обложку</span></label>@endif
                </div>
                <small class="muted">JPG, PNG или WebP до 8 МБ, лучше горизонтальная от 1600 px. Без обложки заголовок выводится обычным текстом.</small>
            </fieldset>

            <div wire:key="b-body-{{ $editId }}">
                <x-rich-editor req article label="Текст статьи" name="body" hint="Подзаголовки H2/H3, списки, цитаты, ссылки, таблицы (кнопка «Таблица» или вставка из Google Docs / Word). Ссылка — выделите текст и нажмите «Ссылка»: на страницы сайта пишите /rabota/vladimir, на чужие сайты — https://… (они получат nofollow)." />
            </div>

            <div class="field"><label for="b-target">Связанная страница сайта (необязательно)</label>
                <input id="b-target" class="input" list="b-targets" wire:model="targetPath" maxlength="200" placeholder="/rabota/vladimir">
                <datalist id="b-targets">@foreach($targets as $path => $name)<option value="{{ $path }}">{{ $name }}</option>@endforeach</datalist>
                <small class="muted">В конце статьи появится блок с этой страницей под её обычным названием и 3–4 живыми объявлениями с неё. Выбирайте страницу по теме статьи; одну и ту же страницу во всех статьях ставить не нужно.</small>
                @error('targetPath')<p class="err">{{ $message }}</p>@enderror</div>

            <details style="margin:6px 0 14px" @if($metaTitle || $metaDescription || $metaKeywords || $errors->hasAny(['metaTitle', 'metaDescription', 'metaKeywords'])) open @endif>
                <summary>Мета-теги для поисковиков</summary>
                <div class="field" style="margin-top:10px"><label for="b-mt">Title (пусто — заголовок статьи)</label>
                    <input id="b-mt" class="input" wire:model="metaTitle" maxlength="200">@error('metaTitle')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="field"><label for="b-md">Description (пусто — начало статьи)</label>
                    <textarea id="b-md" class="input" rows="2" wire:model="metaDescription" maxlength="300"></textarea>@error('metaDescription')<p class="err">{{ $message }}</p>@enderror</div>
                <div class="field"><label for="b-mk">Ключевые слова (через запятую)</label>
                    <input id="b-mk" class="input" wire:model="metaKeywords" maxlength="300" placeholder="работа во владимире, работа без опыта владимир">@error('metaKeywords')<p class="err">{{ $message }}</p>@enderror</div>
            </details>

            <div class="actions">
                <button type="button" class="btn btn-primary" wire:click="save(true)" wire:loading.attr="disabled">{{ $editing?->status === 'published' ? 'Сохранить' : 'Опубликовать' }}</button>
                @if($editing?->status !== 'published')<button type="button" class="btn btn-outline" wire:click="save(false)" wire:loading.attr="disabled">Сохранить черновик</button>@endif
                @if($editing)<a class="btn btn-ghost" href="{{ route('admin.blog.preview', $editing->id) }}" target="_blank" title="Показывает последнюю сохранённую версию">Предпросмотр</a>@else<span class="muted small">Предпросмотр появится после сохранения черновика</span>@endif
                <button type="button" class="btn btn-ghost" wire:click="cancel">Отмена</button>
            </div>
        </div>
    @else
        <div class="tabs" style="margin-bottom:14px">
            <button type="button" class="chip {{ $tab === 'posts' ? 'on' : '' }}" wire:click="$set('tab', 'posts')">Статьи</button>
            <button type="button" class="chip {{ $tab === 'cats' ? 'on' : '' }}" wire:click="$set('tab', 'cats')">Разделы и категории</button>
        </div>

        @if($tab === 'posts')
            <button type="button" class="btn btn-primary btn-sm" wire:click="create" style="margin-bottom:12px">Новая статья</button>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Статья</th><th>Категория</th><th>Статус</th><th>Опубликована</th><th class="right">Просмотры</th><th></th></tr></thead>
                    <tbody>
                    @forelse($posts as $p)
                        <tr wire:key="bp-{{ $p->id }}">
                            <td><b>{{ $p->title }}</b><span class="sub">/blog/{{ $p->slug }}</span></td>
                            <td class="small">{{ $p->category?->name ?? '—' }}</td>
                            <td>@if($p->status === 'published')<span class="badge badge-ok">Опубликована</span>@else<span class="badge badge-warn">Черновик</span>@endif</td>
                            <td class="small">{{ $p->published_at?->format('d.m.Y H:i') ?? '—' }}</td>
                            <td class="right">{{ $p->views_count }}</td>
                            <td class="right" style="white-space:nowrap">
                                <button type="button" class="link-btn small" wire:click="edit('{{ $p->id }}')">Изменить</button>
                                @if($p->status === 'published')
                                    <a class="link-btn small" href="{{ route('blog.show', $p->slug) }}" target="_blank">Открыть</a>
                                    <button type="button" class="link-btn small" wire:click="setStatus('{{ $p->id }}', 'draft')" data-confirm="Снять статью с публикации?">Снять</button>
                                @else
                                    <a class="link-btn small" href="{{ route('admin.blog.preview', $p->id) }}" target="_blank">Предпросмотр</a>
                                    <button type="button" class="link-btn small" wire:click="setStatus('{{ $p->id }}', 'published')">Опубликовать</button>
                                @endif
                                <button type="button" class="link-btn small" wire:click="delete('{{ $p->id }}')" data-confirm="Удалить статью «{{ $p->title }}»?">Удалить</button>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted">Статей пока нет.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
            {{ $posts->links() }}
        @else
            <div class="card">
                <p class="muted small" style="margin-top:0">Раздел — верхний уровень (например «Работа во Владимирской области»), категория — внутри раздела («Зарплаты», «Без опыта»). На сайте показываются только те, в которых есть опубликованные статьи.</p>
                <div class="row" style="gap:10px;flex-wrap:wrap;align-items:flex-end">
                    <div class="field" style="margin:0;flex:1 1 240px"><label for="c-name">Название</label><input id="c-name" class="input" wire:model="catName" maxlength="120">@error('catName')<p class="err">{{ $message }}</p>@enderror</div>
                    <div class="field" style="margin:0"><label for="c-parent">Где</label>
                        <select id="c-parent" class="input" wire:model="catParent"><option value="">Новый раздел</option>@foreach($sections as $sec)<option value="{{ $sec->id }}">Категория в «{{ $sec->name }}»</option>@endforeach</select></div>
                    <button type="button" class="btn btn-primary btn-sm" wire:click="addCategory">Добавить</button>
                </div>
                <ul style="margin-top:16px;padding-left:0;list-style:none">
                    @forelse($sections as $sec)
                        <li style="margin-bottom:10px">
                            @include('livewire.admin._blog-cat', ['c' => $sec])
                            @if($sec->children->isNotEmpty())
                                <ul style="list-style:none;padding-left:22px;margin-top:6px">@foreach($sec->children as $ch)<li style="margin-bottom:6px">@include('livewire.admin._blog-cat', ['c' => $ch])</li>@endforeach</ul>
                            @endif
                        </li>
                    @empty
                        <li class="muted">Разделов пока нет.</li>
                    @endforelse
                </ul>
            </div>
        @endif
    @endif
</div>
