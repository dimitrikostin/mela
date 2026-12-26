<?php

namespace App\Livewire\Me;

use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\ServiceOrder;
use App\Services\ChatService;
use App\Services\OrderService;
use App\Support\Money;
use App\Services\ExecutorPhotoService;
use App\Support\LinkGuard;
use DomainException;
use Illuminate\Support\Facades\RateLimiter;
use App\Livewire\Concerns\DropsMissingUploads;
use Livewire\WithFileUploads;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Сообщения: слева список бесед, справа переписка. Одна и та же страница для заказчика и для исполнителя. */
#[Layout('components.layouts.app')]
#[Title('Сообщения')]
class Chats extends Component
{
    use \App\Livewire\Concerns\SkipsIdlePoll;

    use WithFileUploads, DropsMissingUploads;

    public ?string $conversationId = null;
    public string $body = '';
    public $image = null;
    public string $attachRequestId = '';

    // Жалоба
    public bool $complaintOpen = false;
    public string $complaintReason = '';
    public string $complaintComment = '';
    public bool $linkBlocked = false;

    // Оформление заказа
    public bool $orderOpen = false;
    public string $orderTitle = '';
    public string $orderPrice = '';

    public function mount($conversation = null): void
    {
        abort_unless(auth()->user()?->isCustomer() || (auth()->user()?->isExecutor() && auth()->user()->executorProfile), 403);

        if ($conversation) {
            $id = $conversation instanceof Conversation ? $conversation->id : (string) $conversation;
            $conv = Conversation::find($id);
            abort_unless($conv && $conv->sideOf(auth()->user()), 404);
            $this->conversationId = $conv->id;
        }
    }

    private function current(): ?Conversation
    {
        if (! $this->conversationId) {
            return null;
        }

        $conv = Conversation::with(['customer', 'executorProfile', 'service'])->find($this->conversationId);
        $side = $conv?->sideOf(auth()->user());

        // Чужая беседа или удалённая у себя — не показываем
        if (! $conv || ! $side || $conv->{"{$side}_status"} !== 'active') {
            return null;
        }

        return $conv;
    }

    public function open(string $id): void
    {
        $this->conversationId = $id;
        $this->body = '';
        $this->image = null;
        $this->attachRequestId = '';
        $this->complaintOpen = false;
        $this->orderOpen = false;
        $this->linkBlocked = false;
        $this->resetErrorBag();
    }

    public function send(ChatService $chat, ExecutorPhotoService $photos): void
    {
        if ($this->dropMissingUploads('image') && trim($this->body) === '') {
            return;
        }

        $conv = $this->current();
        abort_unless($conv, 404);

        $this->linkBlocked = false;

        $key = 'chat-send:'.auth()->id();
        if (RateLimiter::tooManyAttempts($key, (int) config('slonj.chat.per_minute', 20))) {
            $this->addError('body', 'Слишком много сообщений подряд. Подождите минуту.');
            return;
        }

        $max = (int) config('slonj.chat.max_length', 2000);
        $this->validate([
            'body' => 'nullable|string|max:'.$max,
            'image' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:'.(int) config('slonj.media.photo_max_kb', 5120),
        ], [
            'body.max' => "Сообщение не длиннее {$max} символов.",
            'image.image' => 'Прикрепите изображение JPG, PNG или WebP.',
            'image.mimes' => 'Прикрепите изображение JPG, PNG или WebP.',
            'image.max' => 'Фото слишком большое: не больше '.round(config('slonj.media.photo_max_kb', 5120) / 1024).' МБ.',
        ]);

        if (trim($this->body) === '' && ! $this->image && $this->attachRequestId === '') {
            $this->addError('body', 'Введите сообщение или приложите фото.');
            return;
        }

        // Ссылки запрещены: фишинг и уход от оплаты через сервис
        if (LinkGuard::contains($this->body)) {
            $this->linkBlocked = true;
            $this->addError('body', 'Сообщение не отправлено: в переписке запрещены: сайты, телефоны, номера карт, мессенджеры, «сбп» и переводы вне сайта. Общение и оплата идут через сайт.');
            return;
        }

        $this->body = (string) \App\Support\Profanity::clean($this->body);

        $path = null;
        try {
            if ($this->image) {
                $path = $photos->storeScaled(
                    $this->image->getRealPath(),
                    config('slonj.media.chat_disk'),
                    config('slonj.media.chat_dir').'/'.$conv->id,
                    (int) config('slonj.media.chat_image_side', 1600),
                );
            }

            $chat->send($conv, auth()->user(), $this->body, $conv->service?->id, $path, $this->attachRequestId !== '' ? $this->attachRequestId : null);
        } catch (DomainException $e) {
            if ($path) {
                \Illuminate\Support\Facades\Storage::disk(config('slonj.media.chat_disk'))->delete($path);
            }
            $this->addError('body', $e->getMessage());
            return;
        }

        RateLimiter::hit($key, 60);
        $this->reset('body', 'image', 'attachRequestId');
        $this->dispatch('chat-sent');
    }

    public function openOrder(): void
    {
        $conv = $this->current();
        abort_unless($conv && $conv->sideOf(auth()->user()) === 'customer', 403);

        $this->orderOpen = true;
        $this->orderTitle = (string) $conv->service?->title;
        $this->orderPrice = '';
        $this->resetErrorBag();
    }

    public function cancelOrder(): void
    {
        $this->orderOpen = false;
    }

    public function createOrder(OrderService $orders): void
    {
        $conv = $this->current();
        abort_unless($conv && $conv->sideOf(auth()->user()) === 'customer', 403);

        $this->validate(['orderTitle' => 'required|string|min:3|max:150', 'orderPrice' => 'nullable|string|max:20'], [
            'orderTitle.required' => 'Укажите, что нужно сделать.',
        ]);

        $kopecks = Money::parseRubles($this->orderPrice);
        if ($kopecks === false) {
            $this->addError('orderPrice', 'Цена — число в рублях, например 5000.');
            return;
        }

        if (\App\Support\LinkGuard::contains($this->orderTitle)) {
            $this->addError('orderTitle', 'Ссылки, телефоны и контакты запрещены.');
            return;
        }

        try {
            $orders->create(auth()->user(), $conv, (string) \App\Support\Profanity::clean($this->orderTitle), $kopecks);
        } catch (DomainException $e) {
            $this->addError('orderTitle', $e->getMessage());
            return;
        }

        $this->orderOpen = false;
        session()->flash('status', 'Заказ предложен исполнителю. Следить за ним можно в разделе «Заказы».');
        $this->redirect(route('me.chats', $conv), navigate: false);
    }

    public function openComplaint(): void
    {
        $this->complaintOpen = true;
        $this->complaintReason = '';
        $this->complaintComment = '';
        $this->resetErrorBag();
    }

    public function cancelComplaint(): void
    {
        $this->complaintOpen = false;
    }

    public function submitComplaint(ChatService $chat): void
    {
        $conv = $this->current();
        abort_unless($conv, 404);

        $this->validate([
            'complaintReason' => 'required|in:'.implode(',', array_keys(Complaint::REASONS)),
            'complaintComment' => 'nullable|string|max:1000',
        ], ['complaintReason.required' => 'Выберите причину жалобы.', 'complaintReason.in' => 'Выберите причину жалобы.']);

        try {
            $chat->complain($conv, auth()->user(), $this->complaintReason, $this->complaintComment);
        } catch (DomainException $e) {
            $this->addError('complaintReason', $e->getMessage());
            return;
        }

        $this->complaintOpen = false;
        session()->flash('status', 'Жалоба отправлена администратору. Он рассмотрит её вместе с перепиской.');
        $this->redirect(route('me.chats', $conv), navigate: false);
    }

    public function deleteChat(ChatService $chat): void
    {
        $conv = $this->current();
        abort_unless($conv, 404);

        $chat->deleteForSide($conv, auth()->user());
        $this->conversationId = null;
        $this->body = '';
        session()->flash('status', 'Переписка удалена у вас. У собеседника она сохранится.');
        $this->redirect(route('me.chats'), navigate: false);
    }

    public function showContacts(ChatService $chat): void
    {
        $conv = $this->current();
        abort_unless($conv, 404);

        try {
            $chat->showContacts($conv, auth()->user());
        } catch (DomainException $e) {
            $this->addError('body', $e->getMessage());
        }
    }

    public function hideContacts(ChatService $chat): void
    {
        $conv = $this->current();
        abort_unless($conv, 404);
        $chat->hideContacts($conv, auth()->user());
    }

    /** Список бесед (новые сообщения, непрочитанные, статусы) и открытая беседа (сообщения, заказы, контакты). */
    protected function pollSignature(): string
    {
        $user = auth()->user();
        $l = Conversation::visibleTo($user)->toBase()
            ->selectRaw('count(*) as c, max(updated_at) as u, max(last_message_at) as m')->first();
        $sig = ($l->c ?? 0).'|'.($l->u ?? '').'|'.($l->m ?? '');

        if ($this->conversationId) {
            $sig .= '|'.\App\Models\ConversationMessage::where('conversation_id', $this->conversationId)->toBase()->selectRaw("max(id)::text || '/' || coalesce(max(updated_at)::text, '') as s")->value('s')
                .'|'.ServiceOrder::where('conversation_id', $this->conversationId)->max('updated_at');
        }

        return $sig;
    }

    public function render(ChatService $chat)
    {
        $user = auth()->user();

        $list = Conversation::visibleTo($user)->with(['customer', 'executorProfile'])
            ->orderByDesc('last_message_at')->orderByDesc('id')->limit(50)->get()
            ->each(function (Conversation $c) use ($user) {
                $side = $c->sideOf($user);
                $c->setAttribute('side', $side);
                $c->setAttribute('title', $side === 'customer' ? $c->executorProfile->shownName() : $c->customer->displayName());
                $c->setAttribute('unread', $c->{"{$side}_unread"});
                $c->setAttribute('last', $c->messages()->where("{$side}_status", 'active')->latest('id')->value('body'));
            });

        $conv = $this->current();
        $messages = collect();
        $side = null;

        if ($conv) {
            $side = $conv->sideOf($user);
            $chat->markRead($conv, $side);
            $messages = $chat->visibleMessages($conv, $side);
        }

        $this->rememberPollSig();

        return view('livewire.me.chats', [
            'list' => $list,
            'conv' => $conv,
            'side' => $side,
            'messages' => $messages,
            'myRequests' => ($conv && $side === 'customer')
                ? \App\Models\ServiceRequest::onBoard()->where('customer_id', $user->id)->latest('id')->limit(30)->get(['id', 'title'])
                : collect(),
            'orders' => $conv ? ServiceOrder::where('conversation_id', $conv->id)->latest('id')->limit(3)->get() : collect(),
            'title' => $conv ? ($side === 'customer' ? $conv->executorProfile->shownName() : $conv->customer->displayName()) : null,
            'phone' => $conv && $side === 'customer' && $conv->contacts_shown_at && $conv->executorProfile->phone
                ? \App\Support\Phone::format($conv->executorProfile->phone) : null,
        ]);
    }
}
