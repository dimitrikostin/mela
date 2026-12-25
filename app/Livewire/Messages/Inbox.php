<?php

namespace App\Livewire\Messages;

use App\Models\Conversation;
use App\Models\Message;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/**
 * Сообщения: список диалогов слева, переписка справа (на мобильном — по очереди).
 * Обновление — лёгкий wire:poll только видимой вкладки; без WebSocket-сервера.
 */
#[Title('Сообщения')]
class Inbox extends Component
{
    #[Url(as: 'c', except: null)]
    public ?int $active = null;

    public string $body = '';

    public function mount(?Conversation $conversation = null): void
    {
        if ($conversation?->exists) {
            abort_unless($conversation->hasParticipant(Auth::id()), 403);
            $this->active = $conversation->id;
        }
    }

    public function open(int $id): void
    {
        $this->active = $id;
        $this->body = '';
    }

    public function back(): void
    {
        $this->active = null;
    }

    public function send(): void
    {
        $this->validate(['body' => ['required', 'string', 'max:2000']], [], ['body' => 'сообщение']);

        $conversation = $this->activeConversation();
        abort_unless($conversation, 404);

        $key = 'msg:'.Auth::id();
        if (RateLimiter::tooManyAttempts($key, 30)) {
            $this->addError('body', 'Слишком часто. Подождите минуту.');

            return;
        }
        RateLimiter::hit($key, 60);

        Message::create(['conversation_id' => $conversation->id, 'user_id' => Auth::id(), 'body' => trim($this->body)]);
        $conversation->update(['last_message_at' => now()]);
        Cache::forget('unread:'.$conversation->otherUserId(Auth::id()));

        $this->body = '';
        $this->dispatch('message-sent');
    }

    private function activeConversation(): ?Conversation
    {
        if (! $this->active) {
            return null;
        }

        return Conversation::forUser(Auth::id())->find($this->active);
    }

    public function render()
    {
        $me = Auth::id();

        $conversations = Conversation::forUser($me)
            ->with([
                'listing' => fn ($q) => $q->select(['id', 'title', 'slug', 'price', 'currency', 'category_id'])->with('cover'),
                'buyer:id,name', 'seller:id,name', 'lastMessage',
            ])
            ->withCount(['messages as unread_count' => fn ($q) => $q->whereNull('read_at')->where('user_id', '!=', $me)])
            ->orderByDesc('last_message_at')->orderByDesc('id')
            ->limit(100)->get();

        $current = $this->active ? $conversations->firstWhere('id', $this->active) : null;
        $messages = collect();

        if ($current) {
            $marked = Message::where('conversation_id', $current->id)
                ->where('user_id', '!=', $me)->whereNull('read_at')
                ->update(['read_at' => now()]);
            if ($marked) {
                Cache::forget("unread:{$me}");
                $current->unread_count = 0;
            }

            $messages = Message::where('conversation_id', $current->id)
                ->orderByDesc('id')->limit(100)->get()->reverse()->values();
        }

        return view('livewire.messages.inbox', [
            'conversations' => $conversations,
            'current' => $current,
            'messages' => $messages,
            'me' => $me,
        ]);
    }
}
