<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\File;

/** Компилирует все Blade-шаблоны и проверяет получившийся PHP синтаксически: ловит битые {{ }}, @if и т.п. до выкладки на сервер. */
class LintViews extends Command
{
    protected $signature = 'views:lint';
    protected $description = 'Проверить синтаксис всех Blade-шаблонов';

    public function handle(): int
    {
        $bad = 0;
        $tmp = tempnam(sys_get_temp_dir(), 'blade');

        foreach (File::allFiles(resource_path('views')) as $file) {
            if (! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }

            try {
                $php = Blade::compileString(File::get($file->getPathname()));
            } catch (\Throwable $e) {
                $this->error($file->getRelativePathname().': '.$e->getMessage());
                $bad++;
                continue;
            }

            file_put_contents($tmp, $php);
            $out = [];
            exec(escapeshellarg(PHP_BINARY).' -l '.escapeshellarg($tmp).' 2>&1', $out, $code);

            if ($code !== 0) {
                $this->error($file->getRelativePathname().': '.trim(str_replace($tmp, 'compiled', implode(' ', $out))));
                $bad++;
            }
        }

        @unlink($tmp);
        $bad ? $this->error("Шаблонов с ошибками: {$bad}") : $this->info('Все шаблоны в порядке.');

        return $bad ? self::FAILURE : self::SUCCESS;
    }
}
