<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UsuarioAccesoSeeder extends Seeder
{
    /**
     * Crea o actualiza las cuentas base de acceso por rol de forma idempotente.
     */
    public function run(): void
    {
        $cuentas = [
            [
                'name' => 'Administrador Mapa Lácteo',
                'email' => 'administrador@mapalacteo.test',
                'password' => 'admin123#',
                'rol' => 'administrador',
            ],
            [
                'name' => 'Propietario Comercio',
                'email' => 'propietario@mapalacteo.test',
                'password' => 'propietario123#',
                'rol' => 'comercio',
            ],
            [
                'name' => 'Emprendedor Lácteo',
                'email' => 'emprendedor@mapalacteo.test',
                'password' => 'emprendedor123#',
                'rol' => 'emprendedor',
            ],
        ];

        foreach ($cuentas as $datos) {
            $usuario = User::query()->firstOrNew(['email' => $datos['email']]);
            $usuario->name = $datos['name'];
            $usuario->password = $datos['password'];
            $usuario->rol = $datos['rol'];
            $usuario->suspendido_en = null;
            $usuario->email_verified_at ??= now();
            $usuario->save();
        }
    }
}
