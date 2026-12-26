<!doctype html>
<html lang="ru"><head><meta charset="utf-8"><title>{{ $number }}</title>@include('pdf._style')</head>
<body>@include('pdf._invoice', ['payment' => $payment, 'buyer' => $buyer, 'seller' => $seller, 'number' => $number, 'title' => $title, 'date' => $date, 'lines' => $lines, 'paid' => $paid, 'refunds' => $refunds])</body></html>
