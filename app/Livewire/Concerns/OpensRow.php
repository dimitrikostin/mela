<?php

namespace App\Livewire\Concerns;

/** Строка таблицы открывается в окне поверх страницы: id открытой записи хранится в $openId. */
trait OpensRow
{
    public ?string $openId = null;

    public function openRow(string $id): void
    {
        $this->openId = $id;
        $this->resetErrorBag();
    }

    public function closeRow(): void
    {
        $this->openId = null;
        $this->resetErrorBag();
    }
}
