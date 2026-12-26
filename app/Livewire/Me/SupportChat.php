<?php

namespace App\Livewire\Me;

use App\Models\SupportMessage;
use App\Models\SupportThread;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Чат с поддержкой для исполнителей и заказчиков. */
#[Layout('components.layouts.app')]
#[Title('Поддержка')]
class SupportChat extends Component
{
    use \App\Livewire\Concerns\SkipsIdlePoll;

    use \App\Livewire\Concerns\SupportAttachment;

    public string $body = '';

    /** О чём обращение: '' или «service:id», «work:id», «request:id» — только свои */
    public string $subject = '';

    public const SUBJECT_LABELS = ['service' => 'Услуга', 'work' => 'Работа', 'request' => 'Заявка', 'payment' => 'Платёж'];

    /** @return array<string, array<string,string>> группа => [ключ => название] */
    public function subjects(): array
    {
        $user = auth()->user();
        $out = [];
        if ($profile = $user->executorProfile) {
            $out['Услуги'] = $profile->services()->latest('id')->limit(100)->get(['id', 'title'])->mapWithKeys(fn ($x) => ['service:'.$x->id => (string) $x->title])->all();
            // Оплаты размещения — чтобы обращение о возврате сразу было привязано к платежу
            $out['Платежи'] = \App\Models\ExecutorPayment::where('executor_profile_id', $profile->id)->whereIn('status', ['paid', 'partially_refunded', 'refunded'])
                ->with('service')->latest('created_at')->limit(50)->get()
                ->mapWithKeys(fn ($x) => ['payment:'.$x->id => \App\Services\InvoiceService::number($x).' от '.$x->created_at->format('d.m.Y').', '.\App\Support\Money::format($x->amount_kopecks)
                    .' — '.($x->service?->title ?? ($x->meta['service_title'] ?? 'услуга'))])->all();
            $out['Работы'] = $profile->works()->latest('id')->limit(100)->get(['id', 'title'])->mapWithKeys(fn ($x) => ['work:'.$x->id => (string) $x->title])->all();
        }
        $out['Заявки'] = \App\Models\ServiceRequest::where('customer_id', $user->id)->where('status', '!=', 'draft')->latest('id')->limit(100)->get(['id', 'title'])
            ->mapWithKeys(fn ($x) => ['request:'.$x->id => (string) $x->title])->all();

        return array_filter($out);
    }

    public function mount(): void
    {
        abort_unless(auth()->user()?->isExecutor() || auth()->user()?->isCustomer(), 403);
    }

    public function send(): void
    {
        $user = auth()->user();
        $key = 'support-send:u'.$user->id;

        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('body', 'Слишком много сообщений подряд. Подождите минуту.');
            return;
        }

        $this->dropMissingUploads('image');
        $this->validate(['body' => 'required_without:image|nullable|string|min:2|max:2000', ...$this->imageRules()], [
            'body.required_without' => 'Введите сообщение или приложите скриншот.', 'body.min' => 'Сообщение слишком короткое.', 'body.max' => 'Не длиннее 2000 символов.',
        ] + $this->imageMessages());
        RateLimiter::hit($key, 60);

        // Выбрать можно только своё: проверяем по списку, который строится от текущего пользователя
        $subjectTitle = null;
        [$subjectType, $subjectId] = [null, null];
        if ($this->subject !== '') {
            foreach ($this->subjects() as $items) {
                if (isset($items[$this->subject])) {
                    $subjectTitle = mb_substr($items[$this->subject], 0, 200);
                    [$subjectType, $subjectId] = explode(':', $this->subject, 2);
                }
            }
            if ($subjectTitle === null) {
                $this->addError('subject', 'Выберите из списка.');

                return;
            }
        }

        $stored = null;

        try {
        DB::transaction(function () use ($user, &$stored, $subjectType, $subjectId, $subjectTitle) {
            $thread = SupportThread::firstOrCreate(['user_id' => $user->id], ['kind' => $user->role]);
            $stored = $this->storeSupportImage($thread);

            SupportMessage::create([
                'support_thread_id' => $thread->id,
                'user_id' => $user->id,
                'is_admin' => false,
                'body' => trim($this->body),
                'image_path' => $stored,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'subject_title' => $subjectTitle,
            ]);

            $thread->update(['last_message_at' => now()]);
            $thread->increment('admin_unread_count');
        });
        } catch (\DomainException $e) {
            $this->deleteSupportImage($stored);
            $this->addError('image', $e->getMessage());
            return;
        }

        $this->reset('body', 'image', 'subject');
        $this->dispatch('support-sent');
    }

    /** Ветка поддержки: новые сообщения и ответы админа. */
    protected function pollSignature(): string
    {
        $t = SupportThread::where('user_id', auth()->id())->first(['id', 'updated_at', 'last_message_at']);

        return $t ? $t->id.'|'.$t->updated_at.'|'.$t->last_message_at.'|'.$t->messages()->max('id') : '-';
    }

    public function render()
    {
        $thread = SupportThread::where('user_id', auth()->id())->first();

        if ($thread && $thread->company_unread_count > 0) {
            $thread->update(['company_unread_count' => 0]);
        }

        $this->rememberPollSig();

        return view('livewire.me.support-chat', [
            'messages' => $thread ? $thread->messages()->orderBy('id')->get() : collect(),
            'subjects' => $this->subjects(),
        ]);
    }
}
