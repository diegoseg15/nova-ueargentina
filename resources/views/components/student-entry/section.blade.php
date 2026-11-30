@props([
    'index',
    'title',
    'description' => null,
    'hidden' => false,
])

<section
    class="student-entry-section {{ $hidden ? 'is-hidden' : '' }}"
    data-entry-section="{{ $index }}"
>
    <!-- <div class="student-entry-section__title">
        <strong>{{ $title }}</strong>

        @if ($description)
            <span>{{ $description }}</span>
        @endif
    </div> -->

    <div class="student-entry-grid">
        {{ $slot }}
    </div>
</section>