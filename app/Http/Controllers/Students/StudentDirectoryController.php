<?php

namespace App\Http\Controllers\Students;

use App\Http\Controllers\Controller;
use App\Models\MoodleConnection;
use App\Models\User;
use App\Services\Moodle\MoodleRestClient;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Pagination\LengthAwarePaginator as Paginator;
use Illuminate\View\View;
use Throwable;

class StudentDirectoryController extends Controller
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
        $students = collect();
        $apiError = null;

        $selectedPeriodId = $request->integer('period_id') ?: null;
        $selectedCourseCategoryId = $request->integer('course_category_id') ?: null;
        $selectedSubjectId = $request->input('subject_id');
        $search = trim((string) $request->input('search'));

        if ($selectedConnection) {
            try {
                $client = new MoodleRestClient($selectedConnection);

                $periods = $client->categoriesByParent(0);

                if ($selectedPeriodId) {
                    $courses = $client->categoriesByParent($selectedPeriodId);
                }

                // Debug temporal
                // dd([
                //     'selected_period_id' => $selectedPeriodId,
                //     'courses_found' => $courses->count(),
                //     'courses' => $courses->map(fn ($category) => [
                //         'id' => $category['id'] ?? null,
                //         'name' => $category['name'] ?? null,
                //         'parent' => $category['parent'] ?? null,
                //         'visible' => $category['visible'] ?? null,
                //     ])->values(),
                // ]);

                if ($selectedCourseCategoryId) {
                    $subjects = $client->coursesByCategory($selectedCourseCategoryId);
                }

                if ($selectedCourseCategoryId && $selectedSubjectId) {
                    $students = $this->loadStudents(
                        client: $client,
                        subjects: $subjects,
                        selectedSubjectId: $selectedSubjectId,
                        selectedPeriod: $periods->firstWhere('id', $selectedPeriodId),
                        selectedCourseCategory: $courses->firstWhere('id', $selectedCourseCategoryId)
                    );
                }

                if ($search !== '') {
                    $students = $this->filterStudents($students, $search);
                }
            } catch (Throwable $exception) {
                $apiError = $exception->getMessage();
            }
        }

        return view('students.index', [
            'institution' => $institution,
            'connections' => $connections,
            'selectedConnection' => $selectedConnection,
            'periods' => $periods,
            'courses' => $courses,
            'subjects' => $subjects,
            'students' => $this->paginateCollection($students, $request),
            'apiError' => $apiError,
            'filters' => [
                'moodle_connection_id' => $selectedConnection?->id,
                'period_id' => $selectedPeriodId,
                'course_category_id' => $selectedCourseCategoryId,
                'subject_id' => $selectedSubjectId,
                'search' => $search,
            ],
        ]);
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

    private function loadStudents(
        MoodleRestClient $client,
        Collection $subjects,
        string|int $selectedSubjectId,
        ?array $selectedPeriod,
        ?array $selectedCourseCategory
    ): Collection {
        $subjectsToLoad = $selectedSubjectId === 'all'
            ? $subjects
            : $subjects->where('id', (int) $selectedSubjectId)->values();

        return $subjectsToLoad
            ->flatMap(function (array $subject) use ($client, $selectedPeriod, $selectedCourseCategory) {
                return $client->enrolledStudents((int) $subject['id'])
                    ->map(fn (array $student) => $this->normalizeStudent(
                        student: $student,
                        period: $selectedPeriod,
                        courseCategory: $selectedCourseCategory,
                        subject: $subject
                    ));
            })
            ->groupBy('moodle_id')
            ->map(function (Collection $rows) {
                $first = $rows->first();

                $first['subjects'] = $rows
                    ->pluck('subject_name')
                    ->filter()
                    ->unique()
                    ->values()
                    ->all();

                return $first;
            })
            ->sortBy('fullname')
            ->values();
    }

    private function normalizeStudent(
        array $student,
        ?array $period,
        ?array $courseCategory,
        array $subject
    ): array {
        $lastAccess = (int) ($student['lastaccess'] ?? 0);

        return [
            'moodle_id' => $student['id'] ?? null,
            'fullname' => $student['fullname'] ?? trim(($student['firstname'] ?? '') . ' ' . ($student['lastname'] ?? '')),
            'email' => $student['email'] ?? 'Sin correo',
            'idnumber' => $student['idnumber'] ?? null,
            'username' => $student['username'] ?? null,
            'profile_image' => $student['profileimageurlsmall'] ?? $student['profileimageurl'] ?? null,
            'period_name' => $period['name'] ?? 'Sin periodo',
            'course_name' => $courseCategory['name'] ?? 'Sin curso',
            'subject_name' => $subject['fullname'] ?? $subject['shortname'] ?? 'Sin materia',
            'last_access' => $lastAccess > 0
                ? Carbon::createFromTimestamp($lastAccess)->format('d/m/Y H:i')
                : 'Sin acceso',
        ];
    }

    private function filterStudents(Collection $students, string $search): Collection
    {
        $search = mb_strtolower($search);

        return $students
            ->filter(function (array $student) use ($search) {
                return str_contains(mb_strtolower($student['fullname']), $search)
                    || str_contains(mb_strtolower($student['email']), $search)
                    || str_contains(mb_strtolower((string) $student['idnumber']), $search)
                    || str_contains(mb_strtolower((string) $student['username']), $search);
            })
            ->values();
    }

    private function paginateCollection(Collection $items, Request $request): LengthAwarePaginator
    {
        $perPage = 10;
        $page = max((int) $request->input('page', 1), 1);

        return new Paginator(
            $items->forPage($page, $perPage)->values(),
            $items->count(),
            $perPage,
            $page,
            [
                'path' => $request->url(),
                'query' => $request->query(),
            ]
        );
    }

    private function currentUser(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403, 'Usuario no autenticado.');

        return $user;
    }
}