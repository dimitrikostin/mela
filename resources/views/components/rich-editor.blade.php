@props(['req' => false, 'label', 'name', 'hint' => null, 'article' => false])
<div class="field">
    <label>{{ $label }}@if($req)<span class="req" aria-hidden="true"> *</span>@endif</label>
    <div class="editor-wrap" wire:ignore x-data="richEditor('{{ $name }}')">
        <div class="editor-toolbar" role="toolbar" aria-label="Форматирование текста">
            <button type="button" @mousedown.prevent="cmd('bold')" title="Жирный" aria-label="Жирный"><b>B</b></button>
            <button type="button" @mousedown.prevent="cmd('italic')" title="Курсив" aria-label="Курсив"><i>I</i></button>
            @if($article)
                <button type="button" @mousedown.prevent="cmd('formatBlock', '<h2>')" title="Подзаголовок H2" aria-label="Подзаголовок H2">H2</button>
                <button type="button" @mousedown.prevent="cmd('formatBlock', '<h3>')" title="Подзаголовок H3" aria-label="Подзаголовок H3">H3</button>
                <button type="button" @mousedown.prevent="cmd('formatBlock', '<p>')" title="Обычный текст" aria-label="Обычный текст">¶</button>
            @else
                <button type="button" @mousedown.prevent="cmd('formatBlock', '<h3>')" title="Подзаголовок" aria-label="Подзаголовок">H</button>
            @endif
            <span class="sep"></span>
            <button type="button" @mousedown.prevent="cmd('insertUnorderedList')" title="Маркированный список" aria-label="Маркированный список">• Список</button>
            <button type="button" @mousedown.prevent="cmd('insertOrderedList')" title="Нумерованный список" aria-label="Нумерованный список">1. Список</button>
            @if($article)
                <span class="sep"></span>
                <button type="button" @mousedown.prevent="cmd('formatBlock', '<blockquote>')" title="Цитата" aria-label="Цитата">❝ Цитата</button>
                <button type="button" @mousedown.prevent="link()" title="Ссылка на выделенный текст" aria-label="Ссылка">Ссылка</button>
                <button type="button" @mousedown.prevent="cmd('unlink')" title="Убрать ссылку" aria-label="Убрать ссылку">Без ссылки</button>
                <button type="button" @mousedown.prevent="cmd('insertHorizontalRule')" title="Разделитель" aria-label="Разделитель">—</button>
                <span class="sep"></span>
                <button type="button" @mousedown.prevent="table()" title="Вставить таблицу" aria-label="Вставить таблицу">▦ Таблица</button>
                <template x-if="inTable">
                    <span class="editor-tbl">
                        <button type="button" @mousedown.prevent="addRow()" title="Добавить строку ниже">+ строка</button>
                        <button type="button" @mousedown.prevent="delRow()" title="Удалить строку">− строка</button>
                        <button type="button" @mousedown.prevent="addCol()" title="Добавить столбец справа">+ столбец</button>
                        <button type="button" @mousedown.prevent="delCol()" title="Удалить столбец">− столбец</button>
                    </span>
                </template>
            @endif
            <span class="sep"></span>
            <button type="button" @mousedown.prevent="clearFormat()" title="Убрать форматирование" aria-label="Убрать форматирование">Очистить</button>
        </div>
        <div class="editor rich" contenteditable="true" x-ref="editor" @if($article) data-article @endif data-placeholder="{{ $article ? 'Текст статьи' : 'Опишите обязанности, требования и условия' }}"></div>
    </div>
    @if($hint)<small class="muted">{{ $hint }}</small>@endif
    @error($name)<p class="err">{{ $message }}</p>@enderror
</div>
