<?php

namespace Database\Seeders;

use App\Models\NovaPermission;
use App\Models\NovaRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class NovaPermissionSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Roles
        |--------------------------------------------------------------------------
        */

        $roles = [
            [
                'slug' => 'admin',
                'name' => 'Administrador de plataforma',
                'description' =>
                    'Acceso completo a toda la aplicación NOVA.',
                'is_system' => true,
            ],
            [
                'slug' => 'admin_institucion',
                'name' => 'Administrador institucional',
                'description' =>
                    'Administra la operación de una institución específica sin modificar permisos globales.',
                'is_system' => true,
            ],
            [
                'slug' => 'coordinador',
                'name' => 'Coordinador académico',
                'description' =>
                    'Gestiona estudiantes, matrículas y seguimiento académico.',
                'is_system' => true,
            ],
            [
                'slug' => 'docente',
                'name' => 'Docente',
                'description' =>
                    'Consulta estudiantes y seguimiento académico.',
                'is_system' => true,
            ],
        ];

        foreach ($roles as $role) {
            NovaRole::query()->updateOrCreate(
                [
                    'slug' => $role['slug'],
                ],
                $role
            );
        }

        /*
         * Migración histórica de secretaria.
         */
        User::query()
            ->where('role', 'secretaria')
            ->update([
                'role' => 'admin_institucion',
            ]);

        NovaRole::query()
            ->where('slug', 'secretaria')
            ->delete();


        /*
        |--------------------------------------------------------------------------
        | Permisos
        |--------------------------------------------------------------------------
        */

        $permissions = [
            [
                'key' => 'dashboard.view',
                'module' => 'Dashboard',
                'name' => 'Ver dashboard',
                'description' =>
                    'Permite acceder al panel principal.',
            ],

            /*
            |--------------------------------------------------------------------------
            | Estudiantes
            |--------------------------------------------------------------------------
            */

            [
                'key' => 'students.view',
                'module' => 'Estudiantes',
                'name' => 'Ver estudiantes',
                'description' =>
                    'Permite consultar estudiantes desde Moodle.',
            ],
            [
                'key' => 'students.create',
                'module' => 'Estudiantes',
                'name' => 'Agregar estudiantes',
                'description' =>
                    'Permite crear estudiantes y matricularlos en una materia inicial.',
            ],
            [
                'key' => 'students.enroll',
                'module' => 'Estudiantes',
                'name' => 'Matricular estudiantes',
                'description' =>
                    'Permite matricular estudiantes en materias.',
            ],
            [
                'key' => 'students.progress',
                'module' => 'Estudiantes',
                'name' => 'Gestionar avance académico',
                'description' =>
                    'Permite pasar estudiantes de una materia a otra.',
            ],

            /*
            |--------------------------------------------------------------------------
            | Pagos
            |--------------------------------------------------------------------------
            */

            [
                'key' => 'payments.view',
                'module' => 'Pagos',
                'name' => 'Ver pagos',
                'description' =>
                    'Permite acceder al módulo y consultar los pagos registrados.',
            ],
            [
                'key' => 'payments.create',
                'module' => 'Pagos',
                'name' => 'Registrar pagos',
                'description' =>
                    'Permite registrar nuevos pagos de estudiantes.',
            ],
            [
                'key' => 'payments.edit',
                'module' => 'Pagos',
                'name' => 'Editar pagos',
                'description' =>
                    'Permite corregir pagos. Los usuarios normales únicamente pueden editar los pagos que ellos registraron.',
            ],
            [
                'key' => 'payments.void',
                'module' => 'Pagos',
                'name' => 'Anular pagos',
                'description' =>
                    'Permite anular pagos registrados.',
            ],
            [
                'key' => 'payments.report',
                'module' => 'Pagos',
                'name' => 'Ver informe de pagos',
                'description' =>
                    'Permite acceder a informes financieros. Disponible únicamente para administradores.',
            ],

            /*
            |--------------------------------------------------------------------------
            | Moodle
            |--------------------------------------------------------------------------
            */

            [
                'key' => 'moodle_connections.manage',
                'module' => 'Configuración Moodle',
                'name' => 'Gestionar conexiones Moodle',
                'description' =>
                    'Permite crear, editar, probar y eliminar conexiones Moodle.',
            ],
            [
                'key' => 'moodle_connections.tokens.manage',
                'module' => 'Configuración Moodle',
                'name' => 'Guardar tokens Moodle',
                'description' =>
                    'Permite registrar o actualizar tokens de conexión con Moodle.',
            ],

            /*
            |--------------------------------------------------------------------------
            | Seguridad
            |--------------------------------------------------------------------------
            */

            [
                'key' => 'roles.manage',
                'module' => 'Seguridad',
                'name' => 'Gestionar roles y permisos',
                'description' =>
                    'Permite configurar lo que puede hacer cada rol.',
            ],

            /*
            |--------------------------------------------------------------------------
            | Configuración académica
            |--------------------------------------------------------------------------
            */

            [
                'key' => 'student_entry_routes.manage',
                'module' => 'Configuración académica',
                'name' => 'Gestionar rutas de ingreso',
                'description' =>
                    'Permite definir a qué plataforma, periodo y curso puede ingresar un estudiante.',
            ],
        ];

        foreach ($permissions as $permission) {
            NovaPermission::query()->updateOrCreate(
                [
                    'key' => $permission['key'],
                ],
                $permission
            );
        }


        /*
        |--------------------------------------------------------------------------
        | Permisos iniciales
        |--------------------------------------------------------------------------
        |
        | Solo aplicamos valores predeterminados cuando un rol todavía
        | no tiene absolutamente ningún permiso.
        |
        | De esta forma volver a ejecutar el seeder NO destruye ni
        | reestablece lo configurado desde Roles y permisos.
        |
        */

        $assignDefaultsIfEmpty = function (
            string $roleSlug,
            array $permissionKeys
        ): void {
            $role = NovaRole::query()
                ->find($roleSlug);

            if (! $role) {
                return;
            }

            if ($role->permissions()->exists()) {
                return;
            }

            $permissionIds =
                NovaPermission::query()
                    ->whereIn(
                        'key',
                        $permissionKeys
                    )
                    ->pluck('id')
                    ->all();

            $role->permissions()
                ->sync($permissionIds);
        };


        $assignDefaultsIfEmpty(
            'admin_institucion',
            [
                'dashboard.view',

                'students.view',
                'students.create',
                'students.enroll',
                'students.progress',

                'payments.view',
                'payments.create',
                'payments.edit',
                'payments.void',
                'payments.report',

                'moodle_connections.manage',
                'moodle_connections.tokens.manage',

                'student_entry_routes.manage',
            ]
        );

        $assignDefaultsIfEmpty(
            'coordinador',
            [
                'dashboard.view',

                'students.view',
                'students.create',
                'students.enroll',
                'students.progress',
            ]
        );

        $assignDefaultsIfEmpty(
            'docente',
            [
                'dashboard.view',
                'students.view',
            ]
        );
    }
}