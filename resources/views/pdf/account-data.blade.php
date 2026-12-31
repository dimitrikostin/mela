<!doctype html>
<html lang="ru"><head><meta charset="utf-8">
<style>
    @page { margin: 22mm 16mm; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9.5pt; color: #111; }
    h1 { font-size: 16pt; margin: 0 0 4pt; }
    h2 { font-size: 12pt; margin: 18pt 0 6pt; border-bottom: 1px solid #999; padding-bottom: 2pt; }
    .muted { color: #666; font-size: 8.5pt; }
    table { width: 100%; border-collapse: collapse; margin-bottom: 8pt; page-break-inside: avoid; }
    td { border: 1px solid #ccc; padding: 2.5pt 5pt; vertical-align: top; word-wrap: break-word; }
    td.k { width: 32%; background: #f3f3f3; color: #333; }
    .rec { font-size: 8.5pt; color: #555; margin: 8pt 0 2pt; }
</style></head><body>
<h1>Ваши данные на {{ config('app.name', 'мена.рф') }}</h1>
<p class="muted">Сформировано {{ $at->format('d.m.Y H:i') }} · аккаунт {{ $user->email }}@if($photoCount) · изображений в архиве: {{ $photoCount }}@endif</p>
<p class="muted">Полные данные в машиночитаемом виде — в папке «Таблицы» архива. Длинные записи в этом файле показаны полностью, но не более 500 записей в разделе.</p>

@foreach($sets as $set)
    @continue(empty($set['rows']))
    <h2>{{ $set['title'] }} <span class="muted">· записей: {{ count($set['rows']) }}</span></h2>
    @foreach(array_slice($set['rows'], 0, 500) as $i => $row)
        @if(count($set['rows']) > 1)<div class="rec">Запись {{ $i + 1 }}</div>@endif
        <table>
            @foreach($row as $k => $v)
                @continue($v === null || $v === '')
                <tr><td class="k">{{ $k }}</td><td>{{ is_scalar($v) ? $v : json_encode($v, JSON_UNESCAPED_UNICODE) }}</td></tr>
            @endforeach
        </table>
    @endforeach
@endforeach
</body></html>
