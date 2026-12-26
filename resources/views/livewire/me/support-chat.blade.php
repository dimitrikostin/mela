<div wire:poll.20s="pollTick">
    @include('me._nav', ['active' => 'support'])
    <h1>Поддержка</h1>

    <div class="alert alert-warn">Напишите нам свой вопрос — <b>мы ответим в течение 2 рабочих дней</b>. Жалобы на собеседников отправляйте кнопкой «Пожаловаться» прямо в чате.</div>

    <div class="card">
        <div class="chat" x-data x-init="setTimeout(() => $el.scrollTop = $el.scrollHeight, 50)"
             x-on:support-sent.window="setTimeout(() => $el.scrollTop = $el.scrollHeight, 120)">
            @forelse($messages as $m)
                <div class="msg {{ $m->is_admin ? '' : 'mine' }}" wire:key="m{{ $m->id }}">
                    <div class="msg-who">{{ $m->is_admin ? 'Поддержка мела.рф' : 'Вы' }}</div>
                    @if($m->subject_title)<div class="msg-vac">📌 {{ \App\Livewire\Me\SupportChat::SUBJECT_LABELS[$m->subject_type] ?? 'Тема' }}: «{{ $m->subject_title }}»</div>@endif
                    @if($m->image_path)<img class="msg-img chat-zoom" src="{{ route('support.image', $m) }}" data-src="{{ route('support.image', $m) }}" alt="Скриншот" loading="lazy" tabindex="0" role="button" title="Нажмите, чтобы увеличить">@endif
                    {!! \App\Support\SupportTemplates::render((string) $m->body) !!}
                    <time>{{ $m->created_at->format('d.m.Y H:i') }}</time>
                </div>
            @empty
                <p class="muted" style="text-align:center;margin:auto">Сообщений пока нет. Задайте первый вопрос ниже.</p>
            @endforelse
        </div>

        <form wire:submit="send" style="margin-top:20px">
            @if($subjects)
                <div class="field" style="margin-bottom:14px">
                    <label for="support-subject">О чём вопрос <span class="muted" style="font-weight:400">(необязательно)</span></label>
                    <select id="support-subject" class="input" wire:model="subject">
                        <option value="">Общий вопрос</option>
                        @foreach($subjects as $group => $items)
                            <optgroup label="{{ $group }}">
                                @foreach($items as $k => $t)<option value="{{ $k }}">{{ \Illuminate\Support\Str::limit($t, 80) }}</option>@endforeach
                            </optgroup>
                        @endforeach
                    </select>
                    @error('subject')<p class="err">{{ $message }}</p>@enderror
                </div>
            @endif
            <div class="field" style="margin-bottom:14px">
                <textarea class="input" style="min-height:96px" wire:model="body" placeholder="Ваше сообщение" aria-label="Ваше сообщение"></textarea>
                @error('body')<p class="err">{{ $message }}</p>@enderror
            </div>
            <div class="field" style="margin-bottom:14px">
                <input x-data x-on:livewire-upload-start="$wire.clearUploadErrors()" type="file" wire:model="image" accept="image/jpeg,image/png,image/webp" aria-label="Скриншот">
                <div wire:loading wire:target="image" class="muted small">Загружаю…</div>
                @error('image')<p class="err">{{ $message }}</p>@enderror
                <p class="muted small" style="margin:4px 0 0">Можно приложить скриншот (JPG, PNG или WebP).</p>
            </div>
            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">Отправить</button>
        </form>
    </div>
    @include('partials.photo-viewer')
</div>
