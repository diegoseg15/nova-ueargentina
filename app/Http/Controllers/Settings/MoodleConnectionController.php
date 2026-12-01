<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\StoreMoodleConnectionRequest;
use App\Http\Requests\Settings\UpdateMoodleConnectionRequest;
use App\Models\MoodleConnection;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use App\Services\Moodle\MoodleConnectionTester;
use Illuminate\Support\Str;

class MoodleConnectionController extends Controller
{
    public function index(): View
    {
        $user = $this->currentUser();
        $institution = $user->institution;

        abort_if(! $institution, 403, 'El usuario no tiene una institución asignada.');

        $connections = MoodleConnection::query()
            ->where('institution_id', $institution->id)
            ->latest()
            ->paginate(10);

        return view('settings.moodle-connections.index', [
            'institution' => $institution,
            'connections' => $connections,
            'canManageMoodleTokens' => $user->hasPermission('moodle_connections.tokens.manage'),
        ]);
    }

    public function store(StoreMoodleConnectionRequest $request): RedirectResponse
    {
        $user = $this->currentUser();

        abort_if(! $user->institution_id, 403, 'El usuario no tiene una institución asignada.');

        $this->authorizeMoodleTokenManagement($user);

        $validated = $request->validated();

        MoodleConnection::create([
            'institution_id' => $user->institution_id,
            'name' => $validated['name'],
            'host' => $validated['host'],
            'token' => $validated['token'],
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()
            ->route('settings.moodle-connections.index')
            ->with('status', 'Conexión con Moodle registrada correctamente.');
    }

    public function edit(MoodleConnection $moodleConnection): View
    {
        $user = $this->currentUser();

        $this->authorizeInstitutionAccess($moodleConnection, $user);

        $moodleConnection->loadMissing('institution');

        $institutions = $moodleConnection->institution
            ? collect([$moodleConnection->institution])
            : collect();

        return view('settings.moodle-connections.edit', [
            'connection' => $moodleConnection,
            'institutions' => $institutions,
            'canManageMoodleTokens' => $user->hasPermission('moodle_connections.tokens.manage'),
        ]);
    }

    public function update(
        UpdateMoodleConnectionRequest $request,
        MoodleConnection $moodleConnection
    ): RedirectResponse {
        $user = $this->currentUser();

        $this->authorizeInstitutionAccess($moodleConnection, $user);

        $validated = $request->validated();

        $data = [
            'name' => $validated['name'],
            'host' => $validated['host'],
            'is_active' => $request->boolean('is_active'),
        ];

        if (! empty($validated['token'])) {
            $this->authorizeMoodleTokenManagement($user);

            $data['token'] = $validated['token'];
        }

        $moodleConnection->update($data);

        return redirect()
            ->route('settings.moodle-connections.index')
            ->with('status', 'Conexión con Moodle actualizada correctamente.');
    }

    public function destroy(MoodleConnection $moodleConnection): RedirectResponse
    {
        $user = $this->currentUser();

        $this->authorizeInstitutionAccess($moodleConnection, $user);

        if ($moodleConnection->hasAssociatedPayments()) {
            return redirect()
                ->back()
                ->with('error', 'No se puede eliminar la conexión porque tiene pagos registrados asociados.');
        }

        $moodleConnection->delete();

        return redirect()
            ->route('settings.moodle-connections.index')
            ->with('status', 'Conexión con Moodle eliminada correctamente.');
    }

    private function currentUser(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403, 'Usuario no autenticado.');

        return $user;
    }

    private function authorizeInstitutionAccess(MoodleConnection $moodleConnection, User $user): void
    {
        abort_unless(
            $moodleConnection->institution_id === $user->institution_id,
            404
        );
    }
    public function test(
        MoodleConnection $moodleConnection,
        MoodleConnectionTester $tester
    ): RedirectResponse {
        $user = $this->currentUser();

        $this->authorizeInstitutionAccess($moodleConnection, $user);

        $result = $tester->test($moodleConnection);

        $moodleConnection->update([
            'last_checked_at' => now(),
            'last_status' => $result['ok'] ? 'connected' : 'failed',
            'last_error' => $result['ok'] ? null : Str::limit($result['message'], 1000),
        ]);

        return redirect()
            ->route('settings.moodle-connections.index')
            ->with(
                $result['ok'] ? 'status' : 'error',
                $result['message']
            );
    }

    private function authorizeMoodleTokenManagement(User $user): void
    {
        abort_unless(
            $user->hasPermission('moodle_connections.tokens.manage'),
            403,
            'No tienes permisos para guardar tokens de Moodle.'
        );
    }
}
