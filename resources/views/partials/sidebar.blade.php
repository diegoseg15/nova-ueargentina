@php
    use App\Constants\SidebarNavigation;

    $user = auth()->user();

    $mainItems = SidebarNavigation::MAIN_ITEMS;
    $systemItems = SidebarNavigation::SYSTEM_ITEMS;
@endphp

<aside class="sidebar">
    <div class="sidebar-shell">
        <div class="sidebar-top">
            <a href="{{ route('dashboard') }}" class="institution-brand" aria-label="Institución">
                <div class="institution-brand__logo">
                    <span>LOGO</span>
                </div>

                <div class="institution-brand__meta">
                    <strong>{{ $user?->institution?->name ?? 'Institución' }}</strong>
                    <span>ERP Educativo</span>
                </div>
            </a>

            <button
                class="sidebar-collapse-button"
                type="button"
                data-sidebar-toggle
                aria-label="Contraer o expandir menú"
                aria-expanded="true"
            >
                <i class="ph-bold ph-sidebar"></i>
            </button>
        </div>

        <div class="sidebar-main">
            <nav class="sidebar-nav" aria-label="Menú principal">
                @foreach ($mainItems as $item)
                    <x-sidebar.nav-item :item="$item" />
                @endforeach
            </nav>
        </div>

        <div class="sidebar-bottom">
            <div class="sidebar-actions" aria-label="Acciones del sistema">
                @foreach ($systemItems as $item)
                    <x-sidebar.nav-item :item="$item" />
                @endforeach

                <form class="sidebar-logout-form" method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-sidebar.action-button
                        type="submit"
                        icon="ph-sign-out"
                        label="Cerrar sesión"
                        label-class="logout-label"
                    />
                </form>
            </div>

            <div class="sidebar-user-card">
                <div class="user-avatar">
                    {{ mb_strtoupper(mb_substr($user?->name ?? 'U', 0, 1)) }}
                </div>

                <div class="user-meta">
                    <strong>{{ $user?->name }}</strong>
                    <span>{{ $user?->novaRole?->name ?? $user?->role }}</span>
                </div>
            </div>

            <div class="nova-brand" aria-label="NOVA ERP">
                <div class="nova-brand__logo">
                    <span>N</span>
                </div>

                <div class="nova-brand__meta">
                    <strong>NOVA</strong>
                    <span>ERP Educativo</span>
                </div>
            </div>
        </div>
    </div>
</aside>