<?php

namespace App\Http\Controllers;

use App\Mail\SimpleNotice;
use App\Models\ErrorReport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/** Посетитель на странице ошибки нажимает «Отправить разработчикам». */
class ErrorReportController extends Controller
{
    public function store(Request $request)
    {
        $data = $request->validate([
            'token' => 'required|string|size:32',
            'comment' => 'nullable|string|max:1000',
        ]);

        $report = ErrorReport::where('public_token', $data['token'])->first();

        if ($report) {
            $comments = (array) $report->user_comments;
            $comment = trim((string) ($data['comment'] ?? ''));

            // Контакт не собираем; видно только, вошёл ли пользователь (id хранится в самой ошибке)
            $comments[] = ['at' => now()->format('d.m.Y H:i'), 'user_id' => auth()->id(), 'text' => $comment !== '' ? $comment : '(без комментария)'];
            $comments = array_slice($comments, -20);

            $report->forceFill([
                'user_reports' => $report->user_reports + 1,
                'user_comments' => $comments,
                'status' => 'new', // сообщение посетителя возвращает ошибку в «новые»
                'resolved_at' => null,
            ])->save();

            try {
                app(\App\Services\AdminNotificationService::class)->notify('warning', 'Пользователь сообщил об ошибке',
                    $report->shortClass().' ('.$report->file.':'.$report->line.')'.($comment !== '' ? ': '.mb_substr($comment, 0, 200) : ''),
                    route('admin.errors', ['open' => $report->id], false));

                if ($mail = config('slonj.errors.notify_email')) {
                    Mail::to($mail)->queue(new SimpleNotice('Ошибка на мена.рф', 'Пользователь сообщил об ошибке',
                        $report->shortClass().': '.mb_substr((string) $report->message, 0, 300), 'Открыть в админке', route('admin.errors', ['open' => $report->id])));
                }
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return redirect()->route('home')->with('status', 'Спасибо! Сообщение отправлено разработчикам.');
    }
}
