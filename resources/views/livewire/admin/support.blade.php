<div wire:poll.15s>
    @include('admin._nav', ['active' => 'support'])
    <div class="between"><h1>Поддержка</h1><button type="button" class="btn btn-primary btn-sm" wire:click="openNew">Новый чат</button></div>

    @if($newOpen)
        <div class="card" style="margin-bottom:16px">
            <div class="between"><h3 style="margin:0">Кому написать</h3><button type="button" class="btn btn-ghost btn-sm" wire:click="closeNew">Закрыть</button></div>
            <div class="chips" style="margin:12px 0">
                @foreach(['company' => 'Компании', 'executor' => 'Исполнители', 'customer' => 'Заказчики'] as $nk => $nl)
                    <button type="button" class="chip {{ $newKind === $nk ? 'on' : '' }}" wire:click="$set('newKind', '{{ $nk }}')">{{ $nl }}</button>
                @endforeach
            </div>
            <input class="input" type="search" wire:key="search-support" wire:model.live.debounce.400ms="newSearch" placeholder="{{ $newKind === 'company' ? 'Название или ИНН' : 'Имя или email' }}" aria-label="Поиск адресата">
            <div style="margin-top:10px;max-height:300px;overflow:auto">
                @forelse($targets as $t)
                    <button type="button" class="thread" wire:key="nt{{ $newKind }}{{ $t['id'] }}" wire:click="startChat('{{ $newKind }}', '{{ $t['id'] }}')">
                        <b>{{ $t['name'] }}</b>
                        <div class="muted small">{{ $t['sub'] }}</div>
                    </button>
                @empty
                    <p class="muted small" style="margin:8px 0 0">Никого не найдено.</p>
                @endforelse
            </div>
        </div>
    @endif

    <div class="support-layout">
        <aside class="card" style="padding:12px">
            <div class="chips" style="margin:0 0 10px;padding:0 4px">
                <button type="button" class="chip {{ $kind === '' ? 'on' : '' }}" wire:click="$set('kind', '')">Все @if(array_sum($unreadByKind))<span class="nbadge" style="margin:0">{{ array_sum($unreadByKind) }}</span>@endif</button>
                @foreach(\App\Models\SupportThread::KINDS as $k => $label)
                    <button type="button" class="chip {{ $kind === $k ? 'on' : '' }}" wire:click="$set('kind', '{{ $k }}')">{{ $label }} @if(!empty($unreadByKind[$k]))<span class="nbadge" style="margin:0">{{ $unreadByKind[$k] }}</span>@endif</button>
                @endforeach
            </div>
            @forelse($threads as $t)
                <button type="button" class="thread {{ $current && $current->id === $t->id ? 'on' : '' }}" wire:click="select('{{ $t->id }}')" wire:key="t{{ $t->id }}">
                    <div class="between" style="gap:8px;flex-wrap:nowrap">
                        <b>{{ $t->title() }}</b>
                        @if($t->admin_unread_count && ! ($current && $current->id === $t->id))<span class="nbadge" style="margin:0">{{ $t->admin_unread_count }}</span>@endif
                    </div>
                    <div class="muted small">{{ \App\Models\SupportThread::KINDS[$t->kind] ?? '' }} · {{ $t->last_message_at?->format('d.m.Y H:i') }}</div>
                    <div class="muted small thread-last">{{ \Illuminate\Support\Str::limit((string) $t->latestMessage?->body, 60) }}</div>
                </button>
            @empty
                <p class="muted small" style="padding:12px;margin:0">Обращений пока нет.</p>
            @endforelse
        </aside>

        <section>
            @if($current)
                <div class="card">
                    <div class="between" style="margin-bottom:16px">
                        <h3 style="margin:0">{{ $current->title() }}</h3>
                        <span class="muted small">{{ $current->subtitle() }}</span>
                    </div>

                    <div class="chat" x-data x-init="setTimeout(() => $el.scrollTop = $el.scrollHeight, 50)"
                         x-on:support-sent.window="setTimeout(() => $el.scrollTop = $el.scrollHeight, 120)">
                        @foreach($messages as $m)
                            <div class="msg {{ $m->is_admin ? 'mine' : '' }}" wire:key="am{{ $m->id }}">
                                <div class="msg-who">{{ $m->is_admin ? 'Поддержка' : $current->title() }}</div>
                                @if($m->vacancy)
                                    <div class="msg-vac">📌 Вакансия:
                                        @if($m->vacancy->trashed())
                                            «{{ $m->vacancy->title }}» (удалена)
                                        @else
                                            <a href="{{ \App\Support\LegacyRoute::url('admin.vacancies.edit', $m->vacancy_id) }}">«{{ $m->vacancy->title }}»</a>
                                        @endif
                                    </div>
                                @endif
                                @if($m->subject_title)
                                    <div class="msg-vac">📌 {{ \App\Livewire\Me\SupportChat::SUBJECT_LABELS[$m->subject_type] ?? 'Тема' }}:
                                        @php $__subUrl = match ($m->subject_type) {
                                            'service' => \App\Support\LegacyRoute::url('admin.services', ['status' => 'all', 'search' => $m->subject_title]),
                                            'request' => \App\Support\LegacyRoute::url('admin.requests', ['status' => 'all', 'search' => $m->subject_title]),
                                            'work' => \App\Support\LegacyRoute::url('admin.works', ['status' => 'all']),
                                            'payment' => preg_match('/^(SL-\d{4}-E?\d+)/u', $m->subject_title, $__mm) ? route('admin.finance', ['search' => $__mm[1], 'period' => 'all', 'kind' => 'all']) : route('admin.finance'),
                                            default => null,
                                        }; @endphp
                                        @if($__subUrl)<a href="{{ $__subUrl }}" target="_blank" rel="noopener">«{{ $m->subject_title }}»</a>@else«{{ $m->subject_title }}»@endif
                                    </div>
                                @endif
                                @if($m->image_path)<img class="msg-img chat-zoom" src="{{ route('support.image', $m) }}" data-src="{{ route('support.image', $m) }}" alt="Скриншот" loading="lazy" tabindex="0" role="button" title="Нажмите, чтобы увеличить">@endif
                                {!! \App\Support\SupportTemplates::render((string) $m->body) !!}
                                <time>{{ $m->created_at->format('d.m.Y H:i') }}</time>
                            </div>
                        @endforeach
                    </div>

                    <form wire:submit="send" style="margin-top:20px" x-data x-on:reply-appended.window="$nextTick(() => { const t = document.getElementById('sup-reply'); if (t) { t.focus(); t.scrollTop = t.scrollHeight; t.setSelectionRange(t.value.length, t.value.length); } })">
                        <div class="row" style="margin-bottom:10px">
                            <div class="field" style="flex:1;min-width:240px">
                                <label for="sup-faq" class="small">Ответ из FAQ</label>
                                <select id="sup-faq" class="input" wire:model.live="faqPick">
                                    <option value="">— вставить ответ на вопрос —</option>
                                    @foreach(\App\Support\SupportTemplates::faqOptions() as $__g => $__qs)
                                        <optgroup label="{{ $__g }}">@foreach($__qs as $__k => $__q)<option value="{{ $__k }}">{{ $__q }}</option>@endforeach</optgroup>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field" style="flex:1;min-width:240px">
                                <label for="sup-doc" class="small">Ссылка на документ</label>
                                <select id="sup-doc" class="input" wire:model.live="docPick">
                                    <option value="">— вставить ссылку —</option>
                                    @foreach(\App\Support\SupportTemplates::docOptions() as $__k => $__t)<option value="{{ $__k }}">{{ $__t }}</option>@endforeach
                                </select>
                            </div>
                        </div>
                        <p class="muted small" style="margin:-4px 0 10px">Выбранное дописывается в конец поля ответа ниже (в чат уходит только после «Ответить») — текст можно поправить. Ссылки в сообщениях кликабельны.</p>
                        <div class="field" style="margin-bottom:14px">
                            <textarea id="sup-reply" class="input" rows="8" style="min-height:160px" wire:model="reply" placeholder="Ответ" aria-label="Ответ"></textarea>
                            @if($appended)<p class="small" style="color:var(--primary);margin:4px 0 0">✓ {{ $appended }} — добавлено в конец ответа. Отправьте кнопкой «Ответить».</p>@endif
                            @error('reply')<p class="err">{{ $message }}</p>@enderror
                        </div>
                        <div class="field" style="margin-bottom:14px">
                <input x-data x-on:livewire-upload-start="$wire.clearUploadErrors()" type="file" wire:model="image" accept="image/jpeg,image/png,image/webp" aria-label="Скриншот">
                <div wire:loading wire:target="image" class="muted small">Загружаю…</div>
                @error('image')<p class="err">{{ $message }}</p>@enderror
                <p class="muted small" style="margin:4px 0 0">Можно приложить скриншот (JPG, PNG или WebP).</p>
            </div>
                        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">Ответить</button>
                    </form>
                </div>
            @else
                <div class="card" style="text-align:center;padding:48px 32px"><p class="muted" style="margin:0">Выберите чат слева.</p></div>
            @endif
        </section>
    </div>
    @include('partials.photo-viewer')
</div>
