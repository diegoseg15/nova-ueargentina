@extends('settings.layout')

@section('settings-title', 'Rutas de ingreso')

@section('settings-description')
Define a qué plataforma, periodo, curso y materia inicial puede ingresar un estudiante al momento de registrar un nuevo ingreso.
@endsection

@section('settings-panel')
@if (session('status'))
<div class="settings-alert">
    {{ session('status') }}
</div>
@endif

@if (session('error'))
<div class="settings-alert settings-alert--error">
    {{ session('error') }}
</div>
@endif

@if ($apiError)
<div class="settings-alert settings-alert--error">
    {{ $apiError }}
</div>
@endif

@if ($errors->any())
<div class="settings-alert settings-alert--error">
    Revisa la plataforma, periodo, curso y materia seleccionada.
</div>
@endif

<section class="entry-routes-page">

    <div class="entry-routes-layout">
        <article class="entry-route-builder">
            <div class="entry-route-builder__header">
                <div>
                    <span>Nueva ruta</span>
                    <h3>Habilitar ingreso</h3>
                    <p>
                        Selecciona la ruta académica permitida para registrar nuevos estudiantes.
                    </p>
                </div>
            </div>

            @if ($connections->isEmpty())
            <div class="entry-route-empty-state">
                <i class="ph-bold ph-plugs-connected"></i>
                <strong>No hay plataformas Moodle activas</strong>
                <span>
                    Primero registra y activa una conexión Moodle para poder configurar rutas.
                </span>
            </div>
            @else
            <form method="GET" action="{{ route('settings.student-entry-routes.index') }}" class="entry-route-form">
                <div class="entry-route-step">
                    <div class="entry-route-step__number">1</div>

                    <div class="entry-route-field">
                        <label for="moodle_connection_id">Plataforma Moodle</label>
                        <select id="moodle_connection_id" name="moodle_connection_id">
                            @foreach ($connections as $connection)
                            <option
                                value="{{ $connection->id }}"
                                @selected((int) $filters['moodle_connection_id']===$connection->id)
                                >
                                {{ $connection->name }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="entry-route-step">
                    <div class="entry-route-step__number">2</div>

                    <div class="entry-route-field">
                        <label for="period_id">Periodo permitido</label>
                        <select id="period_id" name="period_id">
                            <option value="">Selecciona un periodo</option>

                            @foreach ($periods as $period)
                            <option
                                value="{{ $period['id'] }}"
                                @selected((int) $filters['period_id']===(int) $period['id'])>
                                {{ $period['name'] }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="entry-route-step">
                    <div class="entry-route-step__number">3</div>

                    <div class="entry-route-field">
                        <label for="course_category_id">Curso permitido</label>
                        <select
                            id="course_category_id"
                            name="course_category_id"
                            @disabled(! $filters['period_id'])>
                            <option value="">Selecciona un curso</option>

                            @foreach ($courses as $course)
                            <option
                                value="{{ $course['id'] }}"
                                @selected((int) $filters['course_category_id']===(int) $course['id'])>
                                {{ $course['name'] }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="entry-route-step">
                    <div class="entry-route-step__number">4</div>

                    <div class="entry-route-field">
                        <label for="subject_id">Materia inicial</label>
                        <select
                            id="subject_id"
                            name="subject_id"
                            @disabled(! $filters['course_category_id'])>
                            <option value="">Selecciona una materia</option>

                            @foreach ($subjects as $subject)
                            <option
                                value="{{ $subject['id'] }}"
                                @selected((int) $filters['subject_id']===(int) $subject['id'])>
                                {{ $subject['fullname'] }}
                            </option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </form>

            @if (
            $filters['moodle_connection_id'] &&
            $filters['period_id'] &&
            $filters['course_category_id'] &&
            $filters['subject_id']
            )
            <form method="POST" action="{{ route('settings.student-entry-routes.store') }}" class="entry-route-preview">
                @csrf

                <input type="hidden" name="moodle_connection_id" value="{{ $filters['moodle_connection_id'] }}">
                <input type="hidden" name="period_id" value="{{ $filters['period_id'] }}">
                <input type="hidden" name="course_category_id" value="{{ $filters['course_category_id'] }}">
                <input type="hidden" name="subject_id" value="{{ $filters['subject_id'] }}">

                <div class="entry-route-preview__icon">
                    <i class="ph-bold ph-check-circle"></i>
                </div>

                <div class="entry-route-preview__content">
                    <strong>Ruta lista para habilitar</strong>
                    <span>
                        Los nuevos ingresos podrán iniciar en la materia configurada para este curso.
                    </span>
                </div>

                <button type="submit" class="entry-route-button">
                    <i class="ph-bold ph-check"></i>
                    Habilitar ruta
                </button>
            </form>
            @else
            <div class="entry-route-helper">
                <i class="ph-bold ph-info"></i>
                Completa los 4 pasos para habilitar una nueva ruta de ingreso.
            </div>
            @endif
            @endif
        </article>

        <article class="entry-routes-active-card">
            <div class="entry-routes-active-card__header">
                <div>
                    <span>Rutas activas</span>
                    <h3>Ingresos permitidos</h3>
                    <p>
                        Estas rutas aparecerán en el formulario de nuevo ingreso.
                    </p>
                </div>

                <strong>{{ $entryRoutes->count() }}</strong>
            </div>

            <div class="entry-routes-list">
                @forelse ($entryRoutes as $route)
                <div class="entry-route-item">
                    <div class="entry-route-item__icon">
                        <i class="ph-bold ph-graduation-cap"></i>
                    </div>

                    <div class="entry-route-item__content">
                        <strong>{{ $route->course_name }}</strong>

                        <div class="entry-route-item__meta">
                            <span>
                                <i class="ph-bold ph-book-open"></i>
                                Inicio: {{ $route->subject_name }}
                            </span>

                            <span>
                                <i class="ph-bold ph-calendar-blank"></i>
                                {{ $route->period_name }}
                            </span>

                            <span>
                                <i class="ph-bold ph-plugs-connected"></i>
                                {{ $route->moodleConnection?->name ?? 'Moodle' }}
                            </span>
                        </div>
                    </div>

                    <form
                        method="POST"
                        action="{{ route('settings.student-entry-routes.destroy', $route) }}"
                        onsubmit="return confirm('¿Eliminar esta ruta de ingreso?')">
                        @csrf
                        @method('DELETE')

                        <button type="submit" class="entry-route-delete" title="Eliminar ruta">
                            <i class="ph-bold ph-trash"></i>
                        </button>
                    </form>
                </div>
                @empty
                <div class="entry-routes-empty">
                    <i class="ph-bold ph-path"></i>
                    <strong>No hay rutas configuradas</strong>
                    <span>
                        Configura al menos una ruta para poder registrar nuevos ingresos.
                    </span>
                </div>
                @endforelse
            </div>
        </article>
    </div>
</section>

@push('scripts')
<script>
    (() => {
        const form = document.querySelector('.entry-route-form');
        const moodleConnectionSelect = document.getElementById('moodle_connection_id');
        const periodSelect = document.getElementById('period_id');
        const courseSelect = document.getElementById('course_category_id');
        const subjectSelect = document.getElementById('subject_id');

        if (!form) return;

        moodleConnectionSelect?.addEventListener('change', () => {
            if (periodSelect) periodSelect.value = '';
            if (courseSelect) courseSelect.value = '';
            if (subjectSelect) subjectSelect.value = '';
            form.submit();
        });

        periodSelect?.addEventListener('change', () => {
            if (courseSelect) courseSelect.value = '';
            if (subjectSelect) subjectSelect.value = '';
            form.submit();
        });

        courseSelect?.addEventListener('change', () => {
            if (subjectSelect) subjectSelect.value = '';
            form.submit();
        });

        subjectSelect?.addEventListener('change', () => {
            form.submit();
        });
    })();
</script>
@endpush
@endsection