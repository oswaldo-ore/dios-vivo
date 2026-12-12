<?php

declare(strict_types=1);

namespace Tests\Concerns;

use App\Models\Rol;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

trait SeedsRoles
{
    protected Rol $superAdminRol;
    protected Rol $adminRol;

    protected function seedRoles(): void
    {
        $this->superAdminRol = Rol::create(['name' => 'super admin']);
        $this->adminRol      = Rol::create(['name' => 'administrador']);
        Rol::create(['name' => 'secretaria']);
    }

    protected function createAdminUser(
        string $email = 'admin@test.local',
        string $ci = '0001'
    ): User {
        return User::create([
            'name'       => 'Admin',
            'last_name'  => 'Test',
            'ci'         => $ci,
            'email'      => $email,
            'telephone'  => '00000000',
            'password'   => Hash::make('password'),
            'rol_id'     => $this->superAdminRol->id,
            'is_enabled' => true,
        ]);
    }
}
