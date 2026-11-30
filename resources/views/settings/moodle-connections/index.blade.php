@extends('settings.layout')

@section('settings-title', 'Conexiones Moodle')

@section('settings-description')
    Administra las conexiones Moodle de la institución y sus tokens de integración.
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

<section class="settings-grid">
    <article class="settings-card">
        <div class="settings-card__header">
            <h2>Nueva conexión</h2>
            <p>Registra una plataforma Moodle asociada a una institución.</p>
        </div>

        <form method="POST" action="{{ route('settings.moodle-connections.store') }}" class="settings-form">
            @csrf

            <div class="institution-context">
                <span>Institución actual</span>
                <strong>{{ $institution->name }}</strong>
            </div>

            <div class="field">
                <label for="name">Nombre de la conexión</label>
                <input
                    id="name"
                    name="name"
                    type="text"
                    value="{{ old('name') }}"
                    placeholder="Moodle principal"
                    required>

                @error('name')
                <small>{{ $message }}</small>
                @enderror
            </div>

            <div class="field">
                <label for="host">Host de Moodle</label>
                <input
                    id="host"
                    name="host"
                    type="url"
                    value="{{ old('host') }}"
                    placeholder="https://moodle.institucion.edu.ec"
                    required>

                @error('host')
                <small>{{ $message }}</small>
                @enderror
            </div>

            <div class="field">
                <label for="token">Token</label>
                <input
                    id="token"
                    name="token"
                    type="password"
                    value="{{ old('token') }}"
                    placeholder="Token de servicio web de Moodle"
                    required>

                @error('token')
                <small>{{ $message }}</small>
                @enderror
            </div>

            <label class="check-field">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', true))>
                <span>Conexión activa</span>
            </label>

            <button class="primary-button" type="submit">
                Guardar conexión
            </button>
        </form>
    </article>

    <article class="settings-card settings-card--wide">
        <div class="settings-card__header">
            <h2>Conexiones registradas</h2>
            <p>Una institución puede tener varias plataformas Moodle conectadas.</p>
        </div>

        <div class="table-wrapper">
            <table class="settings-table">
                <thead>
                    <tr>
                        <th>Nombre</th>
                        <th>Host</th>
                        <th>Estado</th>
                        <th>Conexión API</th>
                        <th>Última prueba</th>
                        <th></th>
                    </tr>
                </thead>

                <tbody>
                    @forelse ($connections as $connection)
                    <tr>
                        <td>
                            <strong>{{ $connection->name }}</strong>
                        </td>

                        <td>
                            <span class="muted-text">{{ $connection->host }}</span>
                        </td>

                        <td>
                            @if ($connection->is_active)
                            <span class="status-badge status-badge--active">Activa</span>
                            @else
                            <span class="status-badge status-badge--inactive">Inactiva</span>
                            @endif
                        </td>

                        <td>
                            @if ($connection->last_status === 'connected')
                            <span class="status-badge status-badge--online">Conectada</span>
                            @elseif ($connection->last_status === 'failed')
                            <span
                                class="status-badge status-badge--failed"
                                title="{{ $connection->last_error }}">
                                Error
                            </span>
                            @else
                            <span class="status-badge status-badge--untested">Sin probar</span>
                            @endif
                        </td>

                        <td>
                            @if ($connection->last_checked_at)
                            {{ $connection->last_checked_at->format('d/m/Y H:i') }}
                            @else
                            <span class="muted-text">Sin probar</span>
                            @endif
                        </td>

                        <td>
                            <div class="table-actions">
                                <form
                                    method="POST"
                                    action="{{ route('settings.moodle-connections.test', $connection) }}">
                                    @csrf

                                    <button type="submit" class="table-link">
                                        Probar
                                    </button>
                                </form>

                                <a
                                    href="{{ route('settings.moodle-connections.edit', $connection) }}"
                                    class="table-link">
                                    Editar
                                </a>

                                <form
                                    method="POST"
                                    action="{{ route('settings.moodle-connections.destroy', $connection) }}"
                                    onsubmit="return confirm('¿Eliminar esta conexión Moodle?')">
                                    @csrf
                                    @method('DELETE')

                                    <button type="submit" class="table-link table-link--danger">
                                        Eliminar
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6">
                            <span class="muted-text">Todavía no hay conexiones Moodle registradas.</span>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        {{ $connections->links() }}
    </article>
</section>
@endsection