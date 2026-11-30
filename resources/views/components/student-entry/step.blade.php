@props([
    'index',
    'label',
    'active' => false,
])

<button
    type="button"
    class="student-entry-step {{ $active ? 'is-active' : '' }}"
    data-step-indicator="{{ $index }}"
>
    <span>
        @if ($active)
            <i class="ph-bold ph-check"></i>
        @else
            {{ $index + 1 }}
        @endif
    </span>

    <strong>{{ $label }}</strong>
</button>