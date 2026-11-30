@props([
    'name' => null,
    'id' => null,
    'label' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => null,
    'help' => null,
    'errorName' => null,
    'wrapperClass' => 'student-entry-field',
    'wide' => false,
])

@php
    $fieldId = $id ?? $name;
    $errorKey = $errorName ?? $name;
    $fieldValue = $name ? old($name, $value) : $value;
    $classes = trim($wrapperClass . ($wide ? ' student-entry-field--wide' : ''));
@endphp

<div class="{{ $classes }}">
    @if ($label)
        <label for="{{ $fieldId }}">{{ $label }}</label>
    @endif

    <input
        id="{{ $fieldId }}"
        @if ($name) name="{{ $name }}" @endif
        type="{{ $type }}"
        value="{{ $fieldValue }}"
        @if ($placeholder) placeholder="{{ $placeholder }}" @endif
        {{ $attributes }}
    >

    @if ($help)
        <small class="field-help">{{ $help }}</small>
    @endif

    @if ($errorKey)
        @error($errorKey)
            <small class="field-error">{{ $message }}</small>
        @enderror
    @endif
</div>