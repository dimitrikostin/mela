<?php

namespace App\Http\Controllers;

use App\Livewire\Admin\Subscribers;
use Illuminate\Http\Request;

class SubscribersCsvController extends Controller
{
    /** Выгрузка подписчиков в CSV (UTF-8 с BOM, разделитель «;» — открывается в Excel). Только для админа. */
    public function __invoke(Request $request)
    {
        abort_unless($request->user()?->isAdmin(), 403);
        $q = Subscribers::query($request->string('show', 'active')->toString(), $request->string('role')->toString(), $request->string('search')->toString());

        \App\Models\AccessLog::record('admin.export', $request->user()->id, 'subscribers', '0', ['filter' => $request->only('show', 'role', 'search')]);

        return response()->streamDownload(function () use ($q) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, ['email', 'name', 'role', 'email_verified', 'consent_at', 'revoked_at', 'unsubscribe_url'], ';');

            $q->orderBy('mailing_consent_at')->chunk(500, function ($rows) use ($out) {
                foreach ($rows as $u) {
                    fputcsv($out, [
                        $u->email, $u->name, $u->role, $u->email_verified_at ? 'yes' : 'no',
                        $u->mailing_consent_at?->format('Y-m-d H:i:s'), $u->mailing_revoked_at?->format('Y-m-d H:i:s'),
                        $u->mailing_token ? route('mailing.unsubscribe.form', $u->mailing_token) : '',
                    ], ';');
                }
            });
            fclose($out);
        }, 'subscribers-'.now()->format('Y-m-d').'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
