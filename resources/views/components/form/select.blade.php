@props([
    'name',
    'id' => null,
    'label' => null,
    'options' => [],
    'selected' => null,
    'placeholder' => null,
    'help' => null,
    'errorName' => null,
    'wrapperClass' => 'student-entry-field',
    'wide' => false,
])

@php
    $fieldId = $id ?? $name;
    $errorKey = $errorName ?? $name;
    $selectedValue = old($name, $selected);
    $classes = trim($wrapperClass . ($wide ? ' student-entry-field--wide' : ''));
@endphp

<div class="{{ $classes }}">
    @if ($label)
        <label for="{{ $fieldId }}">{{ $label }}</label>
    @endif

    <select id="{{ $fieldId }}" name="{{ $name }}" {{ $attributes }}>
        @if ($placeholder)
            <option value="">{{ $placeholder }}</option>
        @endif

        @foreach ($options as $value => $text)
            <option value="{{ $value }}" @selected((string) $selectedValue === (string) $value)>
                {{ $text }}
            </option>
        @endforeach
    </select>

    @if ($help)
        <small class="field-help">{{ $help }}</small>
    @endif

    @error($errorKey)
        <small class="field-error">{{ $message }}</small>
    @enderror
</div>