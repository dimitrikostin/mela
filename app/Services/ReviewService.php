<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use App\Models\Conversation;
use App\Models\ExecutorProfile;
use App\Models\ExecutorReview;
use App\Models\ServiceOrder;
use App\Models\User;
use App\Support\LinkGuard;
use DomainException;
use Illuminate\Support\Facades\DB;

/** Отзывы и рейтинг. Отзыв оставляет заказчик, и только по заказу, выполнение которого подтверждено. */
class ReviewService
{
    public const WINDOW_DAYS = 60;

    public function __construct(private ChatService $chat)
    {
    }

    public function create(User $customer, ServiceOrder $order, int $rating, ?string $comment): ExecutorReview
    {
        abort_unless($order->customer_id === $customer->id, 403);

        if ($order->status !== 'done') {
            throw new DomainException('Отзыв можно оставить после того, как выполнение заказа подтверждено.');
        }

        if ($order->completed_at && $order->completed_at->lt(now()->subDays(self::WINDOW_DAYS))) {
            throw new DomainException('Срок для отзыва (60 дней после завершения заказа) истёк.');
        }

        if ($rating < 1 || $rating > 5) {
            throw new DomainException('Поставьте оценку от 1 до 5.');
        }

        $comment = trim((string) $comment);

        if ($rating <= 2 && mb_strlen($comment) < 10) {
            throw new DomainException('К низкой оценке нужен комментарий (не короче 10 символов): что пошло не так.');
        }

        if (mb_strlen($comment) > 1500) {
            throw new DomainException('Комментарий не длиннее 1500 символов.');
        }

        if ($comment !== '' && LinkGuard::contains($comment)) {
            throw new DomainException('В отзывах запрещены: сайты, телефоны, номера карт, мессенджеры, «сбп» и переводы вне сайта.');
        }

        if (ExecutorReview::where('service_order_id', $order->id)->exists()) {
            throw new DomainException('Отзыв по этому заказу уже оставлен.');
        }

        $review = DB::transaction(function () use ($order, $customer, $rating, $comment) {
            $review = ExecutorReview::create([
                'service_order_id' => $order->id,
                'executor_profile_id' => $order->executor_profile_id,
                'customer_id' => $customer->id,
                'executor_service_id' => $order->executor_service_id,
                'rating' => $rating,
                'comment' => $comment !== '' ? \App\Support\Profanity::clean($comment) : null,
            ]);

            $this->recalc($order->executor_profile_id);

            return $review;
        });

        // Новый отзыв поднимает услугу в каталоге: активные исполнители заметнее (не чаще раза в 7 дней)
        try {
            $order->profile?->raiseServices(7, $order->executor_service_id);
        } catch (\Throwable $e) {
            report($e);
        }

        $this->tell($order, "Заказчик оставил отзыв по заказу «{$order->title}»: {$review->stars()}.", 'executor');

        return $review;
    }

    public function reply(User $executor, ExecutorReview $review, string $text): void
    {
        abort_unless($review->profile->user_id === $executor->id, 403);

        $text = trim($text);

        if ($review->reply) {
            throw new DomainException('Вы уже ответили на этот отзыв.');
        }
        if (mb_strlen($text) < 3 || mb_strlen($text) > 1000) {
            throw new DomainException('Ответ от 3 до 1000 символов.');
        }
        if (LinkGuard::contains($text)) {
            throw new DomainException('В ответах запрещены: сайты, телефоны, номера карт, мессенджеры, «сбп» и переводы вне сайта.');
        }

        $review->update(['reply' => \App\Support\Profanity::clean($text), 'replied_at' => now()]);
    }

    public function dispute(User $executor, ExecutorReview $review, string $note): void
    {
        abort_unless($review->profile->user_id === $executor->id, 403);

        $note = trim($note);

        if ($review->disputed_at) {
            throw new DomainException('Вы уже отправили этот отзыв на проверку администратору.');
        }
        if (mb_strlen($note) < 10 || mb_strlen($note) > 1000) {
            throw new DomainException('Объясните, чем отзыв нарушает правила (от 10 до 1000 символов).');
        }

        $review->update(['dispute_note' => $note, 'disputed_at' => now()]);
    }

    public function hide(ExecutorReview $review, User $admin, string $reason): void
    {
        if (trim($reason) === '') {
            throw new DomainException('Укажите причину.');
        }

        DB::transaction(function () use ($review, $admin, $reason) {
            $review->update(['is_hidden' => true, 'hidden_reason' => $reason, 'disputed_at' => null]);
            $this->recalc($review->executor_profile_id);
            $this->audit($admin, 'review.hide', $review, ['reason' => $reason]);
        });
    }

    public function unhide(ExecutorReview $review, User $admin): void
    {
        DB::transaction(function () use ($review, $admin) {
            $review->update(['is_hidden' => false, 'hidden_reason' => null]);
            $this->recalc($review->executor_profile_id);
            $this->audit($admin, 'review.unhide', $review);
        });
    }

    /** Администратор рассмотрел спор и оставил отзыв как есть. */
    public function keep(ExecutorReview $review, User $admin, string $note): void
    {
        $review->update(['disputed_at' => null, 'dispute_note' => null]);
        $this->audit($admin, 'review.keep', $review, ['note' => $note]);
    }

    /** Пересчёт рейтинга по видимым отзывам. */
    public function recalc(string $profileId): void
    {
        $row = ExecutorReview::where('executor_profile_id', $profileId)->visible()->selectRaw('count(*) as n, avg(rating) as a')->first();

        ExecutorProfile::whereKey($profileId)->update([
            'reviews_count' => (int) $row->n,
            'rating_avg' => $row->n ? round((float) $row->a, 2) : 0,
        ]);
    }

    private function tell(ServiceOrder $order, string $text, string $side): void
    {
        if ($order->conversation_id && ($conv = Conversation::find($order->conversation_id))) {
            $this->chat->notice($conv, $text, $side);
        }
    }

    private function audit(User $admin, string $action, ExecutorReview $review, array $details = []): void
    {
        AdminAuditLog::create([
            'admin_id' => $admin->id, 'action' => $action, 'subject_type' => 'executor_review',
            'subject_id' => $review->id, 'details' => $details ?: null,
        ]);
    }
}
