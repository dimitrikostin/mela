<?php

namespace App\Rules;

use App\Models\ExecutorProfile;
use App\Support\Phone;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** Один номер телефона — один профиль исполнителя. */
class UniqueExecutorPhone implements ValidationRule
{
    public function __construct(private ?string $ignoreProfileId = null)
    {
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $hash = ExecutorProfile::hashPhone(Phone::normalize((string) $value));

        if (! $hash) {
            return; // формат проверяет RuPhone
        }

        $taken = ExecutorProfile::where('phone_hash', $hash)
            ->when($this->ignoreProfileId, fn ($q) => $q->where('id', '!=', $this->ignoreProfileId))
            ->exists();

        if ($taken) {
            $fail('Исполнитель с таким номером телефона уже зарегистрирован. Если это ваш номер, войдите в свой аккаунт или напишите в поддержку.');
        }
    }
}
