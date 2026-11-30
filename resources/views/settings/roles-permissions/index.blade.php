@extends('settings.layout')

@section('settings-title', 'Roles y permisos')

@section('settings-description')
Configura qué acciones puede realizar cada rol dentro de NOVA.
@endsection

@section('settings-panel')
@if (session('status'))
<div class="settings-alert">
    {{ session('status') }}
</div>
@endif

@if (session('error'))
<div class="settings-alert settings-alert--error">
    {{ session('error') }}
</div>
@endif

<section class="roles-page">
    <div class="roles-hero">
        <div class="roles-hero__content">
            <div class="roles-hero__icon">
                <i class="ph-bold ph-shield-check"></i>
            </div>

            <div>
                <h2>Control de acceso</h2>
                <p>
                    Define qué puede ver y ejecutar cada rol dentro de NOVA. Estos permisos controlan las pantallas,
                    acciones administrativas, gestión de estudiantes y configuración del sistema.
                </p>
            </div>
        </div>

        <div class="roles-hero__stats">
            <div class="roles-stat">
                <strong>{{ $roles->count() }}</strong>
                <span>Roles</span>
            </div>

            <div class="roles-stat">
                <strong>{{ $permissionsByModule->flatten(1)->count() }}</strong>
                <span>Permisos</span>
            </div>

            <div class="roles-stat">
                <strong>{{ $permissionsByModule->count() }}</strong>
                <span>Módulos</span>
            </div>
        </div>
    </div>

    <div class="roles-grid">
        @foreach ($roles as $role)
        @php
        $roleIcon = match ($role->slug) {
        'admin' => 'ph-crown',
        'admin_institucion' => 'ph-buildings',
        'coordinador' => 'ph-user-gear',
        'docente' => 'ph-chalkboard-teacher',
        default => 'ph-user-circle',
        };
        @endphp

        <form
            method="POST"
            action="{{ route('settings.roles-permissions.update', $role) }}"
            class="role-card {{ $role->slug === 'admin' ? 'role-card--admin' : '' }}">
            @csrf
            @method('PUT')

            <div class="role-card__header">
                <div class="role-card__identity">
                    <div class="role-card__icon">
                        <i class="ph-bold {{ $roleIcon }}"></i>
                    </div>

                    <div>
                        <h3>{{ $role->name }}</h3>

                        @if ($role->description)
                        <p>{{ $role->description }}</p>
                        @endif
                    </div>
                </div>

                <div class="role-card__meta">
                    @if ($role->slug === 'admin')
                    <span class="role-badge role-badge--admin">
                        <i class="ph-bold ph-check-circle"></i>
                        Acceso total
                    </span>

                    <span class="role-badge role-badge--locked">
                        <i class="ph-bold ph-lock-key"></i>
                        Protegido
                    </span>
                    @else
                    <span class="role-badge">
                        <i class="ph-bold ph-list-checks"></i>
                        {{ $role->permissions->count() }} permisos activos
                    </span>
                    @endif
                </div>
            </div>

            <div class="permission-modules">
                @foreach ($permissionsByModule as $module => $permissions)
                <div class="permission-module">
                    <div class="permission-module__header">
                        <h4>{{ $module }}</h4>

                        <span class="permission-module__count">
                            {{ $permissions->count() }} opciones
                        </span>
                    </div>

                    <div class="permission-list">
                        @foreach ($permissions as $permission)
                        @php
                        $reportPermissionRestricted =
                        $permission->key === 'payments.report'
                        && ! in_array(
                        $role->slug,
                        [
                        'admin',
                        'admin_institucion',
                        ],
                        true
                        );

                        $permissionDisabled =
                        $role->slug === 'admin'
                        || $reportPermissionRestricted;

                        $permissionChecked =
                        $role->slug === 'admin'
                        || (
                        ! $reportPermissionRestricted
                        && $role
                        ->permissions
                        ->contains(
                        'id',
                        $permission->id
                        )
                        );
                        @endphp

                        <label
                            class="
                            permission-item
                            {{
                                $reportPermissionRestricted
                                    ? 'permission-item--restricted'
                                    : ''
                            }}
                        ">
                            <input
                                type="checkbox"
                                name="permissions[]"
                                value="{{ $permission->id }}"
                                @checked($permissionChecked)
                                @disabled($permissionDisabled)>

                            <span class="permission-check">
                                <i class="ph-bold ph-check"></i>
                            </span>

                            <span class="permission-item__content">
                                <strong>
                                    {{ $permission->name }}
                                </strong>

                                @if ($reportPermissionRestricted)
                                <small>
                                    Disponible únicamente para administrador
                                    de plataforma y administrador institucional.
                                </small>
                                @elseif ($permission->description)
                                <small>
                                    {{ $permission->description }}
                                </small>
                                @endif
                            </span>
                        </label>
                        @endforeach
                    </div>
                </div>
                @endforeach
            </div>

            <div class="role-card__actions">
                @if ($role->slug === 'admin')
                <span class="role-card__hint">
                    El administrador de plataforma conserva acceso completo a toda la aplicación NOVA.
                </span>

                <button type="button" class="roles-button roles-button--disabled" disabled>
                    <i class="ph-bold ph-lock-key"></i>
                    Administrador protegido
                </button>
                @else
                <span class="role-card__hint">
                    Los cambios se aplicarán a todos los usuarios que tengan este rol.
                </span>

                <button type="submit" class="roles-button">
                    <i class="ph-bold ph-floppy-disk"></i>
                    Guardar permisos
                </button>
                @endif
            </div>
        </form>
        @endforeach
    </div>
</section>
@endsection