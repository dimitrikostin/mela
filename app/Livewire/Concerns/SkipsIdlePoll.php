<?php

namespace App\Livewire\Concerns;

use Livewire\Attributes\Locked;

/**
 * Лёгкое автообновление: в разметке wire:poll.Ns="pollTick". На каждом опросе считается короткий «отпечаток» данных
 * (один-два дешёвых запроса). Если с прошлого раза ничего не изменилось, компонент не перерисовывается
 * (skipRender): не выполняются тяжёлые запросы render() и не гоняется HTML. Изменилось — обычная перерисовка.
 */
trait SkipsIdlePoll
{
    #[Locked]
    public string $pollSig = '';

    /** Отпечаток данных, от которых зависит вид компонента. */
    abstract protected function pollSignature(): string;

    public function pollTick(): void
    {
        $sig = $this->pollSignature();

        if ($sig === $this->pollSig) {
            $this->skipRender();

            return;
        }

        $this->pollSig = $sig;
    }

    /** Вызывается в конце render(): запоминает отпечаток того, что сейчас показано. */
    protected function rememberPollSig(): void
    {
        $this->pollSig = $this->pollSignature();
    }
}
