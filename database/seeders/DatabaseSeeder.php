<?php

namespace Database\Seeders;

use App\Models\Listing;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Cache;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(CatalogSeeder::class);

        $demo = User::updateOrCreate(['email' => 'demo@example.com'], [
            'name' => 'Демо Продавец',
            'phone' => '+7 900 000-00-00',
            'password' => 'password',
        ]);

        $users = User::factory(12)->create()->push($demo);

        Listing::factory(240)->recycle($users)->create();

        $this->call(DemoImageSeeder::class);

        // Немного VIP/ТОП, чтобы было видно продвижение
        Listing::inRandomOrder()->limit(10)->get()->each->update([
            'vip_until' => now()->addDays(10), 'promoted_until' => now()->addDays(10),
        ]);
        Listing::whereNull('vip_until')->inRandomOrder()->limit(15)->get()->each->update([
            'promoted_until' => now()->addDays(5),
        ]);

        Cache::flush();
    }
}
