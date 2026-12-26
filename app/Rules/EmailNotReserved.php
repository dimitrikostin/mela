<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Почта удалённого аккаунта, данные которого ещё не уничтожены, занята для регистрации. */
class EmailNotReserved implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $email = mb_strtolower(trim((string) $value));

        if ($email !== '' && User::onlyTrashed()->whereRaw('lower(email) = ?', [$email])->exists()) {
            $fail('Эту почту нельзя использовать для регистрации. Укажите другой адрес или напишите в поддержку.');
        }
    }
}
