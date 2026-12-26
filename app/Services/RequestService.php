<?php

namespace App\Services;

use App\Models\Conversation;
use App\Models\ExecutorProfile;
use App\Models\ExecutorService;
use App\Models\RequestResponse;
use App\Models\ServiceCategory;
use App\Models\ServiceOrder;
use App\Models\GeoCity;
use App\Models\ServiceRequest;
use App\Models\User;
use App\Support\LinkGuard;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;

/** Доска заявок: заказчик публикует работу, исполнители откликаются, заказчик выбирает. */
class RequestService
{
    public function __construct(private ChatService $chat, private OrderService $orders)
    {
    }

    /** @param array{category:?int,title:string,description:?string,budget:?int,city_id:?int,is_remote:bool} $d */
    public function create(User $customer, array $d, bool $draft = false): ServiceRequest
    {
        $this->guardCustomer($customer, $draft);

        if ($draft) {
            $this->guardDraft($d);
        } else {
            $this->guardPublish($customer, $d);
        }

        // Опубликованная заявка сначала идёт на проверку администратору; на доску — после одобрения
        $r = ServiceRequest::create($this->fields($d) + [
            'customer_id' => $customer->id,
            'status' => $draft ? 'draft' : 'pending',
            'expires_at' => null,
        ]);

        if (! $draft) {
            rescue(fn () => app(AdminNotificationService::class)->requestPublished($r), report: false);
        }

        return $r;
    }

    /** Сохранить изменения. Черновик можно сохранить как черновик или опубликовать ($publish). */
    public function update(ServiceRequest $request, User $customer, array $d, bool $publish = false): void
    {
        abort_unless($request->customer_id === $customer->id, 403);

        if (! in_array($request->status, ['open', 'draft', 'pending'], true)) {
            throw new DomainException('Заявку можно менять, пока она принимает отклики.');
        }

        if ($request->status === 'draft' && ! $publish) {
            $this->guardDraft($d);
            $request->update($this->fields($d));

            return;
        }

        if ($request->status === 'draft') {
            $this->guardCustomer($customer, false);
            $this->guardPublish($customer, $d);
            $request->update($this->fields($d) + ['status' => 'pending', 'expires_at' => null, 'moderation_note' => null]);
            rescue(fn () => app(AdminNotificationService::class)->requestPublished($request), report: false);

            return;
        }

        $this->guardText($d['title'], (string) $d['description']);
        $this->guardCategory((string) $d['category']);
        $fields = $this->fields($d);
        // Изменили текст опубликованной заявки — снова на проверку (уже полученные отклики сохраняются)
        $textChanged = $request->status === 'open' && ($fields['title'] !== $request->title || (string) $fields['description'] !== (string) $request->description);
        $request->update($fields + ($textChanged ? ['status' => 'pending'] : []));
        if ($textChanged) {
            rescue(fn () => app(AdminNotificationService::class)->requestPublished($request), report: false);
        }
    }

    /** Опубликовать сохранённый черновик как есть. */
    public function publish(ServiceRequest $request, User $customer): void
    {
        abort_unless($request->customer_id === $customer->id, 403);

        if ($request->status !== 'draft') {
            return;
        }

        $this->update($request, $customer, [
            'category' => $request->service_category_id, 'title' => $request->title, 'description' => $request->description,
            'budget' => $request->budget_kopecks, 'city_id' => $request->city_id, 'is_remote' => $request->is_remote,
        ], true);
    }

    public function deleteDraft(ServiceRequest $request, User $customer): void
    {
        abort_unless($request->customer_id === $customer->id, 403);

        if ($request->status === 'draft') {
            $request->delete();
        }
    }

    private function fields(array $d): array
    {
        return [
            'service_category_id' => ! empty($d['category']) ? (string) $d['category'] : null,
            'title' => \App\Support\Profanity::clean(trim($d['title'])),
            'description' => isset($d['description']) ? \App\Support\Profanity::clean(trim((string) $d['description'])) : null,
            'budget_kopecks' => $d['budget'] ?? null,
            'city_id' => $d['city_id'] ?? null,
            'city' => ! empty($d['city_id']) ? GeoCity::find($d['city_id'])?->name : null,
            'is_remote' => (bool) ($d['is_remote'] ?? false),
        ];
    }

    private function guardCustomer(User $customer, bool $draft): void
    {
        if (! $customer->isCustomer()) {
            throw new DomainException('Размещать заявки могут зарегистрированные заказчики.');
        }

        if (! $draft && ! $customer->hasVerifiedEmail()) {
            throw new DomainException('Подтвердите email, чтобы разместить заявку.');
        }
    }

    /** Черновик: достаточно названия, остальное можно дописать позже. Ссылки всё равно запрещены. */
    private function guardDraft(array $d): void
    {
        if (mb_strlen(trim($d['title'])) < 3) {
            throw new DomainException('Для черновика укажите хотя бы название (от 3 символов).');
        }
        if (LinkGuard::contains($d['title']) || LinkGuard::contains((string) ($d['description'] ?? ''))) {
            throw new DomainException('В заявках запрещены: сайты, телефоны, номера карт, мессенджеры, «сбп» и переводы вне сайта. Общайтесь с исполнителями в чате.');
        }
    }

    /** Полные проверки перед выходом на доску + суточный лимит и лимит открытых заявок (черновики не считаются). */
    private function guardPublish(User $customer, array $d): void
    {
        $this->guardText($d['title'], (string) ($d['description'] ?? ''));
        $this->guardCategory((string) ($d['category'] ?? ''));

        if (empty($d['is_remote']) && empty($d['city_id'])) {
            throw new DomainException('Укажите город или отметьте «Можно удалённо».');
        }

        $key = 'request-create:'.$customer->id;
        if (RateLimiter::tooManyAttempts($key, (int) config('slonj.requests.create_per_day', 10))) {
            throw new DomainException('Сегодня вы уже разместили много заявок. Попробуйте завтра.');
        }

        $open = ServiceRequest::where('customer_id', $customer->id)
            ->where(fn ($q) => $q->onBoard()->orWhere('status', 'pending'))->count();
        if ($open >= (int) config('slonj.requests.max_open', 10)) {
            throw new DomainException('Открытых заявок уже максимум. Закройте или отмените ненужные.');
        }

        RateLimiter::hit($key, 86400);
    }

    /** Администратор одобрил заявку: на доску на обычный срок, заказчику — уведомление. */
    public function approve(ServiceRequest $request): void
    {
        if ($request->status !== 'pending') {
            return;
        }
        $request->update(['status' => 'open', 'moderation_note' => null,
            'expires_at' => $request->expires_at && $request->expires_at->isFuture() ? $request->expires_at : now()->addDays((int) config('slonj.requests.days', 21))]);
        rescue(fn () => app(\App\Services\Notifier::class)->notify($request->customer, 'info', 'Заявка опубликована',
            '«'.$request->title.'» прошла проверку и появилась на доске заявок. Исполнители смогут откликнуться.', \App\Support\LegacyRoute::url('me.requests.show', $request)), report: false);
    }

    /** Администратор вернул заявку на доработку: она становится черновиком с причиной, заказчику — уведомление. */
    public function reject(ServiceRequest $request, string $note): void
    {
        if ($request->status !== 'pending') {
            return;
        }
        $request->update(['status' => 'draft', 'moderation_note' => $note, 'expires_at' => null]);
        rescue(fn () => app(\App\Services\Notifier::class)->notify($request->customer, 'info', 'Заявку нужно исправить',
            '«'.$request->title.'» не прошла проверку: '.$note.' Исправьте заявку и опубликуйте снова.', \App\Support\LegacyRoute::url('me.requests')), report: false);
    }

    public function cancel(ServiceRequest $request, User $customer): void
    {
        abort_unless($request->customer_id === $customer->id, 403);

        if (ServiceOrder::where('service_request_id', $request->id)->whereIn('status', ['proposed', 'in_progress', 'review'])->exists()) {
            throw new DomainException('По заявке есть незавершённый заказ. Сначала завершите или отмените его.');
        }

        if (in_array($request->status, ['closed', 'cancelled'], true)) {
            return;
        }

        $request->update(['status' => 'cancelled']);
    }

    /** Заказчик сам отмечает заявку выполненной (например, её уже выполнили раньше срока). */
    public function complete(ServiceRequest $request, User $customer): void
    {
        abort_unless($request->customer_id === $customer->id, 403);

        if (ServiceOrder::where('service_request_id', $request->id)->whereIn('status', ['proposed', 'in_progress', 'review'])->exists()) {
            throw new DomainException('По заявке есть незавершённый заказ. Сначала завершите или отмените его.');
        }

        if (! in_array($request->status, ['open', 'in_progress'], true)) {
            throw new DomainException('Отметить выполненной можно только активную заявку.');
        }

        $request->update(['status' => 'closed']);
    }

    /** Продление срока (или повторная публикация после окончания): срок начинается заново, место заявки на доске не меняется. */
    public function renew(ServiceRequest $request, User $customer): void
    {
        abort_unless($request->customer_id === $customer->id, 403);

        if ($request->status !== 'open') {
            throw new DomainException('Опубликовать снова можно только заявку, которая принимала отклики.');
        }

        $request->update(['expires_at' => now()->addDays((int) config('slonj.requests.days', 21))]);
    }

    /** Исполнитель откликается: создаётся беседа с заказчиком, текст отклика становится первым сообщением. */
    public function respond(User $executor, ServiceRequest $request, string $message, ?int $priceKopecks): RequestResponse
    {
        $profile = $executor->executorProfile;

        if (! $executor->isExecutor() || ! $profile || $profile->status !== 'approved') {
            throw new DomainException('Откликаться могут исполнители с одобренным профилем.');
        }

        if ($request->customer_id === $executor->id) {
            throw new DomainException('Нельзя откликаться на собственную заявку.');
        }

        $service = ExecutorService::published()->where('executor_profile_id', $profile->id)->orderBy('sort')->first();
        if (! $service) {
            throw new DomainException('Чтобы откликаться на заявки, опубликуйте хотя бы одну услугу.');
        }

        if (! $request->isOnBoard()) {
            throw new DomainException('Заявка больше не принимает отклики.');
        }

        $message = trim($message);
        if (mb_strlen($message) < 10) {
            throw new DomainException('Напишите отклик подробнее (не короче 10 символов).');
        }
        if (mb_strlen($message) > 1500) {
            throw new DomainException('Отклик не длиннее 1500 символов.');
        }
        if (LinkGuard::contains($message)) {
            throw new DomainException('В откликах запрещены: сайты, телефоны, номера карт, мессенджеры, «сбп» и переводы вне сайта.');
        }
        if ($priceKopecks !== null && $priceKopecks <= 0) {
            $priceKopecks = null;
        }

        return DB::transaction(function () use ($profile, $request, $message, $priceKopecks, $executor, $service) {
            $locked = ServiceRequest::whereKey($request->id)->lockForUpdate()->first();

            if ($locked->responses_count >= (int) config('slonj.requests.max_responses', 30)) {
                throw new DomainException('На эту заявку уже набралось максимум откликов.');
            }

            if (RequestResponse::where('service_request_id', $request->id)->where('executor_profile_id', $profile->id)->exists()) {
                throw new DomainException('Вы уже откликнулись на эту заявку.');
            }

            $customer = $locked->customer;
            $conv = Conversation::firstOrCreate(
                ['customer_id' => $customer->id, 'executor_profile_id' => $profile->id],
                ['executor_user_id' => $executor->id, 'executor_service_id' => $service->id],
            );

            $this->chat->notice($conv, "Отклик на заявку «{$locked->title}»".($priceKopecks ? ', цена '.\App\Support\Money::format($priceKopecks) : '').'.');
            $this->chat->send($conv->refresh(), $executor, $message, $service->id);

            $response = RequestResponse::create([
                'service_request_id' => $request->id,
                'executor_profile_id' => $profile->id,
                'conversation_id' => $conv->id,
                'message' => \App\Support\Profanity::clean($message),
                'price_kopecks' => $priceKopecks,
            ]);

            $locked->increment('responses_count');

            return $response;
        });
    }

    /** Заказчик выбирает исполнителя: оформляется заказ, исполнитель его принимает или отклоняет. */
    public function choose(User $customer, RequestResponse $response): ServiceOrder
    {
        $request = $response->request;
        abort_unless($request->customer_id === $customer->id, 403);

        if (! in_array($request->status, ['open'], true) || $request->is_blocked) {
            throw new DomainException('По этой заявке исполнитель уже выбран или она закрыта.');
        }

        $conv = Conversation::findOrFail($response->conversation_id);

        $order = $this->orders->create($customer, $conv, $request->title, $response->price_kopecks ?? $request->budget_kopecks, $request);

        $response->update(['status' => 'chosen']);

        return $order;
    }

    private function guardText(string $title, string $description): void
    {
        if (mb_strlen(trim($title)) < 5) {
            throw new DomainException('Название заявки не короче 5 символов.');
        }
        if (mb_strlen(trim($description)) < 30) {
            throw new DomainException('Опишите задачу подробнее (не короче 30 символов).');
        }
        if (LinkGuard::contains($title) || LinkGuard::contains($description)) {
            throw new DomainException('В заявках запрещены: сайты, телефоны, номера карт, мессенджеры, «сбп» и переводы вне сайта. Общайтесь с исполнителями в чате.');
        }
    }

    private function guardCategory(string $id): void
    {
        if (! ServiceCategory::where('id', $id)->where('is_active', true)->whereNotNull('parent_id')->exists()) {
            throw new DomainException('Выберите подкатегорию из списка.');
        }
    }
}
