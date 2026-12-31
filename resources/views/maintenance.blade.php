<!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title>Технические работы — мена.рф</title>
<style>
:root{--bg:#f6f4fb;--card:#fff;--fg:#1d1b26;--mut:#6b6880;--acc:#6d4bd1;--line:#e3dff0}
@media (prefers-color-scheme:dark){:root{--bg:#17151f;--card:#201d2b;--fg:#e9e6f2;--mut:#a29eb8;--acc:#a68cf0;--line:#322e42}}
*{box-sizing:border-box}
body{margin:0;min-height:100vh;display:grid;place-items:center;padding:24px;background:var(--bg);color:var(--fg);font:16px/1.55 "Segoe UI",Roboto,Arial,sans-serif}
main{max-width:520px;width:100%;background:var(--card);border:1px solid var(--line);border-radius:16px;padding:40px 32px;text-align:center}
.pic{display:block;max-width:100%;max-height:320px;width:auto;height:auto;margin:0 auto 22px;border-radius:12px}
.logo{font-weight:800;font-size:26px;letter-spacing:-.02em;margin-bottom:24px}
.logo span{color:var(--acc)}
h1{font-size:24px;line-height:1.25;margin:0 0 12px}
p{margin:0 0 10px;color:var(--mut)}
.until{margin-top:18px;padding:12px 16px;border-radius:10px;background:var(--bg);color:var(--fg);font-weight:600}
</style>
</head>
<body>
<main>
    <div class="logo">мена<span>.рф</span></div>
    @if($image)<img class="pic" src="{{ $image }}" alt="">@endif
    <h1>Ведутся технические работы</h1>
    <p>{{ $message ?: 'Мы обновляем сайт, чтобы он работал лучше. Возвращайтесь скоро.' }}</p>
    @if($until)
        <div class="until">Работы завершатся примерно {{ $until->translatedFormat('j F в H:i') }} (МСК)</div>
    @endif
</main>
</body>
</html>
