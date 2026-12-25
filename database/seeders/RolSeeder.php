<?php

namespace Database\Seeders;

use App\Models\Rol;
use Illuminate\Database\Seeder;

class RolSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $rol = new Rol();
        $rol->name = "super admin";
        $rol->save();
        $rol1 = new Rol();
        $rol1->name = "administrador";
        $rol1->save();
        $rol1 = new Rol();
        $rol1->name = "secretaria";
        $rol1->save();
    }
}
