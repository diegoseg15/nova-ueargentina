@props([
    'item',
])

@php
    $user = auth()->user();

    $enabled = $item['enabled'] ?? true;

    $permissionList = collect($item['permissions'] ?? [])
        ->filter()
        ->values();

    if (! empty($item['permission'])) {
        $permissionList->push($item['permission']);
    }

    $match = $item['match'] ?? 'any';

    $canRender = $enabled && $permissionList->isEmpty();

    if ($enabled && ! $canRender && $user) {
        $canRender = $match === 'all'
            ? $permissionList->every(fn ($permission) => $user->hasPermission($permission))
            : $permissionList->contains(fn ($permission) => $user->hasPermission($permission));
    }

    $activePattern = $item['active'] ?? null;
@endphp

@if ($canRender)
    @php
        $href = $item['href'] ?? route($item['route']);
        $label = $item['label'];
        $title = $item['title'] ?? $label;
        $icon = $item['icon'];
        $isActive = $activePattern ? request()->routeIs($activePattern) : false;
    @endphp

    <a
        href="{{ $href }}"
        title="{{ $title }}"
        {{ $attributes->class([
            'is-active' => $isActive,
        ]) }}
    >
        <span class="nav-icon" aria-hidden="true">
            <i class="ph-bold {{ $icon }}"></i>
        </span>

        <span class="nav-label">{{ $label }}</span>
    </a>
@endif