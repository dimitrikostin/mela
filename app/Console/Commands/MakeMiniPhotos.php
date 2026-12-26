<?php

namespace App\Console\Commands;

use App\Models\ExecutorProfile;
use App\Services\ExecutorPhotoService;
use Illuminate\Console\Command;

/** Создаёт маленькие копии (для главной и списков) для фото исполнителей, загруженных до версии 0.32.0. */
class MakeMiniPhotos extends Command
{
    protected $signature = 'photos:mini';
    protected $description = 'Создать маленькие копии фото исполнителей';

    public function handle(ExecutorPhotoService $photos): int
    {
        $done = 0;

        ExecutorProfile::whereNotNull('photo_path')->each(function ($p) use ($photos, &$done) {
            try {
                $done += $photos->makeMiniFor($p->photo_path) ? 1 : 0;
            } catch (\Throwable $e) {
                $this->warn("Профиль {$p->id}: ".$e->getMessage());
            }
        });

        $this->info("Готово: {$done}");

        return self::SUCCESS;
    }
}
