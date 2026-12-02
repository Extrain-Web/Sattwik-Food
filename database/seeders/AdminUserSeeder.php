<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Never keep a real password in the code: read it from .env (ADMIN_PASSWORD),
        // otherwise generate a strong one and print it once.
        $password = env('ADMIN_PASSWORD') ?: \Illuminate\Support\Str::password(16);

        User::updateOrCreate(
            ['email' => env('ADMIN_EMAIL', 'admin@gmail.com')],
            [
                'name' => 'Sattwik Admin',
                'password' => Hash::make($password),
                'is_admin' => true,
                'role' => 'super_admin',
                'email_verified_at' => now(),
            ]
        );

        if (! env('ADMIN_PASSWORD')) {
            $this->command?->warn('Admin password (save it now, it is not stored anywhere): '.$password);
        }
    }
}
