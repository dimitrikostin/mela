<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $types = [
            ['ip', 'ИП (индивидуальный предприниматель)'],
            ['ooo', 'ООО'],
            ['ao', 'АО'],
            ['pao', 'ПАО'],
            ['nko', 'НКО'],
            ['other', 'Другое'],
        ];
        foreach ($types as $i => [$code, $name]) {
            // id — ULID: при вставке задаём его сами
            DB::table('company_types')->where('code', $code)->exists()
                ? DB::table('company_types')->where('code', $code)->update(['name' => $name, 'sort' => $i])
                : DB::table('company_types')->insert(['id' => (string) Str::ulid(), 'code' => $code, 'name' => $name, 'sort' => $i, 'is_active' => true]);
        }

        $industries = ['IT и разработка', 'Юридические услуги', 'Маркетинг и реклама', 'Финансы и бухгалтерия',
            'Образование', 'Медиа и контент', 'Дизайн', 'Продажи', 'Поддержка клиентов', 'Консалтинг',
            'Торговля и e-commerce', 'Другое'];
        foreach ($industries as $i => $name) {
            DB::table('industries')->where('slug', Str::slug($name))->exists()
                ? DB::table('industries')->where('slug', Str::slug($name))->update(['name' => $name, 'sort' => $i])
                : DB::table('industries')->insert(['id' => (string) Str::ulid(), 'slug' => Str::slug($name), 'name' => $name, 'sort' => $i, 'is_active' => true]);
        }

        $categories = ['Разработка', 'Дизайн', 'Маркетинг', 'Копирайтинг', 'Поддержка клиентов', 'Продажи',
            'Бухгалтерия и финансы', 'Юриспруденция', 'Аналитика', 'Менеджмент', 'Администрирование',
            'Тестирование и QA', 'Управление проектами и продуктом', 'Data Science и машинное обучение', 'ИТ-инфраструктура и DevOps', 'Видео, монтаж и анимация', 'Фото и иллюстрация', 'Переводы и локализация', 'Редактура и корректура', 'SMM и соцсети', 'SEO и интернет-реклама', 'Рекрутинг и HR', 'Образование и репетиторство', 'Логистика и закупки', 'Производство и инженерия', 'Строительство и ремонт', 'Медицина и здоровье', 'Маркетплейсы и e-commerce', 'Секретариат и ассистирование', 'Туризм, гостиницы и рестораны', 'Работа без опыта и подработка', 'Другое'];
        foreach ($categories as $i => $name) {
            DB::table('job_categories')->where('slug', Str::slug($name))->exists()
                ? DB::table('job_categories')->where('slug', Str::slug($name))->update(['name' => $name, 'sort' => $i])
                : DB::table('job_categories')->insert(['id' => (string) Str::ulid(), 'slug' => Str::slug($name), 'name' => $name, 'sort' => $i, 'is_active' => true]);
        }
    }
}
