<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\NovaPermission;
use App\Models\NovaRole;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RolePermissionController extends Controller
{
    public function index(): View
    {
        $roles = NovaRole::query()
            ->where('is_active', true)
            ->whereIn(
                'slug',
                [
                    'admin',
                    'admin_institucion',
                    'coordinador',
                    'docente',
                ]
            )
            ->with('permissions')
            ->orderByRaw("
                CASE slug
                    WHEN 'admin' THEN 1
                    WHEN 'admin_institucion' THEN 2
                    WHEN 'coordinador' THEN 3
                    WHEN 'docente' THEN 4
                    ELSE 5
                END
            ")
            ->get();

        $permissionsByModule =
            NovaPermission::query()
                ->orderBy('module')
                ->orderBy('name')
                ->get()
                ->groupBy('module');

        return view(
            'settings.roles-permissions.index',
            [
                'roles' =>
                    $roles,

                'permissionsByModule' =>
                    $permissionsByModule,
            ]
        );
    }

    public function update(
        Request $request,
        NovaRole $role
    ): RedirectResponse {
        if ($role->slug === 'admin') {
            return redirect()
                ->route(
                    'settings.roles-permissions.index'
                )
                ->with(
                    'error',
                    'El rol administrador conserva acceso completo al sistema.'
                );
        }

        $validated =
            $request->validate([
                'permissions' => [
                    'nullable',
                    'array',
                ],

                'permissions.*' => [
                    'integer',
                    'exists:nova_permissions,id',
                ],
            ]);

        $permissionIds =
            collect(
                $validated['permissions']
                ?? []
            )
                ->map(
                    fn ($id) => (int) $id
                )
                ->unique()
                ->values();

        /*
         * El informe financiero solo puede ser
         * utilizado por:
         *
         * - admin
         * - admin_institucion
         *
         * El admin no puede modificarse desde esta
         * pantalla, por lo que aquí únicamente
         * admin_institucion puede recibirlo.
         */
        if (
            $role->slug
            !== 'admin_institucion'
        ) {
            $reportPermissionId =
                NovaPermission::query()
                    ->where(
                        'key',
                        'payments.report'
                    )
                    ->value('id');

            if ($reportPermissionId) {
                $permissionIds =
                    $permissionIds
                        ->reject(
                            fn ($id) =>
                                (int) $id
                                === (int)
                                    $reportPermissionId
                        )
                        ->values();
            }
        }

        $role->permissions()->sync(
            $permissionIds->all()
        );

        return redirect()
            ->route(
                'settings.roles-permissions.index'
            )
            ->with(
                'status',
                'Permisos actualizados correctamente.'
            );
    }
}