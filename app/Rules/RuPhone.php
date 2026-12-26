<?php

namespace App\Rules;

use App\Support\Phone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class RuPhone implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (Phone::normalize((string) $value) === null) {
            $fail('Укажите российский номер телефона, например +7 912 345-67-89.');
        }
    }
}
