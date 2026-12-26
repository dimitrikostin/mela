<?php

namespace App\Support;

/**
 * Оформление писем: одна гамма — тема сайта «Неон» (вариант B: тёмная шапка с градиентом, как на главной, зелёные акценты).
 * Раньше гамм было много и они выбирались в админке; выбор убран, ключи настроек больше не читаются.
 */
class MailPalettes
{
    public const DEFAULT = 'neon';

    /** Оставлено для совместимости с предпросмотром писем. */
    public static ?string $override = null;

    /**
     * p — основной (кнопка), p2 — акцент (".ru", подпись в шапке), head/head2/head3 — шапка: ровный цвет и точки градиента,
     * bg — фон вокруг письма, border — рамка, soft/softBorder — плашки и ячейка кода, ink — заголовки, text — текст, muted — мелкий текст.
     */
    public static function all(): array
    {
        return [
            'neon' => [
                'name' => 'Неон',
                'p' => '#3f7d0a', 'p2' => '#7cc93a',
                'head' => '#2a2538', 'head2' => '#3a2c5e', 'head3' => '#1f3a2e', 'onHead' => '#a9a3b8',
                'bg' => '#f5f5f4', 'border' => '#e2e0e8', 'soft' => '#f3f1f8', 'softBorder' => '#e2e0e8',
                'ink' => '#23202c', 'text' => '#2f2b3a', 'muted' => '#5c5866', 'digit' => '#2a2538',
                // старые ключи — на случай, если где-то ещё используются
                'band2' => '#3a2c5e', 'onBand' => '#7cc93a',
            ],
        ];
    }

    public static function names(): array
    {
        return array_map(fn ($p) => $p['name'], self::all());
    }

    public static function currentKey(): string
    {
        return self::DEFAULT;
    }

    public static function current(): array
    {
        return self::all()[self::DEFAULT];
    }
}
