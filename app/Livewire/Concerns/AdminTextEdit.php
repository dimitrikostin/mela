<?php

namespace App\Livewire\Concerns;

use App\Models\AdminAuditLog;
use App\Models\User;
use App\Services\Notifier;

/**
 * Правка текста объявления администратором (опечатки в названии, описании): без повторной модерации,
 * с записью в журнал админа и уведомлением владельцу — что было и что стало.
 */
trait AdminTextEdit
{
    public ?string $editId = null;
    /** @var array<string,string> */
    public array $edit = [];

    public function cancelEdit(): void
    {
        $this->editId = null;
        $this->edit = [];
        $this->resetErrorBag();
    }

    /**
     * @param  array<string,string>  $labels  поле → как назвать его в уведомлении
     */
    protected function applyTextEdit($model, array $labels, ?User $owner, string $what, ?string $url): int
    {
        $changes = [];
        foreach ($labels as $field => $label) {
            $new = trim((string) ($this->edit[$field] ?? ''));
            $old = (string) $model->{$field};
            if ($new !== $old) {
                $changes[$field] = ['label' => $label, 'from' => $old, 'to' => $new];
                $model->{$field} = $new === '' ? null : $new;
            }
        }

        if (! $changes) {
            $this->cancelEdit();

            return 0;
        }

        $model->saveQuietly(); // без событий: правка админа не отправляет объявление на повторную проверку

        AdminAuditLog::create(['admin_id' => auth()->id(), 'action' => 'text.edit', 'subject_type' => class_basename($model), 'subject_id' => (string) $model->getKey(),
            'details' => collect($changes)->map(fn ($c) => ['from' => mb_substr($c['from'], 0, 500), 'to' => mb_substr($c['to'], 0, 500)])->all()]);

        if ($owner) {
            $lines = collect($changes)->map(fn ($c) => mb_strlen($c['to']) > 120 || mb_strlen($c['from']) > 120
                ? $c['label'].': исправлено'
                : $c['label'].': «'.$c['from'].'» → «'.$c['to'].'»')->implode("\n");
            app(Notifier::class)->notify($owner, 'info', 'Администратор исправил '.$what, $lines."\nЕсли что-то не так — напишите в поддержку.", $url);
        }

        \App\Support\Sitemap::flush();
        $this->cancelEdit();

        return count($changes);
    }
}
