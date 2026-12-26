<?php

use App\Models\ExecutorTariff;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_notifications', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('kind', 30)->default('info');
            $t->string('title', 150);
            $t->text('body');
            $t->string('url', 255)->nullable();
            $t->timestamp('read_at')->nullable();
            $t->timestamps();
            $t->index(['user_id', 'read_at']);
        });

        Schema::table('service_orders', function (Blueprint $t) {
            $t->timestamp('confirm_due_at')->nullable()->after('executor_done_at'); // когда заказ закроется сам
            $t->unsignedSmallInteger('extensions')->default(0)->after('confirm_due_at');
            $t->unsignedSmallInteger('reminder_days')->nullable()->after('extensions'); // за сколько дней до срока уже напоминали
        });

        $days = (int) config('slonj.orders.auto_confirm_days', 30);
        DB::table('service_orders')->where('status', 'review')->whereNotNull('executor_done_at')
            ->update(['confirm_due_at' => DB::raw("executor_done_at + interval '{$days} days'")]);

        // Цена исполнителя 490 → 590 ₽ в месяц. Тарифы, цену которых вы меняли вручную в админке, не трогаем.
        foreach (ExecutorTariff::all() as $tariff) {
            if ($tariff->price_kopecks === ExecutorTariff::calc(49000, $tariff->months, $tariff->discount_percent)) {
                $tariff->update(['price_kopecks' => ExecutorTariff::calc(59000, $tariff->months, $tariff->discount_percent)]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('service_orders', fn (Blueprint $t) => $t->dropColumn(['confirm_due_at', 'extensions', 'reminder_days']));
        Schema::dropIfExists('user_notifications');
    }
};
