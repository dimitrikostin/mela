<?php

namespace App\Services;

use App\Models\Complaint;
use App\Models\Conversation;
use App\Models\ConversationMessage;
use App\Models\ExecutorService;
use App\Models\User;
use App\Mail\SimpleNotice;
use DomainException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;

class ChatService
{
    /** Заказчик открывает беседу с исполнителем со страницы его услуги. Если беседа уже есть, возвращает её. */
    public function start(User $customer, ExecutorService $service): Conversation
    {
        if (! $customer->isCustomer()) {
            throw new DomainException('Писать исполнителям могут зарегистрированные заказчики.');
        }

        if (! $customer->hasVerifiedEmail()) {
            throw new DomainException('Подтвердите email, чтобы написать исполнителю.');
        }

        $service->loadMissing('profile');

        if ($service->profile->user_id === $customer->id) {
            throw new DomainException('Нельзя писать самому себе: это ваша услуга.');
        }

        if (! $service->isPublished()) {
            throw new DomainException('Эта услуга сейчас недоступна.');
        }

        return DB::transaction(function () use ($customer, $service) {
            $conv = Conversation::firstOrCreate(
                ['customer_id' => $customer->id, 'executor_profile_id' => $service->executor_profile_id],
                ['executor_user_id' => $service->profile->user_id, 'executor_service_id' => $service->id],
            );

            $updates = ['executor_service_id' => $service->id];

            // Заказчик ранее удалил переписку у себя и пишет снова: беседа возвращается в его список (старые сообщения остаются скрытыми)
            if ($conv->customer_status === 'suspended') {
                $updates['customer_status'] = 'active';
            }

            $conv->update($updates);

            return $conv;
        });
    }

    public function send(Conversation $conv, User $sender, string $body, ?string $serviceId = null, ?string $imagePath = null, ?string $requestId = null): ConversationMessage
    {
        $side = $conv->sideOf($sender);

        if (! $side) {
            throw new DomainException('Вы не участник этой переписки.');
        }

        $conv->loadMissing('executorProfile', 'customer', 'executorUser');

        if ($conv->partyGone()) {
            throw new DomainException('Собеседник удалил аккаунт. Переписка доступна только для чтения.');
        }

        if ($conv->executorProfile->status !== 'approved') {
            throw new DomainException('Переписка недоступна: профиль исполнителя сейчас не активен.');
        }

        if ($side === 'executor' && $conv->executor_locked_at) {
            throw new DomainException('Заказ завершён. Продолжить переписку сможет заказчик, если напишет вам сам.');
        }

        $body = trim($body);
        if ($body === '' && ! $imagePath && ! $requestId) {
            throw new DomainException('Введите сообщение или приложите фото.');
        }

        // Приложить можно только свою открытую заявку и только заказчику
        if ($requestId) {
            $ok = $side === 'customer'
                && \App\Models\ServiceRequest::onBoard()->where('customer_id', $sender->id)->whereKey($requestId)->exists();
            if (! $ok) {
                throw new DomainException('Эту заявку приложить нельзя: она не ваша или уже не открыта.');
            }
        }

        $other = Conversation::otherSide($side);

        $message = DB::transaction(function () use ($conv, $sender, $body, $serviceId, $imagePath, $requestId, $side, $other) {
            $message = $conv->messages()->create([
                'sender_id' => $sender->id,
                'kind' => 'text',
                'body' => $body,
                'image_path' => $imagePath,
                'executor_service_id' => $serviceId,
                'service_request_id' => $requestId,
            ]);

            $conv->forceFill([
                'last_message_at' => now(),
                "{$side}_unread" => 0,
                "{$other}_unread" => $conv->{"{$other}_unread"} + 1,
                // Собеседник мог удалить переписку у себя: новое сообщение возвращает беседу в его список
                "{$other}_status" => 'active',
                "{$side}_status" => 'active',
                // Заказчик написал сам — переписка снова открыта для исполнителя
                'executor_locked_at' => $side === 'customer' ? null : $conv->executor_locked_at,
            ])->save();

            return $message;
        });

        $this->notifyByEmail($conv, $other);

        return $message;
    }

    /**
     * Письмо о новом сообщении: без текста сообщения, с ограничением частоты.
     * Не чаще N писем в минуту одному получателю и не чаще одного письма по одной беседе за период.
     */
    public function notifyByEmail(Conversation $conv, string $recipientSide): void
    {
        $recipient = $recipientSide === 'customer' ? $conv->customer : $conv->executorUser;

        if (! $recipient || ! $recipient->exists || $recipient->trashed() || ! $recipient->hasVerifiedEmail()) {
            return;
        }

        $cooldown = (int) config('slonj.chat.mail_cooldown_min', 10);
        if (! Cache::add("chat-mail:{$conv->id}:{$recipient->id}", 1, now()->addMinutes($cooldown))) {
            return;
        }

        $key = 'chat-mail-rate:'.$recipient->id;
        if (RateLimiter::tooManyAttempts($key, (int) config('slonj.chat.mail_per_minute', 10))) {
            return;
        }
        RateLimiter::hit($key, 60);

        $from = $recipientSide === 'customer' ? $conv->executorProfile->shownName() : $conv->customer->displayName();

        try {
            Mail::to($recipient->email)->queue(new SimpleNotice(
                'Новое сообщение на мела.рф',
                'Вам написали',
                "Новое сообщение от «{$from}». Прочитайте и ответьте в личном кабинете.",
                'Открыть сообщения',
                route('me.chats', $conv),
            ));
        } catch (\Throwable $e) {
            report($e); // сбой почты не должен ломать отправку сообщения
        }
    }

    /** Сообщения, видимые стороне (удалённые ею — со статусом suspended — не показываются). */
    public function visibleMessages(Conversation $conv, string $side)
    {
        return $conv->messages()->where("{$side}_status", 'active')->with(['service', 'serviceRequest'])->orderBy('id')->get();
    }

    public function markRead(Conversation $conv, string $side): void
    {
        if ($conv->{"{$side}_unread"} > 0) {
            $conv->update(["{$side}_unread" => 0]);
        }
    }

    /**
     * «Удалить переписку» у себя. Данные не стираются: сообщения и беседа получают у этой стороны статус suspended,
     * собеседник продолжает всё видеть.
     */
    public function deleteForSide(Conversation $conv, User $user): void
    {
        $side = $conv->sideOf($user);
        abort_unless($side, 403);

        DB::transaction(function () use ($conv, $side) {
            $conv->messages()->where("{$side}_status", 'active')->update(["{$side}_status" => 'suspended']);
            $conv->update(["{$side}_status" => 'suspended', "{$side}_suspended_at" => now(), "{$side}_unread" => 0]);
        });
    }

    /** Жалоба на собеседника. Администратор увидит переписку целиком, включая сообщения, удалённые у сторон. */
    public function complain(Conversation $conv, User $reporter, string $reason, ?string $comment): Complaint
    {
        $side = $conv->sideOf($reporter);
        abort_unless($side, 403);

        if (! array_key_exists($reason, Complaint::REASONS)) {
            throw new DomainException('Выберите причину жалобы.');
        }

        $key = 'complaints:'.$reporter->id;
        if (RateLimiter::tooManyAttempts($key, (int) config('slonj.chat.complaints_per_day', 5))) {
            throw new DomainException('Сегодня вы уже отправили много жалоб. Если вопрос срочный, напишите в поддержку.');
        }

        if (Complaint::where('conversation_id', $conv->id)->where('reporter_id', $reporter->id)->where('status', 'new')->exists()) {
            throw new DomainException('Ваша жалоба на этот чат уже на рассмотрении.');
        }

        RateLimiter::hit($key, 86400);

        return Complaint::create([
            'conversation_id' => $conv->id,
            'reporter_id' => $reporter->id,
            'against_user_id' => $side === 'customer' ? $conv->executor_user_id : $conv->customer_id,
            'reason' => $reason,
            'comment' => $comment ? trim($comment) : null,
        ]);
    }

    public function showContacts(Conversation $conv, User $executor): void
    {
        abort_unless($conv->sideOf($executor) === 'executor', 403);

        if ($conv->contacts_shown_at) {
            return;
        }

        if (! $conv->executorProfile->phone) {
            throw new DomainException('В профиле не указан телефон.');
        }

        DB::transaction(function () use ($conv) {
            $conv->update(['contacts_shown_at' => now()]);
            $this->system($conv, 'Исполнитель показал заказчику номер телефона.');
        });
    }

    public function hideContacts(Conversation $conv, User $executor): void
    {
        abort_unless($conv->sideOf($executor) === 'executor', 403);

        if (! $conv->contacts_shown_at) {
            return;
        }

        DB::transaction(function () use ($conv) {
            $conv->update(['contacts_shown_at' => null]);
            $this->system($conv, 'Исполнитель скрыл номер телефона.');
        });
    }

    /**
     * Служебная запись в переписке (отклик, заказ и т.п.). Если указана сторона, ей это считается новым сообщением:
     * непрочитанное +1, беседа возвращается в её список, уходит письмо (с общими ограничениями).
     */
    public function notice(Conversation $conv, string $text, ?string $notifySide = null, ?string $title = null, ?string $url = null): void
    {
        $this->system($conv, $text);

        if ($notifySide) {
            $conv->forceFill([
                "{$notifySide}_unread" => $conv->{"{$notifySide}_unread"} + 1,
                "{$notifySide}_status" => 'active',
            ])->save();

            // Событие по заказу или отзыву: отдельное уведомление с понятным текстом (письмо не зависит от паузы между письмами о сообщениях)
            $recipient = $notifySide === 'customer' ? $conv->customer : $conv->executorUser;
            if ($recipient && $recipient->exists && ! $recipient->trashed()) {
                app(Notifier::class)->notify($recipient, 'order', $title ?: 'Событие по заказу', $text, $url ?: \App\Support\LegacyRoute::url('me.orders'), 'Открыть заказы');
            }
        }
    }

    private function system(Conversation $conv, string $text): void
    {
        $conv->messages()->create(['sender_id' => null, 'kind' => 'system', 'body' => $text]);
        $conv->update(['last_message_at' => now()]);
    }
}
