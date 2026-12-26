<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class Inn implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $inn = (string) $value;

        if (! preg_match('/^(\d{10}|\d{12})$/', $inn) || ! self::checksum($inn)) {
            $fail('Некорректный ИНН: проверьте цифры (10 знаков для организаций, 12 для ИП).');
        }
    }

    public static function checksum(string $inn): bool
    {
        $d = array_map('intval', str_split($inn));
        $calc = function (array $coef) use ($d): int {
            $sum = 0;
            foreach ($coef as $i => $c) {
                $sum += $c * $d[$i];
            }
            return ($sum % 11) % 10;
        };

        if (strlen($inn) === 10) {
            return $calc([2, 4, 10, 3, 5, 9, 4, 6, 8]) === $d[9];
        }

        return $calc([7, 2, 4, 10, 3, 5, 9, 4, 6, 8]) === $d[10]
            && $calc([3, 7, 2, 4, 10, 3, 5, 9, 4, 6, 8]) === $d[11];
    }
}
