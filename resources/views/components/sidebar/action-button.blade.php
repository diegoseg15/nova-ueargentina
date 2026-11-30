@props([
    'icon',
    'label',
    'title' => null,
    'type' => 'button',
    'labelClass' => 'nav-label',
])

<button
    type="{{ $type }}"
    title="{{ $title ?? $label }}"
    {{ $attributes->class(['sidebar-action-button']) }}
>
    <span class="nav-icon" aria-hidden="true">
        <i class="ph-bold {{ $icon }}"></i>
    </span>

    <span class="{{ $labelClass }}">{{ $label }}</span>
</button>