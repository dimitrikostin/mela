<?php

namespace App\Support;

/** Сравнение двух текстов по словам: возвращает HTML «было» и «стало» с подсветкой отличий. */
class TextDiff
{
    /** @return array{0:string,1:string} */
    public static function sides(string $old, string $new): array
    {
        $a = self::words($old);
        $b = self::words($new);

        $n = count($a);
        $m = count($b);
        $pre = 0;
        while ($pre < $n && $pre < $m && trim($a[$pre]) === trim($b[$pre])) {
            $pre++;
        }
        $suf = 0;
        while ($suf < $n - $pre && $suf < $m - $pre && trim($a[$n - 1 - $suf]) === trim($b[$m - 1 - $suf])) {
            $suf++;
        }

        $ma = array_slice($a, $pre, $n - $pre - $suf);
        $mb = array_slice($b, $pre, $m - $pre - $suf);
        [$da, $db] = self::lcsMarks($ma, $mb);

        $outA = $outB = '';
        for ($i = 0; $i < $pre; $i++) {
            $outA .= e($a[$i]);
            $outB .= e($b[$i]);
        }
        foreach ($ma as $i => $w) {
            $outA .= $da[$i] ? '<del class="df-del">'.e($w).'</del>' : e($w);
        }
        foreach ($mb as $i => $w) {
            $outB .= $db[$i] ? '<ins class="df-ins">'.e($w).'</ins>' : e($w);
        }
        for ($i = $suf; $i > 0; $i--) {
            $outA .= e($a[$n - $i]);
            $outB .= e($b[$m - $i]);
        }

        return [$outA, $outB];
    }

    /** @return string[] слово вместе с пробелами после него */
    private static function words(string $text): array
    {
        preg_match_all('/\S+\s*|\s+/u', $text, $m);

        return $m[0] ?? [];
    }

    /** @return array{0:bool[],1:bool[]} какие слова удалены (в старом) и добавлены (в новом) */
    private static function lcsMarks(array $a, array $b): array
    {
        $n = count($a);
        $m = count($b);
        $da = array_fill(0, $n, true);
        $db = array_fill(0, $m, true);

        if ($n === 0 || $m === 0 || $n * $m > 2500000) {
            return [$da, $db]; // слишком большой кусок: помечаем целиком
        }

        $ta = array_map('trim', $a);
        $tb = array_map('trim', $b);
        $t = array_fill(0, $n + 1, array_fill(0, $m + 1, 0));
        for ($i = $n - 1; $i >= 0; $i--) {
            for ($j = $m - 1; $j >= 0; $j--) {
                $t[$i][$j] = $ta[$i] === $tb[$j] ? $t[$i + 1][$j + 1] + 1 : max($t[$i + 1][$j], $t[$i][$j + 1]);
            }
        }
        $i = $j = 0;
        while ($i < $n && $j < $m) {
            if ($ta[$i] === $tb[$j]) {
                $da[$i] = false;
                $db[$j] = false;
                $i++;
                $j++;
            } elseif ($t[$i + 1][$j] >= $t[$i][$j + 1]) {
                $i++;
            } else {
                $j++;
            }
        }

        return [$da, $db];
    }
}
