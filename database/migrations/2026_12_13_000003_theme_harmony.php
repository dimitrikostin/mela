<?php

use App\Support\Themes;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Гармония цветов и мягкий фон.
 * 1) «Вакансии», «Услуги» и «Заявки» у каждой темы теперь соседние оттенки её основного цвета (было: три несвязанных цвета).
 * 2) Чисто белые карточки, поля и шапка (и белый фон страницы у белых тем) получили несколько процентов цвета темы.
 * Значение меняется, только если в теме стоит прежнее: то, что администратор правил руками в «Стилях», не трогается.
 */
return new class extends Migration
{
    /** slug => [переменная => [было, стало]] */
    private const CHANGES = [
        'cream' => ['--surface' => ['#ffffff', '#f9f8f9'], '--header-bg' => ['#ffffff', '#f9f8f9'], '--c-srv' => ['#b28197', '#6b2740'], '--c-req' => ['#8d567f', '#433773']],
        'mint' => ['--surface' => ['#ffffff', '#f7faf9'], '--header-bg' => ['#ffffff', '#f7faf9'], '--c-srv' => ['#5b4bb0', '#0a777c'], '--c-req' => ['#d9680f', '#567433']],
        'tropic' => ['--surface' => ['#ffffff', '#f6fbf9'], '--header-bg' => ['#ffffff', '#f6fbf9'], '--c-vac' => ['#c2185b', '#0b8a4b'], '--c-srv' => ['#c26400', '#0c7e78'], '--c-req' => ['#1e6fd9', '#6a7a03']],
        'berry' => ['--surface' => ['#ffffff', '#fcf7f9'], '--header-bg' => ['#ffffff', '#fcf7f9'], '--c-srv' => ['#c26400', '#b22e00'], '--c-req' => ['#1e6fd9', '#96329b']],
        'night' => ['--c-vac' => ['#a99be6', '#9b8ae0'], '--c-srv' => ['#78c6a4', '#c27cc2'], '--c-req' => ['#e0a768', '#659be6']],
        'tropicnight' => ['--c-vac' => ['#ee8fb0', '#5fcf98'], '--c-srv' => ['#e6b866', '#0ecfcf'], '--c-req' => ['#7fb2ea', '#a3c462']],
        'ruby' => ['--surface' => ['#ffffff', '#fdf7f8'], '--header-bg' => ['#ffffff', '#fdf7f8'], '--c-srv' => ['#0f7a70', '#a35800'], '--c-req' => ['#1e6fd9', '#ba2581']],
        'cherry' => ['--surface' => ['#ffffff', '#fbf7f8'], '--header-bg' => ['#ffffff', '#fbf7f8'], '--c-srv' => ['#0f7a70', '#844002'], '--c-req' => ['#1e6fd9', '#8d236c']],
        'poppy' => ['--surface' => ['#ffffff', '#fdf8f7'], '--header-bg' => ['#ffffff', '#fdf8f7'], '--c-srv' => ['#0f7a70', '#a06300'], '--c-req' => ['#1e6fd9', '#cb3477']],
        'brick' => ['--surface' => ['#ffffff', '#fcf8f8'], '--header-bg' => ['#ffffff', '#fcf8f8'], '--c-srv' => ['#0f7a70', '#8e5502'], '--c-req' => ['#1e6fd9', '#a03966']],
        'rubynight' => ['--c-srv' => ['#58c4b6', '#e97a10'], '--c-req' => ['#7fb2ea', '#e26cb4']],
        'garnet' => ['--c-srv' => ['#58c4b6', '#dd6803'], '--c-req' => ['#7fb2ea', '#d45ab1']],
        'forest' => ['--surface' => ['#ffffff', '#f7f9f8'], '--header-bg' => ['#ffffff', '#f7f9f8'], '--c-srv' => ['#b06a00', '#005c58'], '--c-req' => ['#1e6fd9', '#495618']],
        'pine' => ['--surface' => ['#ffffff', '#f7f9f9'], '--header-bg' => ['#ffffff', '#f7f9f9'], '--c-srv' => ['#b06a00', '#095560'], '--c-req' => ['#1e6fd9', '#355431']],
        'pinenight' => ['--c-srv' => ['#e6b866', '#58c7cf'], '--c-req' => ['#7fb2ea', '#9dc27d']],
        'mossnight' => ['--c-srv' => ['#e6b866', '#49dda2'], '--c-req' => ['#7fb2ea', '#e1bc32']],
        'snow' => ['--surface' => ['#ffffff', '#f8f8f8'], '--header-bg' => ['#ffffff', '#f8f8f8'], '--bg' => ['#ffffff', '#f0f1f2'], '--c-srv' => ['#0f7a70', '#464e58'], '--c-req' => ['#1e6fd9', '#5f6772']],
        'chalk' => ['--surface' => ['#ffffff', '#f7fafe'], '--header-bg' => ['#ffffff', '#f7fafe'], '--bg' => ['#ffffff', '#f0f4fe'], '--c-srv' => ['#0f7a70', '#8345da'], '--c-req' => ['#2563eb', '#0e7b9f']],
        'porcelain' => ['--surface' => ['#ffffff', '#fdf7f8'], '--header-bg' => ['#ffffff', '#fdf7f8'], '--bg' => ['#ffffff', '#fbeff0'], '--c-srv' => ['#0f7a70', '#a35800'], '--c-req' => ['#1e6fd9', '#ba2581']],
        'lily' => ['--surface' => ['#ffffff', '#f7f9f8'], '--header-bg' => ['#ffffff', '#f7f9f8'], '--bg' => ['#ffffff', '#eff4f1'], '--c-srv' => ['#b06a00', '#005c58'], '--c-req' => ['#1e6fd9', '#495618']],
        'indigo' => ['--surface' => ['#ffffff', '#f8f8fd'], '--header-bg' => ['#ffffff', '#f8f8fd'], '--c-srv' => ['#0f7a70', '#722ea1'], '--c-req' => ['#1e6fd9', '#035d87']],
        'cobalt' => ['--surface' => ['#ffffff', '#f7f9fd'], '--header-bg' => ['#ffffff', '#f7f9fd'], '--c-srv' => ['#0f7a70', '#6a37b1'], '--c-req' => ['#1f4fbf', '#006383']],
        'azure' => ['--surface' => ['#ffffff', '#f6fafd'], '--header-bg' => ['#ffffff', '#f6fafd'], '--c-srv' => ['#0f7a70', '#635db9'], '--c-req' => ['#0a6fb8', '#02798c']],
        'denim' => ['--surface' => ['#ffffff', '#f8f9fb'], '--header-bg' => ['#ffffff', '#f8f9fb'], '--c-srv' => ['#0f7a70', '#5b5588'], '--c-req' => ['#2f6fc9', '#11687c']],
        'midnight' => ['--c-srv' => ['#58c4b6', '#ad8ef4'], '--c-req' => ['#7fb2ea', '#10b4e4']],
        'deepsea' => ['--c-srv' => ['#e6b866', '#8cb2f8'], '--c-req' => ['#7fb2ea', '#4bc8c4']],
        'grape' => ['--surface' => ['#ffffff', '#faf8fc'], '--header-bg' => ['#ffffff', '#faf8fc'], '--c-srv' => ['#b06a00', '#9f127b'], '--c-req' => ['#1e6fd9', '#3c49c8']],
        'royal' => ['--surface' => ['#ffffff', '#f9f8fb'], '--header-bg' => ['#ffffff', '#f9f8fb'], '--c-srv' => ['#0f7a70', '#711377'], '--c-req' => ['#1e6fd9', '#00458c']],
        'iris' => ['--surface' => ['#ffffff', '#faf8fd'], '--header-bg' => ['#ffffff', '#faf8fd'], '--c-srv' => ['#0f7a70', '#9722aa'], '--c-req' => ['#1e6fd9', '#0665b3']],
        'wisteria' => ['--surface' => ['#ffffff', '#faf9fc'], '--header-bg' => ['#ffffff', '#faf9fc'], '--c-srv' => ['#b06a00', '#954485'], '--c-req' => ['#1e6fd9', '#4262b5']],
        'lilacwhite' => ['--surface' => ['#ffffff', '#faf7fc'], '--header-bg' => ['#ffffff', '#faf7fc'], '--bg' => ['#ffffff', '#f5f0f9'], '--c-srv' => ['#b06a00', '#910677'], '--c-req' => ['#1e6fd9', '#2d43bc']],
        'purplenight' => ['--c-srv' => ['#e6b866', '#e28dda'], '--c-req' => ['#7fb2ea', '#81b0ff']],
        'grapenight' => ['--c-srv' => ['#e6b866', '#f580ba'], '--c-req' => ['#7fb2ea', '#9da2ff']],
        'gold' => ['--surface' => ['#ffffff', '#fbfaf6'], '--header-bg' => ['#ffffff', '#fbfaf6'], '--c-srv' => ['#0f7a70', '#677421'], '--c-req' => ['#1e6fd9', '#9d5730']],
        'honey' => ['--surface' => ['#ffffff', '#fbf9f6'], '--header-bg' => ['#ffffff', '#fbf9f6'], '--c-srv' => ['#0f7a70', '#7b6c08'], '--c-req' => ['#1e6fd9', '#a54d41']],
        'champagne' => ['--surface' => ['#ffffff', '#fbfaf7'], '--header-bg' => ['#ffffff', '#fbfaf7'], '--c-srv' => ['#0f7a70', '#677231'], '--c-req' => ['#1e6fd9', '#965a3b']],
        'goldnight' => ['--c-srv' => ['#58c4b6', '#b4d271'], '--c-req' => ['#7fb2ea', '#ffaf7c']],
        'onyxgold' => ['--c-srv' => ['#58c4b6', '#9dc35b'], '--c-req' => ['#7fb2ea', '#f59a54']],
        'redgold' => ['--surface' => ['#ffffff', '#fcf7f8'], '--header-bg' => ['#ffffff', '#fcf7f8'], '--c-srv' => ['#9a6a00', '#934f05'], '--c-req' => ['#1e6fd9', '#a62474']],
        'redgoldnight' => ['--c-srv' => ['#e8546a', '#b4d271'], '--c-req' => ['#7fb2ea', '#ffaf7c']],
        'lilacgold' => ['--surface' => ['#ffffff', '#faf8fc'], '--header-bg' => ['#ffffff', '#faf8fc'], '--c-srv' => ['#9a6a00', '#902e7f'], '--c-req' => ['#1e6fd9', '#3053b6']],
        'violetgold' => ['--c-srv' => ['#b79cff', '#b2d575'], '--c-req' => ['#7fb2ea', '#ffb27d']],
        'greengold' => ['--surface' => ['#ffffff', '#f7f9f8'], '--header-bg' => ['#ffffff', '#f7f9f8'], '--c-srv' => ['#9a6a00', '#005c58'], '--c-req' => ['#1e6fd9', '#495618']],
        'navygold' => ['--surface' => ['#ffffff', '#f7f8fa'], '--header-bg' => ['#ffffff', '#f7f8fa'], '--c-srv' => ['#9a6a00', '#482d71'], '--c-req' => ['#1e6fd9', '#05455c']],
        'whitegold' => ['--surface' => ['#ffffff', '#fbfaf6'], '--header-bg' => ['#ffffff', '#fbfaf6'], '--bg' => ['#ffffff', '#f7f4ee'], '--c-srv' => ['#0f7a70', '#677421'], '--c-req' => ['#1e6fd9', '#9d5730']],
        'day' => ['--surface' => ['#ffffff', '#faf9fe'], '--header-bg' => ['#ffffff', '#faf9fe'], '--c-srv' => ['#178f66', '#a131ad'], '--c-req' => ['#d9680f', '#046bc7']],
        'sky' => ['--surface' => ['#ffffff', '#f7fafe'], '--header-bg' => ['#ffffff', '#f7fafe'], '--c-srv' => ['#178f66', '#7758ce'], '--c-req' => ['#d9680f', '#027c99']],
        'lavpeach' => ['--surface' => ['#ffffff', '#faf9fc'], '--header-bg' => ['#ffffff', '#faf9fc'], '--c-srv' => ['#c4673f', '#8c538a'], '--c-req' => ['#4a62c0', '#426ba8']],
        'cornflower' => ['--surface' => ['#ffffff', '#f9fafd'], '--header-bg' => ['#ffffff', '#f9fafd'], '--c-srv' => ['#c4673f', '#7f50af'], '--c-req' => ['#6e5ea3', '#0974a0']],
        'salmon' => ['--surface' => ['#ffffff', '#fcf9f8'], '--header-bg' => ['#ffffff', '#fcf9f8'], '--c-srv' => ['#6e5ea3', '#9a6801'], '--c-req' => ['#4a62c0', '#b3526c']],
        'violet' => ['--surface' => ['#ffffff', '#faf9fe'], '--header-bg' => ['#ffffff', '#faf9fe'], '--c-srv' => ['#c4673f', '#aa49ae'], '--c-req' => ['#4a62c0', '#1872d9']],
        'mist' => ['--surface' => ['#ffffff', '#faf9fd'], '--header-bg' => ['#ffffff', '#faf9fd'], '--c-srv' => ['#b0589e', '#a5429f'], '--c-req' => ['#4a62c0', '#2d6bd2']],
        'orchid' => ['--surface' => ['#ffffff', '#fbf8fb'], '--header-bg' => ['#ffffff', '#fbf8fb'], '--c-srv' => ['#6e55c8', '#b22d5f'], '--c-req' => ['#b8604f', '#6f4dc1']],
        'thistle' => ['--surface' => ['#ffffff', '#faf9fb'], '--header-bg' => ['#ffffff', '#faf9fb'], '--c-srv' => ['#7a28c8', '#8f4965'], '--c-req' => ['#a0508a', '#5f5a99']],
        'amethyst' => ['--surface' => ['#ffffff', '#faf7fd'], '--header-bg' => ['#ffffff', '#faf7fd'], '--c-srv' => ['#c060c0', '#a7028f'], '--c-req' => ['#5f4fc0', '#2649e7']],
        'plum' => ['--surface' => ['#ffffff', '#faf9fa'], '--header-bg' => ['#ffffff', '#faf9fa'], '--c-srv' => ['#a05d78', '#884851'], '--c-req' => ['#4f6f8a', '#675287']],
        'mulberry' => ['--surface' => ['#ffffff', '#faf8fa'], '--header-bg' => ['#ffffff', '#faf8fa'], '--c-srv' => ['#b05a80', '#762e48'], '--c-req' => ['#5a7a8a', '#4b3e7e']],
        'dustyrose' => ['--surface' => ['#ffffff', '#fcf9fa'], '--header-bg' => ['#ffffff', '#fcf9fa'], '--c-srv' => ['#663469', '#a45d4e'], '--c-req' => ['#4f8a8a', '#8e5f94']],
        'violetteal' => ['--surface' => ['#ffffff', '#faf7fb'], '--header-bg' => ['#ffffff', '#faf7fb'], '--c-srv' => ['#2f9a96', '#880853'], '--c-req' => ['#9c44ac', '#4435a0']],
        'teal' => ['--surface' => ['#ffffff', '#f7fbfa'], '--header-bg' => ['#ffffff', '#f7fbfa'], '--c-srv' => ['#7a2d92', '#2e7996'], '--c-req' => ['#9c44ac', '#417e5b']],
        'magenta' => ['--surface' => ['#ffffff', '#fbf8fc'], '--header-bg' => ['#ffffff', '#fbf8fc'], '--c-srv' => ['#2f9a96', '#ac2a6c'], '--c-req' => ['#6e2084', '#5f4fc4']],
        'aubergine' => ['--surface' => ['#ffffff', '#faf7fb'], '--header-bg' => ['#ffffff', '#faf7fb'], '--c-srv' => ['#2a8c88', '#880853'], '--c-req' => ['#c070d5', '#4435a0']],
    ];

    public function up(): void
    {
        $this->apply(0);
    }

    public function down(): void
    {
        $this->apply(1);
    }

    private function apply(int $from): void
    {
        $to = 1 - $from;

        foreach (self::CHANGES as $slug => $vars) {
            $row = DB::table('site_themes')->where('slug', $slug)->first();
            if (! $row) {
                continue;
            }

            $cur = (array) json_decode((string) $row->vars, true);
            $changed = false;

            foreach ($vars as $key => $pair) {
                if (strtolower((string) ($cur[$key] ?? '')) === $pair[$from]) {
                    $cur[$key] = $pair[$to];
                    $changed = true;
                }
            }

            if ($changed) {
                DB::table('site_themes')->where('slug', $slug)->update(['vars' => json_encode($cur, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
            }
        }

        Themes::bust();
    }
};
