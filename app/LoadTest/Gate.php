<?php

namespace App\LoadTest;

use App\Support\TestMode;
use Closure;
use Illuminate\Http\Request;

/** Пускает к /_lt/* только при включённом нагрузочном режиме, тестовом режиме сайта и верном токене. Иначе 404. */
class Gate
{
    public function handle(Request $request, Closure $next)
    {
        $token = (string) config('loadtest.token');
        $ok = config('loadtest.enabled') && strlen($token) >= 24 && TestMode::on()
            && hash_equals($token, (string) $request->header('X-LT-Token'));

        abort_unless($ok, 404);

        return $next($request);
    }
}
