<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Что сохраняется после уничтожения аккаунта по закону (без имени и почты): доказательство согласий, платёжные и договорные документы
        Schema::table('destroyed_accounts', function (Blueprint $t) {
            $t->char('email_hash', 64)->nullable()->index(); // sha256 от почты в нижнем регистре: подтвердить принадлежность записи можно только зная почту
            $t->json('consents')->nullable();                // даты и версии согласий и их отзывов
            $t->json('documents')->nullable();               // заявления на возврат: дата, платёж, решение, сумма (без текста причины)
            $t->boolean('notified')->default(false);         // отправлено ли пользователю уведомление об уничтожении данных
        });
    }

    public function down(): void
    {
        Schema::table('destroyed_accounts', fn (Blueprint $t) => $t->dropColumn(['email_hash', 'consents', 'documents', 'notified']));
    }
};
