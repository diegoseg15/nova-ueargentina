@props([
    'name',
    'id' => null,
    'label' => null,
    'title' => 'Subir archivo',
    'description' => null,
    'icon' => 'ph-camera',
    'errorName' => null,
    'wrapperClass' => 'student-entry-field',
    'wide' => false,
])

@php
    $fieldId = $id ?? $name;
    $errorKey = $errorName ?? $name;
    $classes = trim($wrapperClass . ($wide ? ' student-entry-field--wide' : ''));
@endphp

<div class="{{ $classes }}">
    @if ($label)
        <label for="{{ $fieldId }}">{{ $label }}</label>
    @endif

    <label class="student-entry-upload" for="{{ $fieldId }}">
        <i class="ph-bold {{ $icon }}"></i>

        <span>
            <strong>{{ $title }}</strong>

            @if ($description)
                <small>{{ $description }}</small>
            @endif
        </span>
    </label>

    <input
        id="{{ $fieldId }}"
        name="{{ $name }}"
        type="file"
        class="student-entry-upload-input"
        {{ $attributes }}
    >

    @error($errorKey)
        <small class="field-error">{{ $message }}</small>
    @enderror
</div>