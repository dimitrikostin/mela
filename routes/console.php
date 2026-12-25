<?php

use App\Models\Listing;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// Архивируем объявления старше 60 дней без поднятия
Artisan::command('listings:expire', function () {
    $n = Listing::active()->where('bumped_at', '<', now()->subDays(60))->update(['status' => 'archived']);
    $this->info("В архив: {$n}");
})->purpose('Архивировать устаревшие объявления');

Schedule::command('listings:expire')->daily();

// Запускается из docker/entrypoint.sh: заполняет города и категории, если база пустая
Artisan::command('mela:ensure-catalog', function () {
    if (\App\Models\City::exists() && \App\Models\Category::exists()) {
        $this->info('Справочники уже заполнены');

        return;
    }
    $this->call('db:seed', ['--class' => \Database\Seeders\CatalogSeeder::class, '--force' => true]);
    \Illuminate\Support\Facades\Cache::flush();
})->purpose('Заполнить города и категории, если их нет');
