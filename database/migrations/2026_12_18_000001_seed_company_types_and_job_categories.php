<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Типы компаний и категории вакансий для новой базы. Раньше их заполнял только ReferenceSeeder, а он после перехода
 * на ULID-ключи не задавал id и на чистой базе не срабатывал — список «Тип компании» при регистрации был пустым.
 * Добавляем только отсутствующие записи (по коду или slug); существующие не трогаем.
 */
return new class extends Migration
{
    public const TYPES = [
        ['ip', 'ИП (индивидуальный предприниматель)'],
        ['ooo', 'ООО'],
        ['ao', 'АО'],
        ['pao', 'ПАО'],
        ['nko', 'НКО'],
        ['other', 'Другое'],
    ];

    public const CATEGORIES = ['Разработка', 'Дизайн', 'Маркетинг', 'Копирайтинг', 'Поддержка клиентов', 'Продажи',
        'Бухгалтерия и финансы', 'Юриспруденция', 'Аналитика', 'Менеджмент', 'Администрирование',
        'Тестирование и QA', 'Управление проектами и продуктом', 'Data Science и машинное обучение', 'ИТ-инфраструктура и DevOps',
        'Видео, монтаж и анимация', 'Фото и иллюстрация', 'Переводы и локализация', 'Редактура и корректура', 'SMM и соцсети',
        'SEO и интернет-реклама', 'Рекрутинг и HR', 'Образование и репетиторство', 'Логистика и закупки', 'Производство и инженерия',
        'Строительство и ремонт', 'Медицина и здоровье', 'Маркетплейсы и e-commerce', 'Секретариат и ассистирование',
        'Туризм, гостиницы и рестораны', 'Работа без опыта и подработка', 'Другое'];

    public function up(): void
    {
        foreach (self::TYPES as $i => [$code, $name]) {
            if (! DB::table('company_types')->where('code', $code)->exists()) {
                DB::table('company_types')->insert(['id' => (string) Str::ulid(), 'code' => $code, 'name' => $name, 'sort' => $i, 'is_active' => true]);
            }
        }

        foreach (self::CATEGORIES as $i => $name) {
            $slug = Str::slug($name);
            if (! DB::table('job_categories')->where('slug', $slug)->exists()) {
                DB::table('job_categories')->insert(['id' => (string) Str::ulid(), 'slug' => $slug, 'name' => $name, 'sort' => $name === 'Другое' ? 9999 : $i]);
            }
        }
    }

    public function down(): void
    {
        // справочники не удаляем
    }
};
