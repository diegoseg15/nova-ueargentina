@extends('settings.layout')

@section('settings-title', 'Editar conexión Moodle')

@section('settings-description')
    Actualiza los datos de conexión con Moodle.
@endsection

@section('settings-panel')
    <section class="settings-grid settings-grid--single">
        <article class="settings-card">
            <div class="settings-card__header">
                <h2>{{ $connection->name }}</h2>
                <p>Edita la conexión Moodle asociada a {{ $connection->institution->name }}.</p>
            </div>

            <form
                method="POST"
                action="{{ route('settings.moodle-connections.update', $connection) }}"
                class="settings-form"
            >
                @csrf
                @method('PUT')

                <div class="field">
                    <label for="institution_id">Institución</label>
                    <select id="institution_id" name="institution_id" required>
                        @foreach ($institutions as $institution)
                            <option
                                value="{{ $institution->id }}"
                                @selected(old('institution_id', $connection->institution_id) == $institution->id)
                            >
                                {{ $institution->name }}
                            </option>
                        @endforeach
                    </select>

                    @error('institution_id')
                        <small>{{ $message }}</small>
                    @enderror
                </div>

                <div class="field">
                    <label for="name">Nombre de la conexión</label>
                    <input
                        id="name"
                        name="name"
                        type="text"
                        value="{{ old('name', $connection->name) }}"
                        required
                    >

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
                        value="{{ old('host', $connection->host) }}"
                        required
                    >

                    @error('host')
                        <small>{{ $message }}</small>
                    @enderror
                </div>

                <div class="field">
                    <label for="token">Nuevo token</label>
                    <input
                        id="token"
                        name="token"
                        type="password"
                        placeholder="Dejar vacío para conservar el token actual"
                    >

                    @error('token')
                        <small>{{ $message }}</small>
                    @enderror
                </div>

                <label class="check-field">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        @checked(old('is_active', $connection->is_active))
                    >
                    <span>Conexión activa</span>
                </label>

                <div class="form-actions">
                    <a href="{{ route('settings.moodle-connections.index') }}" class="secondary-button">
                        Cancelar
                    </a>

                    <button class="primary-button" type="submit">
                        Guardar cambios
                    </button>
                </div>
            </form>
        </article>
    </section>
@endsection