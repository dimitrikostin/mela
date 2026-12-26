<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\Flashes;
use App\Livewire\Concerns\RequiresAdmin;
use App\Models\AccessLog;
use App\Models\LogReview;
use App\Models\PdIncident;
use App\Models\PdRequest;
use App\Support\Journals as J;
use Carbon\Carbon;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

/** Электронные журналы по защите персональных данных: обращения, инциденты, просмотр журнала доступа. */
#[Title('Журналы ПДн')]
class Journals extends Component
{
    use RequiresAdmin, Flashes;

    #[Url]
    public string $tab = 'requests';

    #[Url]
    public string $period = 'month';

    #[Url]
    public string $from = '';

    #[Url]
    public string $to = '';

    public bool $formOpen = false;
    public ?string $editingId = null;
    public array $f = [];

    public function updatedTab(): void
    {
        $this->close();
    }

    public function close(): void
    {
        $this->formOpen = false;
        $this->editingId = null;
        $this->f = [];
        $this->resetErrorBag();
    }

    public function newEntry(): void
    {
        $this->editingId = null;
        $now = now()->format('Y-m-d\TH:i');
        $this->f = match ($this->tab) {
            'requests' => ['received_at' => $now, 'subject' => '', 'channel' => 'email', 'kind' => 'access', 'content' => '', 'deadline_at' => '', 'answered_at' => '', 'result' => ''],
            'incidents' => ['detected_at' => $now, 'description' => '', 'data_scope' => '', 'cause' => '', 'rkn_notified_at' => '', 'rkn_result_at' => '', 'measures' => '', 'status' => 'open'],
            default => ['reviewed_at' => $now, 'period_from' => now()->subDays(6)->toDateString(), 'period_to' => now()->toDateString(), 'findings' => '', 'measures' => ''],
        };
        if ($this->tab === 'reviews') {
            $this->fillSummary();
        }
        $this->formOpen = true;
    }

    public function edit(string $id): void
    {
        $dt = fn ($v) => $v ? $v->format('Y-m-d\TH:i') : '';
        $d = fn ($v) => $v ? $v->format('Y-m-d') : '';

        if ($this->tab === 'requests') {
            $r = PdRequest::findOrFail($id);
            $this->f = ['received_at' => $dt($r->received_at), 'subject' => $r->subject, 'channel' => $r->channel, 'kind' => $r->kind, 'content' => (string) $r->content, 'deadline_at' => $d($r->deadline_at), 'answered_at' => $dt($r->answered_at), 'result' => (string) $r->result];
        } elseif ($this->tab === 'incidents') {
            $r = PdIncident::findOrFail($id);
            $this->f = ['detected_at' => $dt($r->detected_at), 'description' => $r->description, 'data_scope' => (string) $r->data_scope, 'cause' => (string) $r->cause, 'rkn_notified_at' => $dt($r->rkn_notified_at), 'rkn_result_at' => $dt($r->rkn_result_at), 'measures' => (string) $r->measures, 'status' => $r->status];
        } else {
            $r = LogReview::findOrFail($id);
            $this->f = ['reviewed_at' => $dt($r->reviewed_at), 'period_from' => $d($r->period_from), 'period_to' => $d($r->period_to), 'findings' => (string) $r->findings, 'measures' => (string) $r->measures];
        }
        $this->editingId = $id;
        $this->formOpen = true;
    }

    /** Сводка из журнала доступа за выбранный период просмотра: черновик текста «что выявлено». */
    public function fillSummary(): void
    {
        try {
            $from = Carbon::createFromFormat('Y-m-d', (string) ($this->f['period_from'] ?? ''))->startOfDay();
            $to = Carbon::createFromFormat('Y-m-d', (string) ($this->f['period_to'] ?? ''))->endOfDay();
        } catch (\Throwable) {
            $this->addError('f.period_from', 'Укажите период.');
            return;
        }

        $count = fn (string $event) => AccessLog::whereBetween('created_at', [$from, $to])->where('event', $event)->count();
        $total = AccessLog::whereBetween('created_at', [$from, $to])->count();
        $this->f['findings'] = $this->stamp($from, $to)." Записей в журнале: {$total}; неудачных входов: {$count('login.fail')}; неверных кодов: {$count('2fa.fail')}; просмотров переписки администратором: {$count('admin.chat')}; выгрузок: {$count('admin.export')}; удалений данных: {$count('admin.delete')}. Подозрительной активности не выявлено. Отклонений от обычной картины не зафиксировано, меры не требуются. Просмотрел: {$this->reviewerName()}";
        $this->f['measures'] = 'Не требуются.';
        $this->resetErrorBag('f.period_from');
    }

    /** Короткий шаблон записи, когда в журнале ничего подозрительного: «13.11.2026. Просмотрен журнал доступа за 06.11–13.11.2026. Аномалий не выявлено. Меры: не требуются. Просмотрел: …» */
    public function fillClean(): void
    {
        try {
            $from = Carbon::createFromFormat('Y-m-d', (string) ($this->f['period_from'] ?? ''))->startOfDay();
            $to = Carbon::createFromFormat('Y-m-d', (string) ($this->f['period_to'] ?? ''))->endOfDay();
        } catch (\Throwable) {
            $this->addError('f.period_from', 'Укажите период.');
            return;
        }

        $this->f['findings'] = $this->stamp($from, $to).' Аномалий не выявлено. Меры: не требуются. Просмотрел: '.$this->reviewerName();
        $this->f['measures'] = 'Не требуются.';
        $this->resetErrorBag('f.period_from');
    }

    private function stamp(Carbon $from, Carbon $to): string
    {
        return now()->format('d.m.Y').'. Просмотрен журнал доступа за '.$from->format('d.m').'–'.$to->format('d.m.Y').'.';
    }

    /** Кто просмотрел: переменная PDN_ADMIN в .env (ФИО ответственного), иначе имя администратора. */
    private function reviewerName(): string
    {
        return (string) (config('slonj.pdn_admin') ?: auth()->user()?->name);
    }

    public function save(): void
    {
        $nullable = fn (string $k) => ($this->f[$k] ?? '') === '' ? null : $this->f[$k];

        if ($this->tab === 'requests') {
            $this->validate([
                'f.received_at' => 'required|date', 'f.subject' => 'required|string|max:255',
                'f.channel' => 'required|in:'.implode(',', array_keys(J::CHANNELS)), 'f.kind' => 'required|in:'.implode(',', array_keys(J::KINDS)),
                'f.content' => 'nullable|string|max:3000', 'f.deadline_at' => 'nullable|date', 'f.answered_at' => 'nullable|date', 'f.result' => 'nullable|string|max:3000',
            ], [], $this->names());
            $received = Carbon::parse($this->f['received_at']);
            $data = [
                'received_at' => $received, 'subject' => trim($this->f['subject']), 'channel' => $this->f['channel'], 'kind' => $this->f['kind'],
                'content' => $nullable('content'), 'deadline_at' => $nullable('deadline_at') ?? J::addWorkdays($received, 10)->toDateString(),
                'answered_at' => $nullable('answered_at'), 'result' => $nullable('result'),
            ];
            $model = $this->editingId ? PdRequest::findOrFail($this->editingId) : new PdRequest(['created_by' => auth()->id()]);
        } elseif ($this->tab === 'incidents') {
            $this->validate([
                'f.detected_at' => 'required|date', 'f.description' => 'required|string|max:3000', 'f.data_scope' => 'nullable|string|max:255', 'f.cause' => 'nullable|string|max:3000',
                'f.rkn_notified_at' => 'nullable|date', 'f.rkn_result_at' => 'nullable|date', 'f.measures' => 'nullable|string|max:3000', 'f.status' => 'required|in:open,closed',
            ], [], $this->names());
            $data = [
                'detected_at' => Carbon::parse($this->f['detected_at']), 'description' => trim($this->f['description']), 'data_scope' => $nullable('data_scope'), 'cause' => $nullable('cause'),
                'rkn_notified_at' => $nullable('rkn_notified_at'), 'rkn_result_at' => $nullable('rkn_result_at'), 'measures' => $nullable('measures'), 'status' => $this->f['status'],
            ];
            $model = $this->editingId ? PdIncident::findOrFail($this->editingId) : new PdIncident(['created_by' => auth()->id()]);
        } else {
            $this->validate([
                'f.reviewed_at' => 'required|date', 'f.period_from' => 'required|date', 'f.period_to' => 'required|date|after_or_equal:f.period_from',
                'f.findings' => 'nullable|string|max:3000', 'f.measures' => 'nullable|string|max:3000',
            ], [], $this->names());
            $data = [
                'reviewed_at' => Carbon::parse($this->f['reviewed_at']), 'period_from' => $this->f['period_from'], 'period_to' => $this->f['period_to'],
                'findings' => $nullable('findings'), 'measures' => $nullable('measures'),
            ];
            $model = $this->editingId ? LogReview::findOrFail($this->editingId) : new LogReview(['reviewer_id' => auth()->id()]);
        }

        $isNew = ! $model->exists;
        $model->fill($data)->save();
        AccessLog::record('admin.journal', null, $this->tab, $model->id, ['action' => $isNew ? 'create' : 'update']);

        $this->close();
        $this->ok($isNew ? 'Запись добавлена в журнал.' : 'Запись обновлена.');
    }

    private function names(): array
    {
        return [
            'f.received_at' => 'дата получения', 'f.subject' => 'кто обратился', 'f.channel' => 'канал', 'f.kind' => 'вид обращения', 'f.content' => 'содержание',
            'f.deadline_at' => 'срок ответа', 'f.answered_at' => 'дата ответа', 'f.result' => 'результат', 'f.detected_at' => 'дата выявления', 'f.description' => 'описание',
            'f.data_scope' => 'данные и субъекты', 'f.cause' => 'причина', 'f.rkn_notified_at' => 'дата уведомления РКН', 'f.rkn_result_at' => 'дата итогов расследования',
            'f.measures' => 'меры', 'f.status' => 'статус', 'f.reviewed_at' => 'дата просмотра', 'f.period_from' => 'начало периода', 'f.period_to' => 'конец периода', 'f.findings' => 'что выявлено',
        ];
    }

    public function render()
    {
        if (! isset(J::TABS[$this->tab])) {
            $this->tab = 'requests';
        }

        $error = null;
        $data = ['title' => J::TITLES[$this->tab], 'headers' => [], 'rows' => [], 'total' => 0];
        try {
            [$from, $to] = J::range($this->period, $this->from, $this->to);
            $data = J::data($this->tab, $from, $to, 300);
        } catch (\InvalidArgumentException $e) {
            $error = $e->getMessage();
        }

        $lastReview = LogReview::max('reviewed_at');
        $lastReview = $lastReview ? Carbon::parse($lastReview) : null;

        return view('livewire.admin.journals', [
            'data' => $data,
            'rows' => array_reverse($data['rows']),
            'error' => $error,
            'lastReview' => $lastReview,
            'reviewOverdue' => ! $lastReview || $lastReview->lt(now()->subDays(7)),
            'pdfQuery' => ['period' => $this->period, 'from' => $this->from, 'to' => $this->to],
        ]);
    }
}
