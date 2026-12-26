<?php

namespace App\Livewire\Cabinet;

use App\Livewire\Concerns\RequiresCompany;
use App\Models\SupportMessage;
use App\Models\SupportThread;
use App\Models\Vacancy;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Поддержка')]
class SupportChat extends Component
{
    use \App\Livewire\Concerns\SkipsIdlePoll;

    use RequiresCompany, \App\Livewire\Concerns\SupportAttachment;

    public string $body = '';
    public $vacancy_id = '';

    protected function rules(): array
    {
        return [
            'body' => 'required_without:image|nullable|string|min:2|max:2000',
            ...$this->imageRules(),
            'vacancy_id' => [
                'nullable', 'ulid',
                Rule::exists('vacancies', 'id')->where('company_id', $this->company()->id)->whereNull('deleted_at'),
            ],
        ];
    }

    public function send(): void
    {
        $company = $this->company();
        $key = 'support-send:'.$company->id;

        if (RateLimiter::tooManyAttempts($key, 10)) {
            $this->addError('body', 'Слишком много сообщений подряд. Подождите минуту.');
            return;
        }

        $this->dropMissingUploads('image');
        $this->validate(null, $this->imageMessages());
        RateLimiter::hit($key, 60);

        $stored = null;

        try {
        DB::transaction(function () use ($company, &$stored) {
            $thread = SupportThread::firstOrCreate(['company_id' => $company->id]);
            $stored = $this->storeSupportImage($thread);

            SupportMessage::create([
                'support_thread_id' => $thread->id,
                'user_id' => auth()->id(),
                'is_admin' => false,
                'vacancy_id' => $this->vacancy_id === '' || $this->vacancy_id === null ? null : $this->vacancy_id,
                'body' => trim($this->body),
                'image_path' => $stored,
            ]);

            $thread->update(['last_message_at' => now()]);
            $thread->increment('admin_unread_count');
        });
        } catch (\DomainException $e) {
            $this->deleteSupportImage($stored);
            $this->addError('image', $e->getMessage());
            return;
        }

        $this->reset('body', 'vacancy_id', 'image');
        $this->dispatch('support-sent');
    }

    /** Ветка поддержки: новые сообщения и ответы админа. */
    protected function pollSignature(): string
    {
        $t = SupportThread::where('company_id', $this->company()->id)->first(['id', 'updated_at', 'last_message_at']);

        return $t ? $t->id.'|'.$t->updated_at.'|'.$t->last_message_at.'|'.$t->messages()->max('id') : '-';
    }

    public function render()
    {
        $thread = SupportThread::where('company_id', $this->company()->id)->first();

        if ($thread && $thread->company_unread_count > 0) {
            $thread->update(['company_unread_count' => 0]);
        }

        $this->rememberPollSig();

        return view('livewire.cabinet.support-chat', [
            'messages' => $thread ? $thread->messages()->with('vacancy')->orderBy('id')->get() : collect(),
            'vacancies' => Vacancy::where('company_id', $this->company()->id)->orderByDesc('id')->get(['id', 'title']),
        ]);
    }
}
