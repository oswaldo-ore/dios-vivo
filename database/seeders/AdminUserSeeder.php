<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Env;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * Provision the first administrator explicitly, outside the default seed path.
 *
 * Required environment variables: ADMIN_EMAIL, ADMIN_PASSWORD.
 * Optional: ADMIN_NAME, ADMIN_LAST_NAME, ADMIN_CI, ADMIN_TELEPHONE.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = Env::get('ADMIN_EMAIL');
        $password = Env::get('ADMIN_PASSWORD');

        if (! is_string($email) || $email === '' || ! is_string($password) || $password === '') {
            throw new RuntimeException('ADMIN_EMAIL and ADMIN_PASSWORD are required to seed an administrator.');
        }

        User::create([
            'name' => (string) (Env::get('ADMIN_NAME') ?? 'Administrador'),
            'last_name' => (string) (Env::get('ADMIN_LAST_NAME') ?? ''),
            'ci' => (string) (Env::get('ADMIN_CI') ?? ''),
            'email' => $email,
            'telephone' => (string) (Env::get('ADMIN_TELEPHONE') ?? ''),
            'password' => Hash::make($password),
            'rol_id' => 1,
        ]);
    }
}
