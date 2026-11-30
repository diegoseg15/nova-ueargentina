@extends('layouts.app')

@section('title', 'Dashboard | NOVA')

@section('page-title', 'Dashboard')

@section('page-description')
    Bienvenido, {{ auth()->user()->name }} · {{ auth()->user()->role }}
@endsection

@section('content')
    <section class="stats-grid">
        <article class="card stat-card">
            <span>Estudiantes</span>
            <strong>{{ $stats['students'] }}</strong>
        </article>

        <article class="card stat-card">
            <span>Docentes</span>
            <strong>{{ $stats['teachers'] }}</strong>
        </article>

        <article class="card stat-card">
            <span>Cursos</span>
            <strong>{{ $stats['courses'] }}</strong>
        </article>

        <article class="card stat-card">
            <span>Pagos</span>
            <strong>{{ $stats['payments'] }}</strong>
        </article>
    </section>

    <section class="panel">
        <h2>Arquitectura inicial del ERP</h2>

        <p>
            Este panel será el centro operativo de NOVA. Desde aquí se podrán gestionar estudiantes,
            docentes, matrículas, cursos, pagos, reportes académicos y configuración institucional.
        </p>
    </section>
@endsection