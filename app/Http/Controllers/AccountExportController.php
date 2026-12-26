<?php

namespace App\Http\Controllers;

use App\Models\AccessLog;
use App\Models\User;
use App\Services\AccountExportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AccountExportController extends Controller
{
    /** Пользователь скачивает свои данные: ZIP с csv, pdf и фото. Нужен пароль, лимит — 5 раз в час. */
    public function download(Request $request, AccountExportService $export)
    {
        $user = $request->user();
        abort_if($user->isAdmin(), 403);

        $data = $request->validate([
            'password' => 'required|string',
            'formats' => 'required|array|min:1',
            'formats.*' => 'in:csv,pdf',
        ], [
            'password.required' => 'Введите пароль, чтобы подтвердить, что это вы.',
            'formats.required' => 'Выберите хотя бы один формат: CSV или PDF.',
        ]);

        if (! Hash::check($data['password'], $user->password)) {
            return back()->withErrors(['password' => 'Неверный пароль.'])->withInput($request->except('password'));
        }

        $path = $export->build($user, $data['formats']);

        $user->forceFill(['data_exported_at' => now(), 'data_export_count' => (int) $user->data_export_count + 1])->save();
        AccessLog::record('account.export', $user->id, 'user', $user->id, ['formats' => $data['formats']]);

        return response()->download($path, 'mela-moi-dannye-'.now()->format('Y-m-d').'.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend(true);
    }

    /** Администратор выгружает данные удалённого пользователя для хранения. */
    public function adminDownload(Request $request, string $user, AccountExportService $export)
    {
        $target = User::onlyTrashed()->whereNotNull('self_deleted_at')->findOrFail($user);

        $path = $export->build($target, ['csv', 'pdf'], true);

        AccessLog::record('admin.account_export', $request->user()->id, 'user', $target->id, []);

        return response()->download($path, 'mela-user-'.$target->id.'-'.now()->format('Y-m-d').'.zip', ['Content-Type' => 'application/zip'])->deleteFileAfterSend(true);
    }
}
