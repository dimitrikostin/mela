<?php

use App\Models\ExecutorProfile;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Телефон хранится зашифрованным, поэтому для проверки повторов добавляем хэш (HMAC) нормализованного номера. */
    public function up(): void
    {
        Schema::table('executor_profiles', function (Blueprint $t) {
            $t->string('phone_hash', 64)->nullable()->index();
        });

        // Заполняем для существующих профилей (без события saving, чтобы не менять статусы)
        ExecutorProfile::query()->whereNotNull('phone')->each(function ($p) {
            $hash = ExecutorProfile::hashPhone($p->phone);
            if ($hash) {
                ExecutorProfile::whereKey($p->id)->update(['phone_hash' => $hash]);
            }
        });
    }

    public function down(): void
    {
        Schema::table('executor_profiles', fn (Blueprint $t) => $t->dropColumn('phone_hash'));
    }
};
