<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\ExecutorService;
use App\Models\ServiceOrder;
use App\Models\ServiceRequest;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;

/**
 * Заказ между заказчиком и исполнителем. Путь:
 * заказчик оформляет (proposed) → исполнитель принимает (in_progress) → исполнитель отмечает «выполнено» (review)
 * → заказчик подтверждает (done). Отзыв можно оставить только по подтверждённому заказу.
 * Если заказчик молчит, заказ закрывается сам через orders.auto_confirm_days дней (30); заказчик может продлить срок.
 */
class OrderService
{
    public function __construct(private ChatService $chat)
    {
    }

    public function create(User $customer, Conversation $conv, string $title, ?int $priceKopecks, ?ServiceRequest $request = null, ?ExecutorService $service = null): ServiceOrder
    {
        abort_unless($conv->customer_id === $customer->id, 403);

        $conv->loadMissing('executorProfile');

        if ($conv->executor_user_id === $customer->id) {
            throw new DomainException('Нельзя оформить заказ у самого себя.');
        }

        if ($conv->executorProfile->status !== 'approved') {
            throw new DomainException('Профиль исполнителя сейчас не активен, заказ оформить нельзя.');
        }

        $title = trim($title);
        if (mb_strlen($title) < 3) {
            throw new DomainException('Укажите, что нужно сделать (не короче 3 символов).');
        }

        if ($priceKopecks !== null && $priceKopecks <= 0) {
            $priceKopecks = null;
        }

        return DB::transaction(function () use ($customer, $conv, $title, $priceKopecks, $request, $service) {
            // Одновременно у пары один незавершённый заказ: так история и отзывы не путаются
            $active = ServiceOrder::where('conversation_id', $conv->id)->whereIn('status', ['proposed', 'in_progress', 'review'])->lockForUpdate()->exists();
            if ($active) {
                throw new DomainException('По этой переписке уже есть незавершённый заказ. Завершите или отмените его.');
            }

            $order = ServiceOrder::create([
                'customer_id' => $customer->id,
                'executor_profile_id' => $conv->executor_profile_id,
                'executor_user_id' => $conv->executor_user_id,
                'executor_service_id' => $service?->id ?? $conv->executor_service_id,
                'service_request_id' => $request?->id,
                'conversation_id' => $conv->id,
                'title' => $title,
                'price_kopecks' => $priceKopecks,
                'status' => 'proposed',
            ]);

            $conv->forceFill(['executor_locked_at' => null])->save();
            $this->chat->notice($conv, "Заказчик оформил заказ «{$title}». Примите или отклоните его в разделе «Заказы».", 'executor', 'Новый заказ');

            return $order;
        });
    }

    public function accept(ServiceOrder $order, User $executor): void
    {
        $this->guardExecutor($order, $executor);
        $this->expect($order, ['proposed'], 'Заказ уже обработан.');

        DB::transaction(function () use ($order) {
            $order->update(['status' => 'in_progress', 'accepted_at' => now()]);
            if ($order->service_request_id) {
                ServiceRequest::whereKey($order->service_request_id)->where('status', 'open')->update(['status' => 'in_progress']);
            }
            $this->say($order, "Исполнитель принял заказ «{$order->title}». Он в работе.", 'customer', 'Заказ принят');
        });
    }

    public function decline(ServiceOrder $order, User $executor): void
    {
        $this->guardExecutor($order, $executor);
        $this->expect($order, ['proposed'], 'Заказ уже обработан.');

        $order->update(['status' => 'declined', 'closed_at' => now(), 'cancelled_by' => 'executor']);
        $this->say($order, "Исполнитель отклонил заказ «{$order->title}».", 'customer', 'Заказ отклонён');
    }

    public function markDone(ServiceOrder $order, User $executor): void
    {
        $this->guardExecutor($order, $executor);
        $this->expect($order, ['in_progress'], 'Отметить выполнение можно только по заказу в работе.');

        $days = (int) config('slonj.orders.auto_confirm_days', 30);
        $order->update(['status' => 'review', 'executor_done_at' => now(), 'confirm_due_at' => now()->addDays($days), 'extensions' => 0, 'reminder_days' => null]);
        $this->say($order, "Исполнитель выполнил заказ «{$order->title}». Подтвердите выполнение в разделе «Заказы» или верните заказ на доработку. Если вы не ответите, заказ закроется сам через {$days} дн. (до {$order->confirm_due_at->format('d.m.Y')}), срок можно продлить.", 'customer', 'Исполнитель выполнил заказ: подтвердите');
    }

    public function confirm(ServiceOrder $order, User $customer, bool $auto = false): void
    {
        if (! $auto) {
            $this->guardCustomer($order, $customer);
        }
        $this->expect($order, ['review'], 'Подтвердить можно заказ, который исполнитель отметил выполненным.');

        DB::transaction(function () use ($order, $auto) {
            $order->update(['status' => 'done', 'completed_at' => now(), 'closed_at' => now(), 'auto_confirmed' => $auto]);
            if ($order->service_request_id) {
                ServiceRequest::whereKey($order->service_request_id)->where('status', 'in_progress')->update(['status' => 'closed']);
            }
            if ($order->conversation_id) {
                \App\Models\Conversation::whereKey($order->conversation_id)->update(['executor_locked_at' => now()]);
            }
            $text = $auto ? "Заказ «{$order->title}» закрыт автоматически: заказчик не ответил в срок." : "Заказчик подтвердил выполнение заказа «{$order->title}».";
            $this->say($order, $text, 'executor', $auto ? 'Заказ закрыт автоматически' : 'Заказ подтверждён');
            if ($auto) {
                $this->say($order, $text.' Вы можете оставить отзыв.', 'customer', 'Заказ закрыт автоматически');
            }
        });
    }

    /** Заказчик не согласен: заказ возвращается исполнителю в работу. */
    public function reopen(ServiceOrder $order, User $customer): void
    {
        $this->guardCustomer($order, $customer);
        $this->expect($order, ['review'], 'Вернуть на доработку можно заказ, ожидающий подтверждения.');

        $order->update(['status' => 'in_progress', 'executor_done_at' => null, 'confirm_due_at' => null]);
        $this->say($order, "Заказчик вернул заказ «{$order->title}» на доработку.", 'executor', 'Заказ возвращён на доработку');
    }

    public function cancel(ServiceOrder $order, User $user): void
    {
        $side = $order->customer_id === $user->id ? 'customer' : ($order->executor_user_id === $user->id ? 'executor' : null);
        abort_unless($side, 403);
        $this->expect($order, ['proposed', 'in_progress', 'review'], 'Этот заказ уже нельзя отменить.');

        DB::transaction(function () use ($order, $side) {
            $order->update(['status' => 'cancelled', 'cancelled_by' => $side, 'closed_at' => now()]);
            // Заявка возвращается на доску, если срок ещё не вышел
            if ($order->service_request_id) {
                ServiceRequest::whereKey($order->service_request_id)->where('status', 'in_progress')->update(['status' => 'open']);
            }
            $who = $side === 'customer' ? 'Заказчик' : 'Исполнитель';
            $this->say($order, "{$who} отменил заказ «{$order->title}».", $side === 'customer' ? 'executor' : 'customer', 'Заказ отменён');
        });
    }

    /** Заказчик даёт себе ещё времени на проверку: срок автозакрытия сдвигается на orders.extend_days. */
    public function extend(ServiceOrder $order, User $customer): void
    {
        $this->guardCustomer($order, $customer);
        $this->expect($order, ['review'], 'Продлить можно заказ, ожидающий подтверждения.');

        $max = (int) config('slonj.orders.max_extensions', 3);
        if ($order->extensions >= $max) {
            throw new DomainException("Срок уже продлевался {$max} ".trans_choice('раз|раза|раз', $max).'. Подтвердите заказ или верните на доработку.');
        }

        $days = (int) config('slonj.orders.extend_days', 30);
        $base = ($order->confirm_due_at && $order->confirm_due_at->isFuture()) ? $order->confirm_due_at : now();
        $order->update(['confirm_due_at' => $base->copy()->addDays($days), 'extensions' => $order->extensions + 1, 'reminder_days' => null]);

        $this->say($order, "Заказчик продлил проверку заказа «{$order->title}» до {$order->confirm_due_at->format('d.m.Y')}.", 'executor', 'Проверка заказа продлена');
    }

    /** Срок автозакрытия (для заказов, у которых он не записан, считается от отметки исполнителя). */
    public static function dueAt(ServiceOrder $order): ?\Illuminate\Support\Carbon
    {
        return $order->confirm_due_at ?? $order->executor_done_at?->copy()->addDays((int) config('slonj.orders.auto_confirm_days', 30));
    }

    /** Закрывает по сроку заказы, которые исполнитель отметил выполненными, а заказчик не подтвердил. Возвращает число заказов. */
    public function autoConfirmDue(): int
    {
        $n = 0;
        $fallback = now()->subDays((int) config('slonj.orders.auto_confirm_days', 30));

        ServiceOrder::where('status', 'review')
            ->where(fn ($q) => $q->where('confirm_due_at', '<=', now())->orWhere(fn ($w) => $w->whereNull('confirm_due_at')->where('executor_done_at', '<=', $fallback)))
            ->orderBy('id')->each(function (ServiceOrder $o) use (&$n) {
                try {
                    $this->confirm($o, $o->customer, true);
                    $n++;
                } catch (DomainException) {
                    // статус уже изменился
                }
            });

        return $n;
    }

    /** Напоминает заказчику о подтверждении за orders.reminder_days дней до автозакрытия (по каждому порогу один раз). Возвращает число напоминаний. */
    public function remindDue(): int
    {
        $n = 0;
        $steps = collect((array) config('slonj.orders.reminder_days', [7, 1]))->sortDesc()->values();

        ServiceOrder::where('status', 'review')->whereNotNull('confirm_due_at')->orderBy('id')->each(function (ServiceOrder $o) use ($steps, &$n) {
            $left = now()->diffInDays($o->confirm_due_at, false);

            // Самый маленький порог, в который мы уже вошли, и о нём ещё не напоминали
            $step = $steps->filter(fn ($d) => $left <= $d)->last();
            if ($step === null || ($o->reminder_days !== null && $o->reminder_days <= $step)) {
                return;
            }

            $o->update(['reminder_days' => $step]);
            $text = "Заказ «{$o->title}» ждёт вашего подтверждения. Он закроется автоматически {$o->confirm_due_at->format('d.m.Y')}. Подтвердите выполнение, верните на доработку или продлите срок в разделе «Заказы».";
            if ($o->conversation_id && ($conv = Conversation::find($o->conversation_id))) {
                $this->chat->notice($conv, $text, 'customer', 'Подтвердите выполнение заказа');
                $n++;
            }
        });

        return $n;
    }

    private function say(ServiceOrder $order, string $text, string $notifySide, ?string $title = null): void
    {
        if ($order->conversation_id && ($conv = Conversation::find($order->conversation_id))) {
            $this->chat->notice($conv, $text, $notifySide, $title);
        }
    }

    private function guardExecutor(ServiceOrder $order, User $user): void
    {
        abort_unless($order->executor_user_id === $user->id, 403);
    }

    private function guardCustomer(ServiceOrder $order, User $user): void
    {
        abort_unless($order->customer_id === $user->id, 403);
    }

    private function expect(ServiceOrder $order, array $statuses, string $message): void
    {
        $order->refresh();
        if (! in_array($order->status, $statuses, true)) {
            throw new DomainException($message);
        }
    }
}
