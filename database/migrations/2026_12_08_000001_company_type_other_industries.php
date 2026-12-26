<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $t) {
            $t->string('company_type_other', 100)->nullable();
            $t->string('industry_other', 100)->nullable();
        });

        // Самозанятые регистрируются как исполнители: в списке типов компании убираем (у уже созданных компаний тип остаётся)
        DB::table('company_types')->where('code', 'selfemployed')->update(['is_active' => false]);

        // Расширенный список сфер; «Другое» всегда последняя
        $industries = [
            'IT и разработка', 'Юридические услуги', 'Маркетинг и реклама', 'Финансы и бухгалтерия', 'Образование', 'Медиа и контент',
            'Дизайн', 'Продажи', 'Поддержка клиентов', 'Консалтинг', 'Торговля и e-commerce',
            'Розничная торговля', 'Оптовая торговля', 'Производство', 'Пищевая промышленность', 'Лёгкая промышленность и одежда',
            'Строительство и ремонт', 'Недвижимость', 'Архитектура и проектирование', 'Транспорт и логистика', 'Автобизнес и автосервис',
            'Рестораны, кафе и общепит', 'Гостиницы и туризм', 'Организация мероприятий', 'Красота и салоны', 'Фитнес и спорт',
            'Медицина и здравоохранение', 'Фармацевтика', 'Ветеринария и зоотовары', 'Банки и страхование', 'HR и рекрутинг',
            'Телекоммуникации', 'Электроника и приборостроение', 'Энергетика', 'Нефть, газ и добыча', 'Сельское хозяйство',
            'Экология и переработка', 'Безопасность и охрана', 'Клининг и бытовые услуги', 'ЖКХ и эксплуатация зданий',
            'Государственный сектор', 'Наука и исследования', 'Культура и искусство', 'Игры и развлечения', 'Полиграфия и издательское дело',
            'PR и связи с общественностью', 'Переводы и локализация', 'Аутсорсинг и бизнес-услуги', 'Некоммерческий сектор и благотворительность',
        ];

        foreach ($industries as $i => $name) {
            // id — ULID (после 2026_11_21), поэтому новые строки вставляем с ним, существующие только обновляем
            $slug = Str::slug($name);
            if (DB::table('industries')->where('slug', $slug)->exists()) {
                DB::table('industries')->where('slug', $slug)->update(['name' => $name, 'sort' => $i + 1, 'is_active' => true]);
            } else {
                DB::table('industries')->insert(['id' => (string) Str::ulid(), 'slug' => $slug, 'name' => $name, 'sort' => $i + 1, 'is_active' => true]);
            }
        }

        DB::table('industries')->where('name', 'Другое')->update(['sort' => 9999]);
    }

    public function down(): void
    {
        Schema::table('companies', function (Blueprint $t) {
            $t->dropColumn(['company_type_other', 'industry_other']);
        });
        DB::table('company_types')->where('code', 'selfemployed')->update(['is_active' => true]);
    }
};
