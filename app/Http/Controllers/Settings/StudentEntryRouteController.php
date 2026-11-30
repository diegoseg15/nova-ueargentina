<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\MoodleConnection;
use App\Models\StudentEntryRoute;
use App\Models\User;
use App\Services\Moodle\MoodleRestClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class StudentEntryRouteController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->currentUser();
        $institution = $user->institution;

        abort_if(! $institution, 403, 'El usuario no tiene una institución asignada.');

        $connections = MoodleConnection::query()
            ->where('institution_id', $institution->id)
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        $selectedConnection = $this->resolveConnection($request, $connections);

        $periods = collect();
        $courses = collect();
        $subjects = collect();
        $apiError = null;

        $selectedPeriodId = $request->integer('period_id') ?: null;
        $selectedCourseCategoryId = $request->integer('course_category_id') ?: null;
        $selectedSubjectId = $request->integer('subject_id') ?: null;

        if ($selectedConnection) {
            try {
                $client = new MoodleRestClient($selectedConnection);

                $periods = $client->categoriesByParent(0);

                if ($selectedPeriodId) {
                    $courses = $client->categoriesByParent($selectedPeriodId);
                }

                if ($selectedCourseCategoryId) {
                    $subjects = $client->coursesByCategory($selectedCourseCategoryId);
                }
            } catch (Throwable $exception) {
                $apiError = $exception->getMessage();
            }
        }

        $entryRoutes = StudentEntryRoute::query()
            ->with('moodleConnection')
            ->where('institution_id', $institution->id)
            ->whereNotNull('subject_course_id')
            ->latest()
            ->get();

        return view('settings.student-entry-routes.index', [
            'institution' => $institution,
            'connections' => $connections,
            'selectedConnection' => $selectedConnection,
            'periods' => $periods,
            'courses' => $courses,
            'subjects' => $subjects,
            'entryRoutes' => $entryRoutes,
            'apiError' => $apiError,
            'filters' => [
                'moodle_connection_id' => $selectedConnection?->id,
                'period_id' => $selectedPeriodId,
                'course_category_id' => $selectedCourseCategoryId,
                'subject_id' => $selectedSubjectId,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->currentUser();

        abort_if(! $user->institution_id, 403, 'El usuario no tiene una institución asignada.');

        $validated = $request->validate([
            'moodle_connection_id' => ['required', 'integer'],
            'period_id' => ['required', 'integer'],
            'course_category_id' => ['required', 'integer'],
            'subject_id' => ['required', 'integer'],
        ]);

        $connection = MoodleConnection::query()
            ->where('institution_id', $user->institution_id)
            ->where('is_active', true)
            ->findOrFail($validated['moodle_connection_id']);

        try {
            $client = new MoodleRestClient($connection);

            $period = $client->categoriesByParent(0)
                ->firstWhere('id', (int) $validated['period_id']);

            $course = $client->categoriesByParent((int) $validated['period_id'])
                ->firstWhere('id', (int) $validated['course_category_id']);

            $subject = $client->coursesByCategory((int) $validated['course_category_id'])
                ->firstWhere('id', (int) $validated['subject_id']);

            if (! $period || ! $course || ! $subject) {
                throw ValidationException::withMessages([
                    'subject_id' => 'La plataforma, periodo, curso o materia seleccionada no es válida en Moodle.',
                ]);
            }

            StudentEntryRoute::query()->updateOrCreate(
                [
                    'institution_id' => $user->institution_id,
                    'moodle_connection_id' => $connection->id,
                    'period_category_id' => (int) $period['id'],
                    'course_category_id' => (int) $course['id'],
                    'subject_course_id' => (int) $subject['id'],
                ],
                [
                    'period_name' => $period['name'],
                    'course_name' => $course['name'],
                    'subject_name' => $subject['fullname'] ?? $subject['shortname'],
                    'is_active' => true,
                ]
            );

            return redirect()
                ->route('settings.student-entry-routes.index')
                ->with('status', 'Ruta de ingreso habilitada correctamente.');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }
    }

    public function destroy(StudentEntryRoute $studentEntryRoute): RedirectResponse
    {
        $user = $this->currentUser();

        abort_unless(
            $studentEntryRoute->institution_id === $user->institution_id,
            404
        );

        $studentEntryRoute->delete();

        return redirect()
            ->route('settings.student-entry-routes.index')
            ->with('status', 'Ruta de ingreso eliminada correctamente.');
    }

    private function resolveConnection(Request $request, Collection $connections): ?MoodleConnection
    {
        if ($connections->isEmpty()) {
            return null;
        }

        $requestedId = $request->integer('moodle_connection_id');

        if (! $requestedId) {
            return $connections->first();
        }

        return $connections->firstWhere('id', $requestedId);
    }

    private function currentUser(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403, 'Usuario no autenticado.');

        return $user;
    }
}