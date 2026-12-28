<?php

namespace App\Console\Commands;

use App\Models\Role;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;

/**
 * Crea el administrador (o le cambia la contraseña) sin dejar la clave
 * escrita en el código, en el repositorio ni en variables del servidor.
 *
 *   php artisan admin:crear
 *   docker exec -it eventos-web php artisan admin:crear     (en el servidor)
 */
class CrearAdmin extends Command
{
    protected $signature = 'admin:crear {email? : Correo del administrador}';

    protected $description = 'Crea el usuario administrador o actualiza su contraseña';

    public function handle(): int
    {
        $email = strtolower(trim((string) ($this->argument('email') ?: $this->ask('Correo del administrador'))));

        if (Validator::make(['email' => $email], ['email' => 'required|email'])->fails()) {
            $this->error('El correo no es válido.');

            return self::FAILURE;
        }

        $existente = User::where('email', $email)->first();
        $nombre = $existente?->name ?? $this->ask('Nombre', 'Administrador');

        $clave = (string) $this->secret('Contraseña (mínimo 10 caracteres)');

        if (mb_strlen($clave) < 10) {
            $this->error('La contraseña debe tener al menos 10 caracteres.');

            return self::FAILURE;
        }

        if ($clave !== (string) $this->secret('Repite la contraseña')) {
            $this->error('Las contraseñas no coinciden.');

            return self::FAILURE;
        }

        // Los roles deben existir antes que el usuario (ev_users.role_id).
        DB::table('ev_roles')->insertOrIgnore([
            ['name' => 'admin'],
            ['name' => 'user'],
        ]);

        $usuario = $existente ?? new User();
        $usuario->forceFill([
            'name' => $nombre,
            'email' => $email,
            'password' => Hash::make($clave),
            'role_id' => Role::where('name', 'admin')->value('id'),
        ])->save();

        $this->info($existente
            ? "Contraseña actualizada para {$email}."
            : "Administrador creado: {$email}.");

        return self::SUCCESS;
    }
}
