<!doctype html>
<html lang="ru"><head><meta charset="utf-8"><title>Инвойсы</title>@include('pdf._style')</head>
<body>
@foreach($invoices as $inv)
    @include('pdf._invoice', $inv)
    @if(! $loop->last)<div class="page-break"></div>@endif
@endforeach
</body></html>
