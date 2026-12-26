@php $__d = config('slonj.documents.'.$key); @endphp
@if($__d)<a href="{{ asset('docs/'.$__d['file']) }}" target="_blank" rel="noopener">{{ $text ?? $__d['title'] }}</a>@endif
