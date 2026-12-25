<?php

namespace App\Livewire\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Регистрация')]
class Register extends Component
{
    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function register()
    {
        $data = $this->validate([
            'name' => ['required', 'string', 'max:80'],
            'email' => ['required', 'email', 'max:190', 'unique:users,email'],
            'phone' => ['nullable', 'string', 'regex:/^[\d\s\+\-\(\)]{6,20}$/'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [], ['name' => 'имя', 'phone' => 'телефон', 'password' => 'пароль']);

        $user = User::create($data);
        Auth::login($user, true);
        session()->regenerate();

        return $this->redirect(session()->pull('url.intended', route('listings.create')));
    }

    public function render()
    {
        return view('livewire.auth.register');
    }
}
