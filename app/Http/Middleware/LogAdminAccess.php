<?php

namespace App\Http\Middleware;

use App\Models\AccessLog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Журнал: какие разделы админки открывал администратор (только путь, без значений фильтров). */
class LogAdminAccess
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && ! $request->expectsJson() && $response->isSuccessful() && ! $request->is('admin/access-log')) {
            AccessLog::record('admin.page', null, null, null, ['path' => '/'.ltrim($request->path(), '/')]);
        }

        return $response;
    }
}
