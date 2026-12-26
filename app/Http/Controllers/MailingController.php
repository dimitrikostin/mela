<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;

class MailingController extends Controller
{
    /** Страница «Рассылка» в кабинете: включить или отозвать согласие. */
    public function show(Request $request)
    {
        return view('mailing', ['wants' => $request->user()->wantsMailing(), 'since' => $request->user()->mailing_consent_at]);
    }

    public function update(Request $request)
    {
        $request->user()->setMailing($request->boolean('mailing'));

        return redirect()->route('mailing')->with('status', $request->boolean('mailing') ? 'Спасибо, письма с предложениями будут приходить на вашу почту.' : 'Вы отписались от рассылки. Служебные письма (коды входа, платежи, сообщения) продолжат приходить.');
    }

    /** Ссылка «Отписаться» из письма: без входа в аккаунт, подтверждение кнопкой (защита от автоматических переходов). */
    public function unsubscribeForm(string $token)
    {
        $user = User::where('mailing_token', $token)->first();
        abort_unless($user, 404);

        return view('mailing-unsubscribe', ['user' => $user, 'token' => $token, 'done' => false]);
    }

    public function unsubscribe(Request $request, string $token)
    {
        $user = User::where('mailing_token', $token)->first();
        abort_unless($user, 404);
        $user->setMailing(false);

        return view('mailing-unsubscribe', ['user' => $user, 'token' => $token, 'done' => true]);
    }
}
