<?php

namespace App\Services;

use App\Models\User;
use App\Support\ExportLabels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use ZipArchive;

/**
 * Выгрузка всех данных, которые пользователь вносил на сайт.
 * Формат по общепринятой практике переносимости данных (GDPR ст. 20, 152-ФЗ ст. 14): один ZIP-архив с
 *   • csv/*.csv   — структурированные машиночитаемые данные (UTF-8, разделитель «;», открывается в Excel);
 *   • data.pdf    — то же в виде, удобном для чтения человеком;
 *   • photos/     — все загруженные файлы в исходном виде (оригинал, не миниатюры);
 *   • manifest.json — список файлов с контрольными суммами SHA-256, README.txt — что где лежит.
 * Чужие данные не выгружаются: из переписки берутся только сообщения самого пользователя.
 */
class AccountExportService
{
    /** Поля, которые не выгружаем никогда: секреты и служебные значения безопасности. */
    private const SECRET = '/password|remember_token|secret|recovery|two_factor|api_key|token_hash|code_hash/i';

    private const MAX_PHOTOS_BYTES = 250 * 1024 * 1024;

    /**
     * @param  array<int,string>  $formats  csv, pdf (фото кладутся всегда)
     * @return string путь к временному ZIP-файлу (вызывающий удаляет его после отдачи)
     */
    public function build(User $user, array $formats = ['csv', 'pdf'], bool $raw = false): string
    {
        $formats = array_values(array_intersect($formats, ['csv', 'pdf'])) ?: ['csv', 'pdf'];
        $sets = $this->datasets($user);
        if (! $raw) {
            // Пользователю — понятные подписи без технических полей и имён таблиц
            foreach ($sets as $k => $set) {
                $sets[$k]['rows'] = ExportLabels::present($k, $set['rows']);
            }
        }
        $photos = $this->photos($user);

        $dir = storage_path('app/tmp');
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        $path = $dir.'/export-'.Str::lower(Str::random(16)).'.zip';

        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE);
        $manifest = [];
        $add = function (string $name, string $content) use ($zip, &$manifest) {
            $zip->addFromString($name, $content);
            $manifest[] = ['file' => $name, 'bytes' => strlen($content), 'sha256' => hash('sha256', $content)];
        };

        if (in_array('csv', $formats, true)) {
            foreach ($sets as $key => $set) {
                if ($set['rows']) {
                    $add($raw ? "csv/{$key}.csv" : 'Таблицы/'.ExportLabels::fileName($set['title']).'.csv', $this->csv($set['rows']));
                }
            }
        }

        if (in_array('pdf', $formats, true)) {
            $add('data.pdf', $this->pdf($user, $sets, $photos));
        }

        // Фото и файлы: исходные файлы, без пересжатия; в архив не кладём больше лимита
        $index = [];
        $total = 0;
        foreach ($photos as $n => $ph) {
            $bytes = $this->read($ph['disk'], $ph['path']);
            if ($bytes === null) {
                continue;
            }
            $total += strlen($bytes);
            if ($total > self::MAX_PHOTOS_BYTES) {
                break;
            }
            $ext = pathinfo($ph['path'], PATHINFO_EXTENSION) ?: 'jpg';
            $name = sprintf('photos/%03d-%s.%s', $n + 1, Str::slug($ph['kind']) ?: 'photo', $ext);
            $add($name, $bytes);
            $index[] = ['file' => $name, 'что это' => $ph['label']];
        }
        if ($index) {
            $add('photos/index.csv', $this->csv($index));
        }

        $add('README.txt', $this->readme($user, $formats, count($index)));
        $zip->addFromString('manifest.json', json_encode([
            'generated_at' => now()->toIso8601String(),
            'account' => $raw ? $user->id : null,
            'files' => $manifest,
        ], JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT));
        $zip->close();

        return $path;
    }

    /** @return array<string,array{title:string,rows:array<int,array<string,mixed>>}> */
    public function datasets(User $user): array
    {
        $uid = $user->id;
        $company = DB::table('companies')->where('user_id', $uid)->first();
        $profile = DB::table('executor_profiles')->where('user_id', $uid)->first();
        $cid = $company->id ?? null;
        $pid = $profile->id ?? null;
        $works = $pid ? DB::table('executor_works')->where('executor_profile_id', $pid)->pluck('id')->all() : [];
        $requests = DB::table('service_requests')->where('customer_id', $uid)->pluck('id')->all();

        $q = fn (string $t) => Schema::hasTable($t) ? DB::table($t) : null;
        $get = fn ($builder) => $builder ? $builder->get()->map(fn ($r) => $this->clean((array) $r))->all() : [];

        $sets = [
            'account' => ['Аккаунт', $get($q('users')?->where('id', $uid))],
            'company' => ['Компания', $get($q('companies')?->where('user_id', $uid))],
            'company_changes' => ['Правки профиля компании', $cid ? $get($q('company_profile_changes')?->where('company_id', $cid)) : []],
            'vacancies' => ['Вакансии', $cid ? $get($q('vacancies')?->where('company_id', $cid)) : []],
            'payments' => ['Платежи за вакансии', $cid ? $get($q('payments')?->where('company_id', $cid)) : []],
            'publication_credits' => ['Оплаченные публикации', $cid ? $get($q('publication_credits')?->where('company_id', $cid)) : []],
            'subscriptions' => ['Подписки', $cid ? $get($q('subscriptions')?->where('company_id', $cid)) : []],
            'executor_profile' => ['Профиль исполнителя', $get($q('executor_profiles')?->where('user_id', $uid))],
            'services' => ['Услуги', $pid ? $get($q('executor_services')?->where('executor_profile_id', $pid)) : []],
            'works' => ['Работы', $pid ? $get($q('executor_works')?->where('executor_profile_id', $pid)) : []],
            'work_photos' => ['Фото работ', $works ? $get($q('executor_work_photos')?->whereIn('executor_work_id', $works)) : []],
            'work_sections' => ['Разделы работ', $pid ? $get($q('executor_work_sections')?->where('executor_profile_id', $pid)) : []],
            'executor_payments' => ['Платежи исполнителя', $get($q('executor_payments')?->where('user_id', $uid))],
            'request_responses' => ['Отклики на заявки', $pid ? $get($q('request_responses')?->where('executor_profile_id', $pid)) : []],
            'requests' => ['Мои заявки', $requests ? $get($q('service_requests')?->whereIn('id', $requests)) : []],
            'orders' => ['Заказы', $get($q('service_orders')?->where(fn ($w) => $w->where('customer_id', $uid)->orWhere('executor_user_id', $uid)))],
            'reviews_written' => ['Отзывы, которые вы оставили', $get($q('executor_reviews')?->where('customer_id', $uid))],
            'messages' => ['Ваши сообщения в переписке', $get($q('conversation_messages')?->where('sender_id', $uid))],
            'support' => ['Обращения в поддержку', $get($q('support_messages')?->where('user_id', $uid))],
            'complaints' => ['Ваши жалобы', $get($q('complaints')?->where('reporter_id', $uid))],
            'favorites' => ['Избранное', $get($q('favorites')?->where('user_id', $uid))],
            'notifications' => ['Уведомления', $get($q('user_notifications')?->where('user_id', $uid)->limit(2000))],
            'consents' => ['Согласия и действия с данными', $get($q('access_logs')?->where('user_id', $uid)->orderBy('created_at')->limit(5000))],
        ];

        $out = [];
        foreach ($sets as $key => [$title, $rows]) {
            $out[$key] = ['title' => $title, 'rows' => $rows];
        }

        return $out;
    }

    /** @return array<int,array{disk:string,path:string,kind:string,label:string}> */
    public function photos(User $user): array
    {
        $uid = $user->id;
        $media = (string) config('slonj.media.disk');
        $chat = (string) config('slonj.media.chat_disk');
        $list = [];
        $push = function (?string $path, string $disk, string $kind, string $label) use (&$list) {
            if ($path) {
                $list[] = ['disk' => $disk, 'path' => $path, 'kind' => $kind, 'label' => $label];
            }
        };

        $company = DB::table('companies')->where('user_id', $uid)->first(['id', 'logo_path']);
        $push($company->logo_path ?? null, $media, 'logo', 'Логотип компании');

        $profile = DB::table('executor_profiles')->where('user_id', $uid)->first(['id', 'photo_path']);
        $push($profile->photo_path ?? null, $media, 'profile', 'Фото профиля исполнителя');

        if ($profile) {
            $works = DB::table('executor_works')->where('executor_profile_id', $profile->id)->pluck('title', 'id');
            if ($works->isNotEmpty() && Schema::hasTable('executor_work_photos')) {
                foreach (DB::table('executor_work_photos')->whereIn('executor_work_id', $works->keys())->get(['executor_work_id', 'image_path']) as $p) {
                    $push($p->image_path, $media, 'work', 'Работа: '.$works[$p->executor_work_id]);
                }
            }
        }

        if (Schema::hasTable('service_request_photos')) {
            $reqs = DB::table('service_requests')->where('customer_id', $uid)->pluck('title', 'id');
            if ($reqs->isNotEmpty()) {
                foreach (DB::table('service_request_photos')->whereIn('service_request_id', $reqs->keys())->get(['service_request_id', 'image_path']) as $p) {
                    $push($p->image_path, $media, 'request', 'Заявка: '.$reqs[$p->service_request_id]);
                }
            }
        }

        foreach (DB::table('conversation_messages')->where('sender_id', $uid)->whereNotNull('image_path')->get(['image_path']) as $m) {
            $push($m->image_path, $chat, 'chat', 'Фото из вашей переписки');
        }
        foreach (DB::table('support_messages')->where('user_id', $uid)->whereNotNull('image_path')->get(['image_path']) as $m) {
            $push($m->image_path, $chat, 'support', 'Фото из обращения в поддержку');
        }

        return $list;
    }

    private function read(string $disk, string $path): ?string
    {
        try {
            $d = Storage::disk($disk);

            return $d->exists($path) ? $d->get($path) : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** @param array<string,mixed> $row */
    private function clean(array $row): array
    {
        foreach ($row as $k => $v) {
            if (preg_match(self::SECRET, $k)) {
                unset($row[$k]);
            } elseif (is_string($v) && strlen($v) > 20000) {
                $row[$k] = mb_substr($v, 0, 20000).'…';
            }
        }

        return $row;
    }

    /** @param array<int,array<string,mixed>> $rows */
    private function csv(array $rows): string
    {
        $cols = [];
        foreach ($rows as $r) {
            foreach (array_keys($r) as $k) {
                $cols[$k] = true;
            }
        }
        $cols = array_keys($cols);
        $fh = fopen('php://temp', 'w+');
        fwrite($fh, "\xEF\xBB\xBF"); // BOM: Excel сразу читает UTF-8
        fputcsv($fh, $cols, ';');
        foreach ($rows as $r) {
            fputcsv($fh, array_map(function ($c) use ($r) {
                $v = $r[$c] ?? '';
                $v = is_scalar($v) || $v === null ? (string) $v : json_encode($v, JSON_UNESCAPED_UNICODE);

                // Защита от формул в Excel: значение, начинающееся с = + - @, получает апостроф
                return $v !== '' && strpbrk($v[0], '=+-@') !== false && ! is_numeric($v) ? "'".$v : $v;
            }, $cols), ';');
        }
        rewind($fh);
        $s = stream_get_contents($fh);
        fclose($fh);

        return $s;
    }

    /** @param array<string,array{title:string,rows:array}> $sets */
    private function pdf(User $user, array $sets, array $photos): string
    {
        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.account-data', [
            'user' => $user, 'sets' => $sets, 'photoCount' => count($photos), 'at' => now(),
        ])->setPaper('a4')->output();
    }

    private function readme(User $user, array $formats, int $photos): string
    {
        $site = config('app.name', 'мена.рф');

        return "Выгрузка данных аккаунта на {$site}\n"
            .'Сформирована: '.now()->format('d.m.Y H:i')."\n\n"
            ."Что внутри:\n"
            .(in_array('csv', $formats, true) ? "  Таблицы/    — таблицы с вашими данными (UTF-8, разделитель «;»). Открываются в Excel и LibreOffice.\n" : '')
            .(in_array('pdf', $formats, true) ? "  data.pdf    — те же данные для чтения.\n" : '')
            .($photos ? "  photos/     — загруженные вами изображения в исходном виде ({$photos} шт.), photos/index.csv — что где.\n" : '')
            ."  manifest.json — список файлов и контрольные суммы SHA-256 (для проверки, что файлы не изменились).\n\n"
            ."Важно:\n"
            ."  • Переписка: выгружаются только ваши сообщения, сообщения собеседников — их данные.\n"
            ."  • Пароль и коды безопасности не выгружаются.\n"
            ."  • Архив содержит персональные данные. Храните его в надёжном месте и не пересылайте по открытым каналам.\n";
    }
}
