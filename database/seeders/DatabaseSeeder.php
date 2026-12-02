<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Fresh install of Sattwik Foods: admin account (from ADMIN_EMAIL /
     * ADMIN_PASSWORD in .env), shop settings, the গাওয়া ঘি catalogue + banner,
     * and the policy pages. Run once: `php artisan migrate --seed`.
     */
    public function run(): void
    {
        $this->call([
            AdminUserSeeder::class,
            SiteSettingSeeder::class,
            SattwikFoodSeeder::class,
            SattwikPagesSeeder::class,
        ]);
    }
}
