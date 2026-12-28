<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    /**
     * Crea el administrador a partir de ADMIN_EMAIL y ADMIN_PASSWORD del .env.
     *
     * La contraseña ya no va escrita en el código. En el servidor es mejor no
     * usar este seeder y crear el usuario con: php artisan admin:crear
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('ADMIN_EMAIL y ADMIN_PASSWORD no están definidos: no se creó el administrador. Usa "php artisan admin:crear".');

            return;
        }

        $existe = DB::table('ev_users')->where('email', $email)->exists();

        DB::table('ev_users')->updateOrInsert(
            ['email' => $email],
            [
                'name' => 'Administrador',
                'password' => Hash::make($password),
                'role_id' => DB::table('ev_roles')->where('name', 'admin')->value('id'),
                'updated_at' => now(),
            ] + ($existe ? [] : ['created_at' => now()])
        );
    }
}
