@extends('layouts.app')

@section('title', 'Estudiantes | NOVA')

@section('page-title', 'Estudiantes')

@section('page-description')
    Consulta estudiantes matriculados desde Moodle por periodo, curso y materia.
@endsection

@section('content')
    @if ($apiError)
        <div class="students-alert students-alert--error">
            <i class="ph-bold ph-warning-circle"></i>
            <span>{{ $apiError }}</span>
        </div>
    @endif

    <section class="students-page">
        <section class="students-panel">
            <div class="students-panel__header">
                <div>
                    <span class="students-panel__eyebrow">Gestión académica</span>
                    <h2>Estudiantes</h2>
                    <p>
                        Consulta estudiantes matriculados desde Moodle según periodo, curso y materia.
                    </p>
                </div>

                <!-- <div class="students-panel__summary">
                    <strong>{{ $students->total() }}</strong>
                    <span>resultado{{ $students->total() === 1 ? '' : 's' }}</span>
                </div> -->
            </div>

            <form method="GET" action="{{ route('students.index') }}" class="students-filters">
                <div class="filter-field filter-field--search">
                    <label for="search">Buscar estudiante</label>

                    <div class="filter-search-control">
                        <i class="ph-bold ph-magnifying-glass"></i>
                        <input
                            id="search"
                            name="search"
                            type="search"
                            value="{{ $filters['search'] }}"
                            placeholder="Nombre, correo, usuario o cédula"
                        >
                    </div>
                </div>

                <div class="filter-field">
                    <label for="moodle_connection_id">Moodle</label>
                    <select id="moodle_connection_id" name="moodle_connection_id">
                        @foreach ($connections as $connection)
                            <option
                                value="{{ $connection->id }}"
                                @selected((int) $filters['moodle_connection_id'] === $connection->id)
                            >
                                {{ $connection->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-field">
                    <label for="period_id">Periodo</label>
                    <select id="period_id" name="period_id">
                        <option value="">Todos</option>

                        @foreach ($periods as $period)
                            <option
                                value="{{ $period['id'] }}"
                                @selected((int) $filters['period_id'] === (int) $period['id'])
                            >
                                {{ $period['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-field">
                    <label for="course_category_id">Curso</label>
                    <select
                        id="course_category_id"
                        name="course_category_id"
                        @disabled(! $filters['period_id'])
                    >
                        <option value="">Todos</option>

                        @foreach ($courses as $course)
                            <option
                                value="{{ $course['id'] }}"
                                @selected((int) $filters['course_category_id'] === (int) $course['id'])
                            >
                                {{ $course['name'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-field">
                    <label for="subject_id">Materia</label>
                    <select
                        id="subject_id"
                        name="subject_id"
                        @disabled(! $filters['course_category_id'])
                    >
                        <option value="">Selecciona</option>

                        <option value="all" @selected($filters['subject_id'] === 'all')>
                            Todas
                        </option>

                        @foreach ($subjects as $subject)
                            <option
                                value="{{ $subject['id'] }}"
                                @selected((string) $filters['subject_id'] === (string) $subject['id'])
                            >
                                {{ $subject['fullname'] }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="filter-actions">
                    <button type="submit" class="students-primary-button">
                        <i class="ph-bold ph-funnel"></i>
                        Filtrar
                    </button>

                    <a href="{{ route('students.index') }}" class="students-secondary-button">
                        Limpiar
                    </a>
                </div>
            </form>

            @if ($filters['period_id'] || $filters['course_category_id'] || $filters['subject_id'] || $filters['search'])
                <div class="students-active-filters">
                    <span>Filtros activos</span>

                    @if ($filters['search'])
                        <strong>Búsqueda: {{ $filters['search'] }}</strong>
                    @endif

                    @if ($filters['period_id'])
                        <strong>Periodo seleccionado</strong>
                    @endif

                    @if ($filters['course_category_id'])
                        <strong>Curso seleccionado</strong>
                    @endif

                    @if ($filters['subject_id'])
                        <strong>Materia seleccionada</strong>
                    @endif
                </div>
            @endif
        </section>

        <article class="students-card">
            <div class="students-card__header">
                <div>
                    <h3>Listado</h3>
                    <p>
                        {{ $students->total() }} estudiante{{ $students->total() === 1 ? '' : 's' }}
                        encontrado{{ $students->total() === 1 ? '' : 's' }}
                    </p>
                </div>
            </div>

            <div class="students-table-wrapper">
                <table class="students-table">
                    <thead>
                        <tr>
                            <th>Estudiante</th>
                            <th>Correo</th>
                            <th>Periodo</th>
                            <th>Curso</th>
                            <th>Materia</th>
                            <th>Último acceso</th>
                        </tr>
                    </thead>

                    <tbody>
                        @forelse ($students as $student)
                            <tr>
                                <td>
                                    <div class="student-cell">
                                        @if ($student['profile_image'])
                                            <img src="{{ $student['profile_image'] }}" alt="{{ $student['fullname'] }}">
                                        @else
                                            <span>
                                                {{ mb_strtoupper(mb_substr($student['fullname'], 0, 1)) }}
                                            </span>
                                        @endif

                                        <div>
                                            <strong>{{ $student['fullname'] }}</strong>

                                            @if ($student['idnumber'])
                                                <small>C.I. {{ $student['idnumber'] }}</small>
                                            @elseif ($student['username'])
                                                <small>{{ $student['username'] }}</small>
                                            @else
                                                <small>ID Moodle: {{ $student['moodle_id'] }}</small>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="student-email">
                                        {{ $student['email'] }}
                                    </span>
                                </td>

                                <td>
                                    <span class="students-badge students-badge--period">
                                        {{ $student['period_name'] }}
                                    </span>
                                </td>

                                <td>
                                    <span class="students-course">
                                        {{ $student['course_name'] }}
                                    </span>
                                </td>

                                <td>
                                    @if (count($student['subjects']) > 1)
                                        <span
                                            class="students-badge students-badge--subject"
                                            title="{{ implode(', ', $student['subjects']) }}"
                                        >
                                            {{ count($student['subjects']) }} materias
                                        </span>
                                    @else
                                        <span class="students-subject">
                                            {{ $student['subject_name'] }}
                                        </span>
                                    @endif
                                </td>

                                <td>
                                    <span class="students-last-access">
                                        <i class="ph-bold ph-clock"></i>
                                        {{ $student['last_access'] }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6">
                                    <div class="students-empty">
                                        <div class="students-empty__icon">
                                            <i class="ph-bold ph-student"></i>
                                        </div>

                                        <strong>No hay estudiantes para mostrar</strong>
                                        <span>Selecciona periodo, curso y materia para consultar Moodle.</span>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="students-pagination">
                {{ $students->onEachSide(1)->links('vendor.pagination.nova') }}
            </div>
        </article>
    </section>

    @push('scripts')
        <script>
            const form = document.querySelector('.students-filters');
            const moodleConnectionSelect = document.getElementById('moodle_connection_id');
            const periodSelect = document.getElementById('period_id');
            const courseSelect = document.getElementById('course_category_id');
            const subjectSelect = document.getElementById('subject_id');

            moodleConnectionSelect?.addEventListener('change', () => {
                periodSelect.value = '';
                courseSelect.value = '';
                subjectSelect.value = '';
                form.submit();
            });

            periodSelect?.addEventListener('change', () => {
                courseSelect.value = '';
                subjectSelect.value = '';
                form.submit();
            });

            courseSelect?.addEventListener('change', () => {
                subjectSelect.value = '';
                form.submit();
            });

            subjectSelect?.addEventListener('change', () => {
                form.submit();
            });
        </script>
    @endpush
@endsection