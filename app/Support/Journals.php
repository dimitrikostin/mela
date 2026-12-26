<?php

namespace App\Support;

use App\Models\AccessLog;
use App\Models\LogReview;
use App\Models\PdIncident;
use App\Models\PdRequest;
use Carbon\Carbon;
use InvalidArgumentException;

/** Электронные журналы по защите персональных данных: описание столбцов, выборка за период, подписи. */
class Journals
{
    public const TITLES = [
        'requests' => 'Журнал обращений субъектов персональных данных',
        'incidents' => 'Журнал инцидентов',
        'reviews' => 'Журнал просмотра журнала доступа',
        'access' => 'Журнал доступа к информационной системе',
    ];

    public const TABS = [
        'requests' => 'Обращения субъектов',
        'incidents' => 'Инциденты',
        'reviews' => 'Просмотр журнала доступа',
    ];

    public const PERIODS = ['week' => 'Неделя', 'month' => 'Месяц', 'quarter' => 'Квартал', 'year' => 'Год', 'custom' => 'Свой период'];

    public const KINDS = [
        'access' => 'Запрос сведений об обработке',
        'rectify' => 'Уточнение данных',
        'delete' => 'Удаление / уничтожение данных',
        'withdraw' => 'Отзыв согласия',
        'stop_distribution' => 'Прекращение распространения',
        'objection' => 'Возражение / жалоба',
        'other' => 'Другое',
    ];

    public const CHANNELS = ['email' => 'Электронная почта', 'site' => 'Через сайт', 'post' => 'Почта', 'other' => 'Другое'];

    public const PDF_LIMIT = 5000;

    /** @return array{0:Carbon,1:Carbon,2:string} начало, конец (включительно), подпись */
    public static function range(string $period, ?string $from = null, ?string $to = null): array
    {
        $end = now()->endOfDay();
        switch ($period) {
            case 'week': $start = now()->subDays(6)->startOfDay(); break;
            case 'month': $start = now()->subDays(29)->startOfDay(); break;
            case 'quarter': $start = now()->subDays(89)->startOfDay(); break;
            case 'year': $start = now()->subDays(364)->startOfDay(); break;
            case 'custom':
                try {
                    $start = Carbon::createFromFormat('Y-m-d', (string) $from)->startOfDay();
                    $end = Carbon::createFromFormat('Y-m-d', (string) $to)->endOfDay();
                } catch (\Throwable) {
                    throw new InvalidArgumentException('Укажите даты начала и конца периода.');
                }
                if ($end->lt($start)) {
                    throw new InvalidArgumentException('Конец периода раньше начала.');
                }
                break;
            default:
                throw new InvalidArgumentException('Неизвестный период.');
        }

        return [$start, $end, $start->format('d.m.Y').' — '.$end->format('d.m.Y')];
    }

    /**
     * @param array{event?:string,search?:string} $filters  только для журнала доступа
     * @return array{title:string,headers:array<int,string>,rows:array<int,array{id:?string,cells:array<int,string>}>,total:int}
     */
    public static function data(string $key, Carbon $from, Carbon $to, int $limit = 0, array $filters = []): array
    {
        return match ($key) {
            'requests' => self::requests($from, $to, $limit),
            'incidents' => self::incidents($from, $to, $limit),
            'reviews' => self::reviews($from, $to, $limit),
            'access' => self::access($from, $to, $limit, $filters),
            default => throw new InvalidArgumentException('Неизвестный журнал.'),
        };
    }

    private static function dt($v): string
    {
        return $v ? $v->format('d.m.Y H:i') : '';
    }

    private static function requests(Carbon $from, Carbon $to, int $limit): array
    {
        $q = PdRequest::whereBetween('received_at', [$from, $to])->orderBy('received_at');
        $total = (clone $q)->count();
        $rows = ($limit ? $q->limit($limit) : $q)->get()->map(fn ($r) => ['id' => $r->id, 'cells' => [
            self::dt($r->received_at),
            $r->subject.' ('.(self::CHANNELS[$r->channel] ?? $r->channel).')',
            (self::KINDS[$r->kind] ?? $r->kind).($r->content ? ': '.$r->content : ''),
            $r->deadline_at?->format('d.m.Y') ?? '',
            self::dt($r->answered_at),
            (string) $r->result,
        ]])->all();

        return ['title' => self::TITLES['requests'], 'headers' => ['Получено', 'Кто обратился', 'Содержание', 'Срок ответа', 'Дата ответа', 'Результат'], 'rows' => $rows, 'total' => $total];
    }

    private static function incidents(Carbon $from, Carbon $to, int $limit): array
    {
        $q = PdIncident::whereBetween('detected_at', [$from, $to])->orderBy('detected_at');
        $total = (clone $q)->count();
        $rows = ($limit ? $q->limit($limit) : $q)->get()->map(fn ($r) => ['id' => $r->id, 'cells' => [
            self::dt($r->detected_at),
            $r->description.($r->cause ? ' Причина: '.$r->cause : ''),
            (string) $r->data_scope,
            self::dt($r->rkn_notified_at).($r->rkn_notified_at ? '' : '—').' / '.(self::dt($r->rkn_result_at) ?: '—'),
            (string) $r->measures,
            $r->status === 'closed' ? 'Закрыт' : 'Открыт',
        ]])->all();

        return ['title' => self::TITLES['incidents'], 'headers' => ['Выявлен', 'Описание', 'Данные и субъекты', 'Уведомление РКН (24 ч) / итоги (72 ч)', 'Принятые меры', 'Статус'], 'rows' => $rows, 'total' => $total];
    }

    private static function reviews(Carbon $from, Carbon $to, int $limit): array
    {
        $q = LogReview::with('reviewer:id,name,email')->whereBetween('reviewed_at', [$from, $to])->orderBy('reviewed_at');
        $total = (clone $q)->count();
        $rows = ($limit ? $q->limit($limit) : $q)->get()->map(fn ($r) => ['id' => $r->id, 'cells' => [
            self::dt($r->reviewed_at),
            $r->period_from->format('d.m.Y').' — '.$r->period_to->format('d.m.Y'),
            (string) $r->findings,
            (string) $r->measures,
            (string) ($r->reviewer?->name ?? ''),
        ]])->all();

        return ['title' => self::TITLES['reviews'], 'headers' => ['Дата просмотра', 'Период журнала', 'Что выявлено', 'Меры', 'Кто просмотрел'], 'rows' => $rows, 'total' => $total];
    }

    private static function access(Carbon $from, Carbon $to, int $limit, array $filters): array
    {
        $q = AccessLog::with('user:id,name,email')->whereBetween('created_at', [$from, $to])->orderBy('created_at')->orderBy('id');
        if (! empty($filters['event']) && isset(AccessLog::EVENTS[$filters['event']])) {
            $q->where('event', $filters['event']);
        }
        $s = trim((string) ($filters['search'] ?? ''));
        if ($s !== '') {
            $q->where(function ($w) use ($s) {
                $w->where('ip', 'like', "%{$s}%")
                    ->orWhereHas('user', fn ($u) => $u->where('email', 'ilike', "%{$s}%")->orWhere('name', 'ilike', "%{$s}%"))
                    ->orWhereRaw('details::text ilike ?', ["%{$s}%"]);
            });
        }
        $total = (clone $q)->count();
        $rows = ($limit ? $q->limit($limit) : $q)->get()->map(fn ($l) => ['id' => $l->id, 'cells' => [
            $l->created_at?->format('d.m.Y H:i:s') ?? '',
            AccessLog::EVENTS[$l->event] ?? $l->event,
            (string) ($l->user?->email ?? ''),
            $l->subject_type ? $l->subject_type.' '.$l->subject_id : '',
            (string) $l->ip,
            $l->details ? \Illuminate\Support\Str::limit(json_encode($l->details, JSON_UNESCAPED_UNICODE), 160) : '',
        ]])->all();

        return ['title' => self::TITLES['access'], 'headers' => ['Время', 'Событие', 'Пользователь', 'Объект', 'IP', 'Подробности'], 'rows' => $rows, 'total' => $total];
    }

    /** Следующий рабочий день с учётом выходных (праздники не учитываются: срок ориентировочный). */
    public static function addWorkdays(Carbon $date, int $days): Carbon
    {
        $d = $date->copy();
        while ($days > 0) {
            $d->addDay();
            if (! $d->isWeekend()) {
                $days--;
            }
        }

        return $d;
    }
}
