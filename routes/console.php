<?php

use Illuminate\Support\Facades\Schedule;

// Локально запускайте: php artisan schedule:work
Schedule::command('traffic:flush')->everyMinute();
// История нагрузки сервера для графиков в админке (Сервер)
Schedule::command('metrics:sample')->everyTenSeconds()->withoutOverlapping(1);
Schedule::command('vacancies:expire')->hourly();
Schedule::command('subscriptions:renew')->hourly();
Schedule::command('vacancies:remind')->hourly();
Schedule::command('services:remind')->hourly();
Schedule::command('boosts:expire')->hourly();
Schedule::command('credits:monthly-free')->hourly();
Schedule::command('orders:auto-confirm')->hourly();
Schedule::command('payments:expire-pending')->hourly();
Schedule::command('payments:robokassa-sync')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('services:refresh-order')->dailyAt('04:10');
Schedule::command('access-log:prune')->dailyAt('04:30');
Schedule::command('users:prune-unverified')->dailyAt('04:40');
