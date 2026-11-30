@extends('layouts.app')

@section('title')
@yield('settings-title', 'Configuración') | NOVA
@endsection

@section('page-title', 'Configuración')

@section('page-description')
Ajustes administrativos del sistema.
@endsection

@section('content')
<div class="settings-modal-backdrop">
    <section class="settings-modal" role="dialog" aria-modal="true">
        <aside class="settings-modal__sidebar">
            <div class="settings-modal__top">
                <a href="{{ route('dashboard') }}" class="settings-modal__close" aria-label="Cerrar configuración">
                    <i class="ph-bold ph-x"></i>
                </a>
            </div>

            <nav class="settings-modal__nav" aria-label="Configuración">
                @if (auth()->user()?->hasPermission('roles.manage'))
                <a
                    href="{{ route('settings.roles-permissions.index') }}"
                    class="settings-modal__nav-item {{ request()->routeIs('settings.roles-permissions.*') ? 'is-active' : '' }}">
                    <i class="ph-bold ph-shield-check"></i>
                    <span>Roles y permisos</span>
                </a>
                @endif

                @if (auth()->user()?->hasPermission('moodle_connections.manage'))
                <a
                    href="{{ route('settings.moodle-connections.index') }}"
                    class="settings-modal__nav-item {{ request()->routeIs('settings.moodle-connections.*') ? 'is-active' : '' }}">
                    <i class="ph-bold ph-plugs-connected"></i>
                    <span>Conexiones Moodle</span>
                </a>
                @endif

                @if (auth()->user()?->hasPermission('student_entry_routes.manage'))
                <a
                    href="{{ route('settings.student-entry-routes.index') }}"
                    class="settings-modal__nav-item {{ request()->routeIs('settings.student-entry-routes.*') ? 'is-active' : '' }}">
                    <i class="ph-bold ph-path"></i>
                    <span>Rutas de ingreso</span>
                </a>
                @endif
            </nav>
        </aside>

        <main class="settings-modal__content">
            <header class="settings-modal__header">
                <div>
                    <h2>@yield('settings-title', 'Configuración')</h2>

                    @hasSection('settings-description')
                    <p>@yield('settings-description')</p>
                    @endif
                </div>
            </header>

            <div class="settings-modal__body">
                @yield('settings-panel')
            </div>
        </main>
    </section>
</div>
@endsection