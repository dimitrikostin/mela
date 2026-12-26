<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\RequiresAdmin;
use App\Livewire\Concerns\UsesPager;
use App\Models\AccessLog;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Переписки')]
class Chats extends Component
{
    use UsesPager, RequiresAdmin;

    #[Url]
    public string $search = '';

    /** Беседа, для которой запрошен доступ и ещё не подтверждён */
    public ?string $confirmId = null;
    public string $reason = '';

    /** Беседа, доступ к которой подтверждён и записан в журнал */
    public ?string $viewId = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function ask(string $id): void
    {
        Conversation::findOrFail($id);
        $this->confirmId = $id;
        $this->reason = '';
        $this->viewId = null;
        $this->resetErrorBag();
    }

    public function cancel(): void
    {
        $this->confirmId = null;
        $this->viewId = null;
    }

    public function closeRow(): void
    {
        $this->cancel();
    }

    /** Подтверждение: только после него переписка читается, и факт доступа попадает в журнал событий. */
    public function confirm(): void
    {
        $this->validate(['reason' => 'nullable|string|max:300'], [], ['reason' => 'причина']);
        $c = Conversation::findOrFail($this->confirmId);

        AccessLog::record('admin.chat', null, 'conversation', $c->id, [
            'customer_id' => $c->customer_id,
            'executor_user_id' => $c->executor_user_id,
            'reason' => $this->reason !== '' ? $this->reason : null,
            'source' => 'chats',
        ]);

        $this->viewId = $c->id;
        $this->confirmId = null;
    }

    public function render()
    {
        $q = Conversation::with(['customer:id,name,email', 'executorUser:id,name,email', 'executorProfile:id,display_name'])->withCount('messages');

        if (trim($this->search) !== '') {
            $like = '%'.trim($this->search).'%';
            $q->where(function ($w) use ($like) {
                $w->whereHas('customer', fn ($u) => $u->where('email', 'ilike', $like)->orWhere('name', 'ilike', $like))
                    ->orWhereHas('executorUser', fn ($u) => $u->where('email', 'ilike', $like)->orWhere('name', 'ilike', $like))
                    ->orWhereHas('executorProfile', fn ($p) => $p->where('display_name', 'ilike', $like));
            });
        }

        $view = $this->viewId ? Conversation::with(['customer', 'executorProfile'])->find($this->viewId) : null;

        return view('livewire.admin.chats', [
            'conversations' => $q->orderByDesc('last_message_at')->paginate(15),
            'confirming' => $this->confirmId ? Conversation::with(['customer:id,name,email', 'executorProfile:id,display_name'])->find($this->confirmId) : null,
            'viewing' => $view,
            'messages' => $view ? ConversationMessage::where('conversation_id', $view->id)->orderBy('id')->get() : collect(),
        ]);
    }
}
