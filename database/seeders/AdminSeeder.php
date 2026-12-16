<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * AdminSeeder - Creates default admin account
 * Per implementation_plan.md Phase 4
 */
class AdminSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = env('SEED_ADMIN_PASSWORD');
        if (empty($password)) {
            if (app()->isProduction()) {
                throw new \RuntimeException('SEED_ADMIN_PASSWORD must be set before running AdminSeeder in production.');
            }
            $password = 'ChangeMeLocalAdmin123!';
        }

        User::firstOrCreate(
            ['email' => env('SEED_ADMIN_EMAIL', 'antropometri@samrifa.com')],
            [
                'name' => 'Administrator Antropometri',
                'password' => Hash::make($password),
                'role' => 'admin',
                'email_verified_at' => now(),
            ]
        );

        $this->command?->info('Default admin account ensured.');
    }
}
