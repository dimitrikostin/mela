<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RequiresAdmin;
use App\Models\Company;
use App\Models\SupportMessage;
use App\Models\User;
use App\Models\SupportThread;
use App\Services\NotificationService;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Поддержка')]
class Support extends Component
{
    use RequiresAdmin, \App\Livewire\Concerns\SupportAttachment;

    #[Url]
    public ?string $thread = null;

    #[Url]
    public string $kind = '';

    public string $reply = '';

    // Готовые ответы: выбор в списке сразу дописывает текст в поле ответа
    public string $faqPick = '';
    public string $appended = '';
    public string $docPick = '';

    public function updatedFaqPick(): void
    {
        $q = collect(\App\Support\SupportTemplates::faqOptions())->collapse()->get($this->faqPick);
        $this->appendReply(\App\Support\SupportTemplates::faqText($this->faqPick), $q ? 'Ответ «'.\Illuminate\Support\Str::limit($q, 60).'»' : null);
        $this->faqPick = '';
    }

    public function updatedDocPick(): void
    {
        $t = \App\Support\SupportTemplates::docOptions()[$this->docPick] ?? null;
        $this->appendReply(\App\Support\SupportTemplates::docText($this->docPick), $t ? 'Ссылка «'.$t.'»' : null);
        $this->docPick = '';
    }

    private function appendReply(?string $text, ?string $label = null): void
    {
        if ($text) {
            $this->reply = mb_substr(rtrim($this->reply) === '' ? $text : rtrim($this->reply)."\n\n".$text, 0, 4000);
            $this->appended = (string) $label;
            // прокрутить поле ответа к добавленному тексту
            $this->dispatch('reply-appended');
        }
    }

    // Новый чат: кому писать
    public bool $newOpen = false;
    public string $newKind = 'company';
    public string $newSearch = '';

    public function openNew(): void
    {
        $this->newOpen = true;
        $this->newKind = 'company';
        $this->newSearch = '';
    }

    public function closeNew(): void
    {
        $this->newOpen = false;
    }

    /** Открывает существующий чат с адресатом или создаёт пустой (он появится в списке после первого сообщения). */
    public function startChat(string $kind, string $id): void
    {
        if ($kind === 'company') {
            $thread = SupportThread::firstOrCreate(['company_id' => Company::findOrFail($id)->id], ['kind' => 'company']);
        } else {
            $user = User::where('role', '!=', User::ROLE_ADMIN)->findOrFail($id);
            $thread = SupportThread::firstOrCreate(['user_id' => $user->id], ['kind' => $kind === 'executor' ? 'executor' : 'customer']);
        }

        $this->newOpen = false;
        $this->kind = '';
        $this->select($thread->id);
    }

    public function updatedKind(): void
    {
        $this->thread = null;
    }

    public function select(string $id): void
    {
        $this->thread = $id;
        \App\Models\AccessLog::record('admin.chat', null, 'support_thread', $id);
        $this->reply = '';
        $this->appended = '';
        $this->resetErrorBag();
        $this->dispatch('support-sent');
    }

    public function send(NotificationService $notes): void
    {
        $this->dropMissingUploads('image');
        $this->validate(['reply' => 'required_without:image|nullable|string|min:2|max:4000', ...$this->imageRules()], ['reply.required_without' => 'Введите ответ или приложите скриншот.'] + $this->imageMessages(), ['reply' => 'Ответ']);

        $thread = SupportThread::with(['company', 'user'])->findOrFail($this->thread);
        $firstUnread = $thread->company_unread_count === 0;

        $stored = null;
        try {
            $stored = $this->storeSupportImage($thread);
        } catch (\DomainException $e) {
            $this->addError('image', $e->getMessage());
            return;
        }

        DB::transaction(function () use ($thread, $stored) {
            SupportMessage::create([
                'support_thread_id' => $thread->id,
                'user_id' => auth()->id(),
                'is_admin' => true,
                'body' => trim($this->reply),
                'image_path' => $stored,
            ]);

            $thread->update(['last_message_at' => now()]);
            $thread->increment('company_unread_count');
        });

        // Одно уведомление на серию ответов, пока компания их не прочитала
        if ($firstUnread) {
            if ($thread->company) {
                $notes->supportReply($thread->company);
            } elseif ($thread->user?->hasVerifiedEmail()) {
                try {
                    \Illuminate\Support\Facades\Mail::to($thread->user->email)->queue(new \App\Mail\SimpleNotice(
                        'Ответ поддержки мела.рф', 'Поддержка ответила вам',
                        'Мы ответили на ваше обращение. Прочитайте ответ в личном кабинете.', 'Открыть поддержку', route('me.support'),
                    ));
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        $this->reset('reply', 'image', 'appended');
        $this->dispatch('support-sent');
    }

    public function render()
    {
        $current = $this->thread ? SupportThread::with(['company', 'user'])->find($this->thread) : null;

        if ($current && $current->admin_unread_count > 0) {
            $current->update(['admin_unread_count' => 0]);
        }

        $targets = collect();
        if ($this->newOpen) {
            $q = trim($this->newSearch);
            if ($this->newKind === 'company') {
                $targets = Company::query()->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'ilike', "%{$q}%")->orWhere('inn', 'like', "{$q}%")))
                    ->orderBy('name')->limit(40)->get()->map(fn ($c) => ['id' => $c->id, 'name' => $c->name, 'sub' => 'ИНН '.$c->inn.' · '.$c->statusLabel()]);
            } else {
                $users = User::query()->where('role', '!=', User::ROLE_ADMIN)
                    ->when($this->newKind === 'executor', fn ($w) => $w->whereHas('executorProfile'), fn ($w) => $w->whereDoesntHave('executorProfile')->whereDoesntHave('company'))
                    ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('name', 'ilike', "%{$q}%")->orWhere('email', 'ilike', "%{$q}%")));
                $targets = $users->orderBy('name')->limit(40)->get()->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'sub' => $u->email]);
            }
        }

        return view('livewire.admin.support', [
            'targets' => $targets,
            'threads' => SupportThread::with(['company', 'user', 'latestMessage'])
                ->whereNotNull('last_message_at')
                ->when(array_key_exists($this->kind, SupportThread::KINDS), fn ($q) => $q->where('kind', $this->kind))
                ->orderByDesc('last_message_at')->limit(100)->get(),
            'unreadByKind' => SupportThread::where('admin_unread_count', '>', 0)->selectRaw('kind, count(*) as n')->groupBy('kind')->pluck('n', 'kind')->all(),
            'current' => $current,
            'messages' => $current ? $current->messages()->with('vacancy')->orderBy('id')->get() : collect(),
        ]);
    }
}
