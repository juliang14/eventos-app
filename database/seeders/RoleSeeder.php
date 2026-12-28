<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        // insertOrIgnore: se puede ejecutar en cada despliegue sin duplicar ni fallar.
        DB::table('ev_roles')->insertOrIgnore([
            ['name' => 'admin'],
            ['name' => 'user'],
        ]);
    }
}
