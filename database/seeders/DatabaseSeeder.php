<?php

namespace Database\Seeders;

use App\Models\Institution;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            NovaPermissionSeeder::class,
        ]);

        $this->call(EcuadorLocationSeeder::class);

        $this->call([
            NovaPermissionSeeder::class,
            EcuadorLocationSeeder::class,
            PaymentConceptSeeder::class,
        ]);

        $institution = Institution::query()->firstOrCreate(
            ['slug' => 'institucion-demo'],
            [
                'name' => 'Institución Demo',
                'is_active' => true,
            ]
        );

        $users = [
            [
                'name' => 'Administrador de Plataforma',
                'email' => 'admin@nova.test',
                'password' => 'AdminNova2026*',
                'role' => 'admin',
            ],
            [
                'name' => 'Administrador Institucional',
                'email' => 'admin.institucion@nova.test',
                'password' => 'AdminInstitucion2026*',
                'role' => 'admin_institucion',
            ],
            [
                'name' => 'Coordinador Académico',
                'email' => 'coordinador@nova.test',
                'password' => 'CoordinadorNova2026*',
                'role' => 'coordinador',
            ],
            [
                'name' => 'Docente Demo',
                'email' => 'docente@nova.test',
                'password' => 'DocenteNova2026*',
                'role' => 'docente',
            ],
        ];

        foreach ($users as $user) {
            User::query()->updateOrCreate(
                ['email' => $user['email']],
                [
                    'institution_id' => $institution->id,
                    'name' => $user['name'],
                    'password' => $user['password'],
                    'role' => $user['role'],
                    'is_active' => true,
                ]
            );
        }
    }
}
