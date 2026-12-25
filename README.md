# Мела — доска объявлений · [мела.рф](https://мела.рф)

«Мела» (मेला / میلہ) на хинди и урду значит «ярмарка».

Смесь **Bazaraki** (плитка категорий, VIP), **Kufar** (чипсы категорий, плитка/список, доставка, нижнее меню)
и **leboncoin** (поиск «Что / Где», переписка с продавцом, сохранённые поиски).

Laravel 11/12 · Livewire 3 · PostgreSQL 16 · Redis 7 · фото в WebP (локально или S3 reg.ru) · Robokassa · DaData

---

## Быстрый старт (Docker) — рекомендуется

Нужен только Docker Desktop (или docker + compose plugin).

```bash
git clone https://github.com/dimitrikostin/mela.git && cd mela
cp .env.example .env
docker compose up -d --build        # или: make up
docker compose exec app php artisan db:seed --force   # демо-данные: make seed
```

Откройте **http://localhost:8080**. Вход: `demo@example.com` / `password`.

Первый запуск занимает пару минут: собирается образ, выполняется `composer install` и миграции.
Сидер рисует 24 демо-фото, прогоняет их через оптимизатор и раскладывает по 70% из 240 объявлений.

| Сервис    | Что делает                                                    |
|-----------|---------------------------------------------------------------|
| nginx     | :8080, gzip, долгий кэш статики и `/storage/*`                |
| app       | PHP 8.3-FPM (Alpine) + opcache/JIT, pgsql, redis, gd+webp, exif |
| queue     | `queue:work --queue=media,default` — обработка фото            |
| scheduler | `schedule:work` — архивирование старых объявлений              |
| postgres  | PostgreSQL 16, снаружи localhost:54320 (mela / secret)        |
| redis     | Redis 7 (только внутри docker-сети): кэш, сессии, очереди      |
| minio     | только с `--profile s3` — локальная копия S3                   |

> После правок PHP-кода перезапустите воркер очереди: `make restart-queue`.

### Без Docker

PHP 8.2+ с расширениями `pdo_pgsql gd exif redis` (phpredis), PostgreSQL и Redis.

```bash
cp .env.example .env    # DB_*/REDIS_* под ваш сервер
composer install && php artisan key:generate
php artisan migrate --seed && php artisan storage:link
php artisan serve                                   # в одном терминале
php artisan queue:work --queue=media,default        # в другом — без него фото «в обработке»
```

---

## Фото: как устроено

1. Пользователь загружает до 10 фото (JPG/PNG/WebP, до 10 МБ).
2. Сырой файл кладётся во временную папку `storage/app/private/media-raw`, а в БД создаётся запись со статусом `pending`.
   Объявление публикуется сразу, без ожидания.
3. Очередь (`App\Jobs\ProcessListingImage` → `App\Services\ImageOptimizer`, на чистом GD):
   - поворачивает фото по EXIF (снимки с телефона) и удаляет все метаданные, включая GPS;
   - уменьшает только в сторону сжатия: **1600 / 960 / 480 px** по длинной стороне;
   - кодирует в **WebP q=78**;
   - считает средний цвет, который показывается как заглушка, пока фото грузится.
4. Варианты загружаются в `MEDIA_DISK` с `Cache-Control: public, max-age=31536000, immutable`. Оригинал удаляется.
5. На страницах используются `srcset` и `sizes`, `width`/`height` (без скачков вёрстки),
   `loading="lazy"`, а для первых фото `fetchpriority="high"`.

Размеры и качество задаются в `config/media.php`. При удалении объявления удаляются и его файлы в хранилище.

## Переход на S3 reg.ru

Код один и тот же для локального диска, MinIO и reg.ru. Меняется только `.env`.

**Репетиция локально (MinIO):** раскомментируйте «Вариант А» в `.env`, затем:
```bash
docker compose --profile s3 up -d && make restart-queue && make fresh
```
Консоль MinIO: http://localhost:9001 (minioadmin / minioadmin).

**reg.ru:** в панели облака откройте «Хранилище S3 → Подключение», возьмите S3 API Endpoint, Access key и Secret key
и заполните «Вариант Б» в `.env`. В бакете откройте публичное чтение, а в `AWS_URL` укажите публичный адрес бакета
(или CDN-домен перед ним). Затем:
```bash
php artisan config:clear && php artisan queue:restart
```
Если в шапке страницы появляется `preconnect` на домен хранилища, всё подключено.

---

## Что ещё есть

- **Поиск** по русской морфологии в PostgreSQL. Используется функциональный GIN-индекс, поэтому колонка `tsvector`
  не попадает в `SELECT *`. Плюс триграммный индекс для поиска по подстроке в заголовке.
- **Каталог:** чипсы категорий, фильтр «Где» (мой город / вся Россия / конкретный город), цена, состояние,
  «с фото», «с доставкой», вид плиткой или списком, сортировка. Все параметры сохраняются в URL.
  Пагинация без `COUNT(*)`.
- **Сохранённые поиски** со счётчиком новых объявлений с момента последнего просмотра.
- **Сообщения** между покупателем и продавцом. Обновление через `wire:poll` раз в 10 секунд и только у видимой вкладки.
  Есть бейдж непрочитанных и отметки «прочитано ✓✓».
- **Профиль продавца** `/u/{id}`. **Избранное**: один Alpine-store и JSON-эндпоинт вместо компонента на каждой карточке.
- **Три темы** (Мятная, Сливки и слива, Ночь). Определение города по IP через DaData с попапом
  «Ваш город — …?» и Москвой по умолчанию. Платное продвижение через Robokassa (см. ниже).

## Почему быстро и легко

- Нет сборщика, Node и внешних шрифтов: один CSS (~28 КБ, ~6,5 КБ после gzip), SVG-иконки и системный шрифт.
- Из JS только Livewire с встроенным Alpine. Карточки в ленте рендерятся как обычный HTML.
- Для ленты выбираются только нужные колонки (`Listing::forCards()`), без `description`.
  Категории берутся из кэша, без запросов на каждую карточку.
- `content-visibility: auto` для карточек: браузер не рисует то, что вне экрана.
- В Redis кэшируются дерево категорий, счётчики, популярные города, VIP-блок, похожие объявления,
  ответы DaData и бейдж непрочитанных.

**Чек-лист для продакшена:**
```bash
composer install --no-dev --classmap-authoritative
php artisan optimize && php artisan view:cache
php artisan livewire:publish --assets     # livewire.js отдаёт nginx, а не PHP
```
В `php.ini` поставьте `opcache.validate_timestamps=0` и перезапускайте php-fpm при деплое.
Воркер очереди держите под supervisor.

## DaData и Robokassa

Настройка не изменилась с прошлой версии.

- `DADATA_TOKEN` — определение города. Локально подставляется `GEO_DEBUG_IP`.
- `ROBOKASSA_*` — платежи.
  - Result URL: `https://домен/payments/robokassa/result` (POST).
  - Success URL: `/payments/robokassa/success`.
  - Fail URL: `/payments/robokassa/fail`.
  - Пакеты услуг задаются в `config/promotions.php`.
