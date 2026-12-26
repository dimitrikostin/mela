<?php

namespace App\Livewire;

use App\Livewire\Concerns\Flashes;
use App\Services\AccountDeletionService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

/** Раздел «Аккаунт»: скачать свои данные и удалить аккаунт. */
#[Layout('components.layouts.app')]
#[Title('Аккаунт')]
class Account extends Component
{
    use Flashes;

    public bool $deleting = false;
    public string $password = '';
    public string $confirmWord = '';
    public bool $understood = false;

    public function mount(): void
    {
        abort_if(auth()->user()->isAdmin(), 403);
    }

    public function startDelete(): void
    {
        $this->deleting = true;
        $this->reset('password', 'confirmWord', 'understood');
        $this->resetErrorBag();
    }

    public function cancelDelete(): void
    {
        $this->deleting = false;
        $this->reset('password', 'confirmWord', 'understood');
        $this->resetErrorBag();
    }

    public function deleteAccount(AccountDeletionService $service)
    {
        $user = auth()->user();

        $this->validate([
            'password' => 'required|string',
            'confirmWord' => 'required|string',
            'understood' => 'accepted',
        ], [
            'password.required' => 'Введите пароль.',
            'confirmWord.required' => 'Введите слово УДАЛИТЬ.',
            'understood.accepted' => 'Подтвердите, что понимаете последствия.',
        ]);

        if (mb_strtoupper(trim($this->confirmWord)) !== 'УДАЛИТЬ') {
            $this->addError('confirmWord', 'Введите слово УДАЛИТЬ без ошибок.');
            return;
        }
        if (! Hash::check($this->password, $user->password)) {
            $this->addError('password', 'Неверный пароль.');
            return;
        }

        try {
            $service->disable($user);
        } catch (DomainException $e) {
            $this->addError('password', $e->getMessage());
            return;
        }

        Auth::logout();
        session()->invalidate();
        session()->regenerateToken();
        session()->flash('status', 'Аккаунт удалён. Он больше не виден на сайте. Спасибо, что были с нами.');

        return $this->redirect('/', navigate: false);
    }

    public function render()
    {
        $user = auth()->user();

        return view('livewire.account', [
            'blockers' => app(AccountDeletionService::class)->blockers($user),
            'hasCompany' => $user->company()->exists(),
            'hasProfile' => $user->executorProfile()->exists(),
        ]);
    }
}
