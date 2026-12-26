<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        $new = [
            'Тестирование и QA',
            'Управление проектами и продуктом',
            'Data Science и машинное обучение',
            'ИТ-инфраструктура и DevOps',
            'Видео, монтаж и анимация',
            'Фото и иллюстрация',
            'Переводы и локализация',
            'Редактура и корректура',
            'SMM и соцсети',
            'SEO и интернет-реклама',
            'Рекрутинг и HR',
            'Образование и репетиторство',
            'Логистика и закупки',
            'Производство и инженерия',
            'Строительство и ремонт',
            'Медицина и здоровье',
            'Маркетплейсы и e-commerce',
            'Секретариат и ассистирование',
            'Туризм, гостиницы и рестораны',
            'Работа без опыта и подработка',
        ];

        $sort = 20;
        foreach ($new as $name) {
            $slug = Str::slug($name);
            if (! DB::table('job_categories')->where('slug', $slug)->exists()) {
                DB::table('job_categories')->insert(['id' => (string) Str::ulid(), 'name' => $name, 'slug' => $slug, 'sort' => $sort, 'is_active' => true]);
            }
            $sort += 10;
        }

        // «Другое» всегда последняя
        DB::table('job_categories')->where('slug', Str::slug('Другое'))->update(['sort' => 9999]);
    }

    public function down(): void
    {
        // Добавленные категории могут быть привязаны к вакансиям, поэтому не удаляем
    }
};
