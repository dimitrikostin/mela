<?php

namespace App\Livewire\Concerns;

trait Flashes
{
    public string $flash = '';
    public string $flashType = 'ok';

    /** Компоненты, где сообщение вверху страницы, переопределяют метод и получают прокрутку вверх. */
    protected function scrollsOnFlash(): bool
    {
        return false;
    }

    protected function ok(string $message): void
    {
        $this->flash = $message;
        $this->flashType = 'ok';
        $this->scrollIfNeeded();
    }

    protected function fail(string $message): void
    {
        $this->flash = $message;
        $this->flashType = 'danger';
        $this->scrollIfNeeded();
    }

    private function scrollIfNeeded(): void
    {
        if ($this->scrollsOnFlash()) {
            $this->dispatch('scroll-top');
        }
    }
}
