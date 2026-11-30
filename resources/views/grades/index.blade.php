@extends('layouts.app')

@section('content')
<section class="page-shell grades-page">
    @php
    $selectedPeriodName = $periodOptions[$selectedPeriodId] ?? 'Sin período seleccionado';
    $selectedCourseName = $courseOptions[$selectedCourseCategoryId] ?? 'Sin curso seleccionado';
    @endphp

    <section class="grades-top-card">
        <header class="grades-hero">
            <div class="grades-hero__content">
                <span>Seguimiento académico</span>

                <h1>Calificaciones por materia</h1>

                <p>
                    Consulta el rendimiento de los estudiantes por período, curso y materia.
                </p>
            </div>
        </header>

        <form method="GET" action="{{ route('grades.index') }}" class="grades-filter-card">
            <x-form.select
                name="period_id"
                label="Período"
                :options="$periodOptions"
                :selected="$selectedPeriodId"
                placeholder="Selecciona un período"
                required />

            <x-form.select
                name="course_category_id"
                label="Curso"
                :options="$courseOptions"
                :selected="$selectedCourseCategoryId"
                placeholder="Selecciona un curso"
                required />

            <div class="student-entry-field grades-filter-card__action">
                <label>&nbsp;</label>

                <button type="submit" class="grades-filter-button">
                    Consultar reporte
                </button>
            </div>
        </form>
    </section>

    @if ($apiError)
    <div class="alert alert-error">
        {{ $apiError }}
    </div>
    @endif

    @if (empty($periodOptions))
    <div class="empty-state">
        <strong>No hay rutas académicas activas.</strong>

        <p>
            Primero configura rutas de ingreso activas para detectar períodos, cursos y materias.
        </p>
    </div>
    @elseif ($subjects->isEmpty())
    <div class="empty-state">
        <strong>No hay materias para este curso.</strong>

        <p>
            Revisa en Moodle que el curso seleccionado tenga materias visibles dentro de la categoría.
        </p>
    </div>
    @elseif ($students->isEmpty())
    <div class="empty-state">
        <strong>No hay estudiantes matriculados en este período y curso.</strong>

        <p>
            Cuando registres estudiantes en esta ruta académica aparecerán en este reporte.
        </p>
    </div>
    @else
    @php
    $activeSubject = $subjects->first();
    $activeSubjectId = (int) ($activeSubject['id'] ?? 0);

    $activeStats = $subjectStats[$activeSubjectId] ?? [
    'total' => '—',
    'average' => '—',
    'registered_count' => 0,
    'pending_count' => 0,
    'student_count' => $students->count(),
    ];
    @endphp

    <div class="grades-dashboard">
        <section class="grades-summary-grid">
            <article class="grades-summary-card">
                <span>Calificación total</span>
                <strong data-grade-metric="total">{{ $activeStats['total'] }}</strong>
                <small>Valor máximo configurado en Moodle</small>
            </article>

            <article class="grades-summary-card">
                <span>Promedio del curso</span>
                <strong data-grade-metric="average">{{ $activeStats['average'] }}</strong>
                <small>Promedio de estudiantes con nota</small>
            </article>

            <article class="grades-summary-card">
                <span>Notas registradas</span>
                <strong data-grade-metric="registered">{{ $activeStats['registered_count'] }}</strong>
                <small>
                    De <span data-grade-metric="students">{{ $activeStats['student_count'] }}</span> estudiante(s)
                </small>
            </article>

            <article class="grades-summary-card">
                <span>Pendientes</span>
                <strong data-grade-metric="pending">{{ $activeStats['pending_count'] }}</strong>
                <small>Estudiantes sin calificación final</small>
            </article>
        </section>

        <section class="grades-table-card">
            <div class="grades-table-card__top">
                <div>
                    <strong>Calificaciones</strong>
                    <span>{{ $students->count() }} estudiante(s) · {{ $subjects->count() }} materia(s)</span>
                </div>
            </div>

            <div class="grades-subject-list" aria-label="Materias del curso">
                @foreach ($subjects as $subject)
                @php
                $subjectId = (int) $subject['id'];

                $stats = $subjectStats[$subjectId] ?? [
                'total' => '—',
                'average' => '—',
                'registered_count' => 0,
                'pending_count' => 0,
                'student_count' => $students->count(),
                ];
                @endphp

                <button
                    type="button"
                    class="grades-subject-chip {{ $subjectId === $activeSubjectId ? 'is-active' : '' }}"
                    data-subject-tab="{{ $subjectId }}"
                    data-subject-name="{{ $subject['name'] }}"
                    data-total="{{ $stats['total'] }}"
                    data-average="{{ $stats['average'] }}"
                    data-registered="{{ $stats['registered_count'] }}"
                    data-pending="{{ $stats['pending_count'] }}"
                    data-students="{{ $stats['student_count'] }}">
                    {{ $subject['name'] }}
                </button>
                @endforeach
            </div>

            @foreach ($subjects as $subject)
            @php
            $subjectId = (int) $subject['id'];
            @endphp

            <div
                class="grades-subject-panel {{ $subjectId === $activeSubjectId ? '' : 'is-hidden' }}"
                data-subject-panel="{{ $subjectId }}">
                <div class="grades-table-wrap">
                    <table class="grades-table">
                        <thead>
                            <tr>
                                <th>Estudiante</th>
                                <th>Usuario</th>
                                <th>Nota final</th>
                                <th>Porcentaje</th>
                                <th>Estado</th>
                            </tr>
                        </thead>

                        <tbody>
                            @foreach ($students as $student)
                            @php
                            $grade = $gradeMatrix[$student->id][$subjectId] ?? null;
                            $formattedGrade = $grade['formatted'] ?? '—';
                            $percentage = $grade['percentage'] ?? null;
                            $hasGrade = $formattedGrade !== '—';

                            $nameParts = collect(explode(' ', $student->fullname))
                            ->filter()
                            ->take(2)
                            ->map(fn ($part) => mb_substr($part, 0, 1))
                            ->implode('');
                            @endphp

                            <tr>
                                <td>
                                    <div class="grades-student">
                                        <span class="grades-student__avatar">
                                            {{ $nameParts ?: 'E' }}
                                        </span>

                                        <div>
                                            <strong>{{ $student->fullname }}</strong>
                                            <small>{{ $student->idnumber }}</small>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="grades-muted">{{ $student->username }}</span>
                                </td>

                                <td>
                                    <strong class="grades-final-grade">{{ $formattedGrade }}</strong>
                                </td>

                                <td>
                                    <span class="grades-muted">{{ $percentage ?: '—' }}</span>
                                </td>

                                <td>
                                    <span class="grades-status {{ $hasGrade ? 'is-registered' : 'is-pending' }}">
                                        {{ $hasGrade ? 'Registrada' : 'Pendiente' }}
                                    </span>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endforeach
        </section>
    </div>
    @endif
</section>
@endsection

@push('scripts')
<script>
    (() => {
        const tabs = Array.from(document.querySelectorAll('[data-subject-tab]'));
        const panels = Array.from(document.querySelectorAll('[data-subject-panel]'));

        const metrics = {
            total: document.querySelector('[data-grade-metric="total"]'),
            average: document.querySelector('[data-grade-metric="average"]'),
            registered: document.querySelector('[data-grade-metric="registered"]'),
            pending: document.querySelector('[data-grade-metric="pending"]'),
            students: document.querySelector('[data-grade-metric="students"]'),
        };

        if (tabs.length === 0) {
            return;
        }

        function activateSubject(tab) {
            const subjectId = tab.dataset.subjectTab;

            tabs.forEach((item) => {
                item.classList.toggle('is-active', item.dataset.subjectTab === subjectId);
            });

            panels.forEach((panel) => {
                panel.classList.toggle('is-hidden', panel.dataset.subjectPanel !== subjectId);
            });

            if (metrics.total) metrics.total.textContent = tab.dataset.total || '—';
            if (metrics.average) metrics.average.textContent = tab.dataset.average || '—';
            if (metrics.registered) metrics.registered.textContent = tab.dataset.registered || '0';
            if (metrics.pending) metrics.pending.textContent = tab.dataset.pending || '0';
            if (metrics.students) metrics.students.textContent = tab.dataset.students || '0';
        }

        tabs.forEach((tab) => {
            tab.addEventListener('click', () => activateSubject(tab));
        });
    })();
</script>
@endpush