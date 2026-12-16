<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * PetugasSeeder - Creates default staff/petugas account
 */
class PetugasSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $password = env('SEED_PETUGAS_PASSWORD');
        if (empty($password)) {
            if (app()->isProduction()) {
                throw new \RuntimeException('SEED_PETUGAS_PASSWORD must be set before running PetugasSeeder in production.');
            }
            $password = 'ChangeMeLocalPetugas123!';
        }

        $email = env('SEED_PETUGAS_EMAIL', 'petugas@samrifa.com');
        User::firstOrCreate(
            ['email' => $email],
            [
                'name' => 'Petugas Lapangan',
                'password' => Hash::make($password),
                'role' => 'petugas',
                'email_verified_at' => now(),
            ]
        );

        $this->command?->info("Default petugas account ensured: {$email}");
    }
}
