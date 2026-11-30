<!DOCTYPE html>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'NOVA')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link
        rel="stylesheet"
        href="https://cdn.jsdelivr.net/npm/@phosphor-icons/web@2.1.2/src/bold/style.css">

    @stack('styles')
</head>

<body>
    <div class="sidebar-backdrop" data-sidebar-close></div>

    <div class="app-layout">
        @include('partials.sidebar')

        <main class="main-content">
            <div class="mobile-topbar">
                <button
                    class="mobile-menu-button"
                    type="button"
                    data-sidebar-mobile-toggle
                    aria-label="Abrir menú">
                    <i class="ph-bold ph-list"></i>
                </button>
            </div>

            @yield('content')
        </main>
    </div>

    @stack('scripts')
</body>

</html>