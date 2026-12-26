{{-- Три шага под кнопкой (письмо подтверждения почты) --}}
@props(['steps' => []])
@php $p = \App\Support\MailPalettes::current(); $f = "Manrope,-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif"; @endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:22px 0 0;"><tr>
@foreach ($steps as $i => [$title, $sub])
    <td width="33%" valign="top" bgcolor="{{ $p['soft'] }}" style="padding:12px 10px;background:{{ $p['soft'] }};border-radius:12px;">
        <div style="font-family:{{ $f }};font-size:18px;line-height:22px;font-weight:800;color:{{ $p['p'] }};">{{ $i + 1 }}</div>
        <div style="font-family:{{ $f }};font-size:14px;line-height:19px;font-weight:700;color:{{ $p['ink'] }};margin-top:4px;">{{ $title }}</div>
        <div style="font-family:{{ $f }};font-size:13px;line-height:18px;color:{{ $p['muted'] }};margin-top:2px;">{{ $sub }}</div>
    </td>
    @if (! $loop->last)<td width="8" style="font-size:0;">&nbsp;</td>@endif
@endforeach
</tr></table>
