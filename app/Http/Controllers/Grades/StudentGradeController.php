<?php

namespace App\Http\Controllers\Grades;

use App\Http\Controllers\Controller;
use App\Models\MoodleStudent;
use App\Models\MoodleStudentEnrollment;
use App\Models\StudentEntryRoute;
use App\Models\User;
use App\Services\Moodle\MoodleRestClient;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Throwable;
use Illuminate\Support\Collection;

class StudentGradeController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->currentUser();

        abort_if(! $user->institution_id, 403, 'El usuario no tiene una institución asignada.');

        $entryRoutes = $this->entryRoutesForUser($user);

        $periodOptions = $entryRoutes
            ->unique(fn(StudentEntryRoute $route) => (int) $route->period_category_id)
            ->sortBy('period_name')
            ->mapWithKeys(fn(StudentEntryRoute $route) => [
                (int) $route->period_category_id => $route->period_name,
            ])
            ->all();

        $selectedPeriodId = (int) $request->query(
            'period_id',
            array_key_first($periodOptions) ?? 0
        );

        if ($selectedPeriodId <= 0 && ! empty($periodOptions)) {
            $selectedPeriodId = (int) array_key_first($periodOptions);
        }

        $courseRoutes = $entryRoutes
            ->filter(fn(StudentEntryRoute $route) => (
                (int) $route->period_category_id === $selectedPeriodId
            ));

        $courseOptions = $courseRoutes
            ->unique(fn(StudentEntryRoute $route) => (int) $route->course_category_id)
            ->sortBy('course_name')
            ->mapWithKeys(fn(StudentEntryRoute $route) => [
                (int) $route->course_category_id => $route->course_name,
            ])
            ->all();

        $selectedCourseCategoryId = (int) $request->query(
            'course_category_id',
            array_key_first($courseOptions) ?? 0
        );

        if (
            $selectedCourseCategoryId <= 0 ||
            ! array_key_exists($selectedCourseCategoryId, $courseOptions)
        ) {
            $selectedCourseCategoryId = (int) (array_key_first($courseOptions) ?? 0);
        }

        $referenceRoute = $entryRoutes->first(fn(StudentEntryRoute $route) => (
            (int) $route->period_category_id === $selectedPeriodId &&
            (int) $route->course_category_id === $selectedCourseCategoryId
        ));

        $subjects = collect();
        $students = collect();
        $gradeMatrix = [];
        $apiError = null;

        if ($referenceRoute && $referenceRoute->moodleConnection) {
            try {
                $client = new MoodleRestClient($referenceRoute->moodleConnection);

                $subjects = $client->coursesByCategory($selectedCourseCategoryId)
                    ->map(fn(array $subject) => [
                        'id' => (int) ($subject['id'] ?? 0),
                        'name' => $subject['fullname']
                            ?? $subject['shortname']
                            ?? 'Materia sin nombre',
                    ])
                    ->filter(fn(array $subject) => $subject['id'] > 0)
                    ->values();

                $studentIds = MoodleStudentEnrollment::query()
                    ->where('period_category_id', $selectedPeriodId)
                    ->where('course_category_id', $selectedCourseCategoryId)
                    ->pluck('moodle_student_id')
                    ->unique()
                    ->values();

                $students = MoodleStudent::query()
                    ->where('institution_id', $user->institution_id)
                    ->whereIn('id', $studentIds)
                    ->orderBy('lastname')
                    ->orderBy('firstname')
                    ->get();

                $moodleUserIds = $students
                    ->pluck('moodle_user_id')
                    ->map(fn($moodleUserId) => (int) $moodleUserId)
                    ->filter()
                    ->values()
                    ->all();

                foreach ($subjects as $subject) {
                    $gradesByUser = $client->courseFinalGradesByUsers(
                        (int) $subject['id'],
                        $moodleUserIds
                    );

                    foreach ($students as $student) {
                        $gradeMatrix[$student->id][$subject['id']] = $gradesByUser->get(
                            (int) $student->moodle_user_id
                        );
                    }
                }
            } catch (Throwable $exception) {
                $apiError = $exception->getMessage();
            }
        }

        $subjectStats = $this->buildSubjectStats(
            subjects: $subjects,
            students: $students,
            gradeMatrix: $gradeMatrix,
        );

        return view('grades.index', [
            'subjectStats' => $subjectStats,
            'periodOptions' => $periodOptions,
            'courseOptions' => $courseOptions,
            'selectedPeriodId' => $selectedPeriodId,
            'selectedCourseCategoryId' => $selectedCourseCategoryId,
            'subjects' => $subjects,
            'students' => $students,
            'gradeMatrix' => $gradeMatrix,
            'apiError' => $apiError,
        ]);
    }

    private function entryRoutesForUser(User $user)
    {
        return StudentEntryRoute::query()
            ->with('moodleConnection')
            ->where('institution_id', $user->institution_id)
            ->where('is_active', true)
            ->whereNotNull('period_category_id')
            ->whereNotNull('course_category_id')
            ->whereNotNull('subject_course_id')
            ->orderBy('period_name')
            ->orderBy('course_name')
            ->orderBy('subject_name')
            ->get();
    }

    private function buildSubjectStats(Collection $subjects, Collection $students, array $gradeMatrix): array
    {
        $stats = [];

        foreach ($subjects as $subject) {
            $subjectId = (int) $subject['id'];

            $numericGrades = [];
            $registeredCount = 0;
            $gradeMax = null;

            foreach ($students as $student) {
                $grade = $gradeMatrix[$student->id][$subjectId] ?? null;

                if (! is_array($grade)) {
                    continue;
                }

                $formatted = $grade['formatted'] ?? null;

                if ($formatted && $formatted !== '—') {
                    $registeredCount++;
                }

                if ($gradeMax === null && isset($grade['max'])) {
                    $gradeMax = $this->numericGradeValue($grade['max']);
                }

                $numericGrade = $this->numericGradeValue($grade['raw'] ?? $formatted);

                if ($numericGrade !== null) {
                    $numericGrades[] = $numericGrade;
                }
            }

            $average = count($numericGrades) > 0
                ? array_sum($numericGrades) / count($numericGrades)
                : null;

            $stats[$subjectId] = [
                'total' => $gradeMax !== null ? $this->formatGradeNumber($gradeMax) : '—',
                'average' => $average !== null ? $this->formatGradeNumber($average) : '—',
                'registered_count' => $registeredCount,
                'pending_count' => max(0, $students->count() - $registeredCount),
                'student_count' => $students->count(),
            ];
        }

        return $stats;
    }

    private function numericGradeValue(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (is_numeric($value)) {
            return (float) $value;
        }

        $cleanValue = trim(strip_tags((string) $value));
        $cleanValue = str_replace(',', '.', $cleanValue);

        preg_match('/\d+(\.\d+)?/', $cleanValue, $matches);

        return isset($matches[0])
            ? (float) $matches[0]
            : null;
    }

    private function formatGradeNumber(float $value): string
    {
        $formatted = number_format($value, 2, '.', '');

        return rtrim(rtrim($formatted, '0'), '.');
    }

    private function currentUser(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403, 'Usuario no autenticado.');

        return $user;
    }
}
