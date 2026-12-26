# Мела — мела.рф

Laravel 12 + Livewire 3 + PostgreSQL. Доска объявлений: вещи, техника, транспорт, товары для дома и детей,
животные, хобби и услуги (без недвижимости и работы). Основа — код slonj.ru (кабинеты, админка, чат, оплата,
журналы ПДн, блог, SEO), оформление как у квартье.рф. Первая версия мела на своём коде — в ветке `main`.

Тарифы: 2 объявления в месяц бесплатно, дальше 190 ₽ за объявление на 30 дней (`config/mela.php`).

## Запуск локально
Нужны: PHP 8.2+ (pgsql, mbstring, xml, curl, zip), Composer, PostgreSQL.

```bash
composer install
cp .env.example .env        # DB_PASSWORD, ADMIN_PASSWORD
php artisan key:generate
php artisan migrate --seed
php artisan serve
```
Сайт: http://127.0.0.1:8000

## Вход в админку
- Локально (`APP_ENV=local`, `ADMIN_PASSWORD` в .env пуст): `php artisan db:seed --class=AdminSeeder`
  создаёт `admin@mela.local` с паролем `12341234a`. Войдите на `/login` — откроется `/admin`.
- Свой администратор: `php artisan admin:create you@example.com "Имя"` или `ADMIN_EMAIL`/`ADMIN_PASSWORD` в .env.
- На боевом сервере локальный админ не создаётся.

## Тестовые объявления (только локально)
```bash
php artisan storage:link
php artisan db:seed --class=DemoListingsSeeder
```
Около 50 объявлений с рисованными фото, 7 частных продавцов и магазин. Вход: `user1@demo.mela.local` или
`shop1@demo.mela.local`, пароль `demo12345`. На сервере с `APP_ENV=production` сидер ничего не делает.

## Первый прогон
1. `/register` — зарегистрируйте частное лицо или магазин. Ссылка подтверждения email — в `storage/logs/laravel.log`
   (MAIL_MAILER=log).
2. Войдите админом → «Админка» → «Магазины» → «Подтвердить».
3. Подача объявлений из кабинета — следующий шаг.

## Переходный код
Модели, сервисы и таблицы вакансий, услуг и заявок slonj пока остаются: на них завязаны оплаты, финансы и журналы.
Страницы на них уже не ведут. Адреса этих разделов вызываются через `App\Support\LegacyRoute` (возвращает «#»).
Их заменят объявления и тарифы мела, после чего код и `LegacyRoute` удаляются.

