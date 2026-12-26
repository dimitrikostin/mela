<?php

namespace App\Http\Controllers;

use App\Models\SupportMessage;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Скриншот из переписки с поддержкой: виден только владельцу обращения (компании или пользователю) и администратору. */
class SupportImageController extends Controller
{
    public function show(Request $request, SupportMessage $message)
    {
        abort_unless($message->image_path, 404);

        $user = $request->user();
        $thread = $message->thread;

        $own = $thread->user_id === $user->id || ($thread->company_id && $user->company?->id === $thread->company_id);
        abort_unless($own || $user->isAdmin(), 404);

        $disk = Storage::disk(config('slonj.media.chat_disk'));
        abort_unless($disk->exists($message->image_path), 404);

        return response($disk->get($message->image_path), 200, [
            'Content-Type' => 'image/jpeg',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, max-age=86400',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }
}
