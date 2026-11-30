<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Catalogs\CatalogController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Grades\StudentGradeController;
use App\Http\Controllers\Payments\PaymentController;
use App\Http\Controllers\Payments\PaymentProofController;
use App\Http\Controllers\Payments\PaymentReportController;
use App\Http\Controllers\Settings\MoodleConnectionController;
use App\Http\Controllers\Settings\RolePermissionController;
use App\Http\Controllers\Settings\StudentEntryRouteController;
use App\Http\Controllers\Students\StudentDirectoryController;
use App\Http\Controllers\Students\StudentEnrollmentController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Root
|--------------------------------------------------------------------------
*/

Route::get('/', function () {
    return redirect()->route('dashboard');
});

/*
|--------------------------------------------------------------------------
| Guest routes
|--------------------------------------------------------------------------
*/

Route::middleware('guest')->group(function () {
    Route::get(
        '/login',
        [LoginController::class, 'create']
    )->name('login');

    Route::post(
        '/login',
        [LoginController::class, 'store']
    )->name('login.store');
});

/*
|--------------------------------------------------------------------------
| Authenticated routes
|--------------------------------------------------------------------------
*/

Route::middleware('auth')->group(function () {

    /*
    |--------------------------------------------------------------------------
    | Dashboard
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/dashboard',
        DashboardController::class
    )->name('dashboard');

    /*
    |--------------------------------------------------------------------------
    | Grades
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/calificaciones',
        [StudentGradeController::class, 'index']
    )
        ->middleware('permission:students.view')
        ->name('grades.index');

    /*
    |--------------------------------------------------------------------------
    | Settings
    |--------------------------------------------------------------------------
    */

    Route::get('/configuracion', function () {
        $user = request()->user();

        if (
            $user?->hasPermission(
                'roles.manage'
            )
        ) {
            return redirect()
                ->route(
                    'settings.roles-permissions.index'
                );
        }

        if (
            $user?->hasPermission(
                'student_entry_routes.manage'
            )
        ) {
            return redirect()
                ->route(
                    'settings.student-entry-routes.index'
                );
        }

        if (
            $user?->hasPermission(
                'moodle_connections.manage'
            )
        ) {
            return redirect()
                ->route(
                    'settings.moodle-connections.index'
                );
        }

        abort(
            403,
            'No tienes permisos para acceder a configuración.'
        );
    })->name('settings.index');

    Route::prefix('configuracion')
        ->name('settings.')
        ->group(function () {

            /*
            |--------------------------------------------------------------------------
            | Roles and permissions
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/roles-permisos',
                [
                    RolePermissionController::class,
                    'index',
                ]
            )
                ->middleware(
                    'permission:roles.manage'
                )
                ->name(
                    'roles-permissions.index'
                );

            Route::put(
                '/roles-permisos/{role}',
                [
                    RolePermissionController::class,
                    'update',
                ]
            )
                ->middleware(
                    'permission:roles.manage'
                )
                ->name(
                    'roles-permissions.update'
                );

            /*
            |--------------------------------------------------------------------------
            | Moodle connections
            |--------------------------------------------------------------------------
            */

            Route::post(
                '/moodle-connections/{moodleConnection}/test',
                [
                    MoodleConnectionController::class,
                    'test',
                ]
            )
                ->middleware(
                    'permission:moodle_connections.manage'
                )
                ->name(
                    'moodle-connections.test'
                );

            Route::resource(
                'moodle-connections',
                MoodleConnectionController::class
            )
                ->middleware(
                    'permission:moodle_connections.manage'
                )
                ->parameters([
                    'moodle-connections' =>
                        'moodleConnection',
                ])
                ->except([
                    'create',
                    'show',
                ]);

            /*
            |--------------------------------------------------------------------------
            | Student entry routes
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/rutas-ingreso',
                [
                    StudentEntryRouteController::class,
                    'index',
                ]
            )
                ->middleware(
                    'permission:student_entry_routes.manage'
                )
                ->name(
                    'student-entry-routes.index'
                );

            Route::post(
                '/rutas-ingreso',
                [
                    StudentEntryRouteController::class,
                    'store',
                ]
            )
                ->middleware(
                    'permission:student_entry_routes.manage'
                )
                ->name(
                    'student-entry-routes.store'
                );

            Route::delete(
                '/rutas-ingreso/{studentEntryRoute}',
                [
                    StudentEntryRouteController::class,
                    'destroy',
                ]
            )
                ->middleware(
                    'permission:student_entry_routes.manage'
                )
                ->name(
                    'student-entry-routes.destroy'
                );
        });

    /*
    |--------------------------------------------------------------------------
    | Catalogs
    |--------------------------------------------------------------------------
    */

    Route::prefix('catalogos')
        ->name('catalogs.')
        ->group(function () {

            Route::get(
                '/paises',
                [
                    CatalogController::class,
                    'countries',
                ]
            )->name('countries');

            Route::get(
                '/ecuador/provincias',
                [
                    CatalogController::class,
                    'ecuadorProvinces',
                ]
            )->name(
                'ecuador.provinces'
            );

            Route::get(
                '/ecuador/cantones',
                [
                    CatalogController::class,
                    'ecuadorCantons',
                ]
            )->name(
                'ecuador.cantons'
            );
        });

    /*
    |--------------------------------------------------------------------------
    | Students
    |--------------------------------------------------------------------------
    */

    Route::get(
        '/estudiantes',
        [
            StudentDirectoryController::class,
            'index',
        ]
    )
        ->middleware(
            'permission:students.view'
        )
        ->name('students.index');

    Route::get(
        '/estudiantes/crear',
        [
            StudentEnrollmentController::class,
            'create',
        ]
    )
        ->middleware(
            'permission:students.create'
        )
        ->name('students.create');

    Route::post(
        '/estudiantes',
        [
            StudentEnrollmentController::class,
            'store',
        ]
    )
        ->middleware(
            'permission:students.create'
        )
        ->name('students.store');

    /*
    |--------------------------------------------------------------------------
    | Payments
    |--------------------------------------------------------------------------
    */

    Route::prefix('pagos')
        ->name('payments.')
        ->group(function () {

            /*
            |--------------------------------------------------------------------------
            | Payment list
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/',
                [
                    PaymentController::class,
                    'index',
                ]
            )
                ->middleware(
                    'permission:payments.view'
                )
                ->name('index');

            /*
            |--------------------------------------------------------------------------
            | Payment creation
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/crear',
                [
                    PaymentController::class,
                    'create',
                ]
            )
                ->middleware(
                    'permission:payments.create'
                )
                ->name('create');

            Route::post(
                '/',
                [
                    PaymentController::class,
                    'store',
                ]
            )
                ->middleware([
                    'permission:payments.create',
                    'throttle:20,1',
                ])
                ->name('store');

            /*
            |--------------------------------------------------------------------------
            | Payment reports
            |--------------------------------------------------------------------------
            |
            | El middleware comprueba payments.report.
            |
            | PaymentReportController aplica además la restricción
            | de rol para que únicamente:
            |
            | - admin
            | - admin_institucion
            |
            | puedan acceder al informe.
            |
            */

            Route::get(
                '/informe',
                [
                    PaymentReportController::class,
                    'index',
                ]
            )
                ->middleware(
                    'permission:payments.report'
                )
                ->name('report');

            /*
            |--------------------------------------------------------------------------
            | Payment edition
            |--------------------------------------------------------------------------
            |
            | payments.edit es independiente de payments.create.
            |
            | La ruta valida el permiso general.
            |
            | PaymentController y UpdatePaymentRequest validan además:
            |
            | - admin y admin_institucion:
            |   pueden editar todos los pagos de su institución.
            |
            | - demás roles:
            |   únicamente los pagos registrados por ellos mismos.
            |
            */

            Route::get(
                '/{studentPayment}/editar',
                [
                    PaymentController::class,
                    'edit',
                ]
            )
                ->middleware(
                    'permission:payments.edit'
                )
                ->name('edit');

            Route::put(
                '/{studentPayment}',
                [
                    PaymentController::class,
                    'update',
                ]
            )
                ->middleware([
                    'permission:payments.edit',
                    'throttle:20,1',
                ])
                ->name('update');

            /*
            |--------------------------------------------------------------------------
            | Payment proof
            |--------------------------------------------------------------------------
            */

            Route::get(
                '/{studentPayment}/comprobante',
                [
                    PaymentProofController::class,
                    'show',
                ]
            )
                ->middleware(
                    'permission:payments.view'
                )
                ->name('proof');

            /*
            |--------------------------------------------------------------------------
            | Payment void
            |--------------------------------------------------------------------------
            */

            Route::post(
                '/{studentPayment}/anular',
                [
                    PaymentController::class,
                    'void',
                ]
            )
                ->middleware([
                    'permission:payments.void',
                    'throttle:20,1',
                ])
                ->name('void');
        });

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    */

    Route::post(
        '/logout',
        [
            LoginController::class,
            'destroy',
        ]
    )->name('logout');

    /*
     * Evita que GET /logout cierre la sesión.
     * El cierre real únicamente se realiza
     * mediante POST + CSRF.
     */
    Route::get('/logout', function () {
        return redirect()
            ->route('dashboard');
    });
});