<?php

namespace App\Support;

/**
 * Реквизиты оператора для страниц «Правовые документы» и «Тарифы» (их требует платёжный сервис при подключении).
 * Берутся из .env (OPERATOR_NAME, OPERATOR_INN, OPERATOR_EMAIL), иначе из docs/legal/operator.json, если файл есть на сервере.
 */
class Operator
{
    /** @return array{name:?string,inn:?string,email:?string} */
    public static function info(): array
    {
        $c = (array) config('slonj.operator', []);
        $json = [];
        $file = base_path('docs/legal/operator.json');

        if (is_file($file)) {
            $json = (array) json_decode((string) file_get_contents($file), true);
        }

        $pick = function (string $key, string $jsonKey) use ($c, $json): ?string {
            $v = trim((string) ($c[$key] ?? ''));
            if ($v === '') {
                $v = trim((string) ($json[$jsonKey] ?? ''));
            }

            return $v === '' || str_starts_with($v, '[') ? null : $v; // [ЗАПОЛНИТЕ] — не заполнено
        };

        return ['name' => $pick('name', 'NAME'), 'inn' => $pick('inn', 'INN'), 'email' => $pick('email', 'EMAIL')];
    }
}
