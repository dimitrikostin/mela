<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use App\Models\ConversationMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Отдаёт фото из чата. Только участнику беседы (если он не удалил сообщение у себя) или администратору, когда есть жалоба на эту беседу. */
class ChatImageController extends Controller
{
    public function show(Request $request, ConversationMessage $message)
    {
        abort_unless($message->image_path, 404);

        // Фото показывается только внутри страницы (в чате и в окне просмотра). Открыть его по прямой ссылке
        // (в новой вкладке, во фрейме) нельзя: браузер сообщает способ загрузки в Sec-Fetch-Dest.
        $dest = strtolower((string) $request->headers->get('Sec-Fetch-Dest', ''));
        abort_if(in_array($dest, ['document', 'iframe', 'frame', 'embed', 'object'], true), 404);

        $user = $request->user();
        $conv = $message->conversation;
        $side = $conv->sideOf($user);

        if ($side) {
            abort_unless($message->{"{$side}_status"} === 'active', 404);
        } else {
            abort_unless($user->isAdmin() && Complaint::where('conversation_id', $conv->id)->exists(), 404);
        }

        $disk = Storage::disk(config('slonj.media.chat_disk'));
        abort_unless($disk->exists($message->image_path), 404);

        return response($disk->get($message->image_path), 200, [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, max-age=86400',
            'Vary' => 'Sec-Fetch-Dest',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
