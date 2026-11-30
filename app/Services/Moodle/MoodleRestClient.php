<?php

namespace App\Services\Moodle;

use App\Models\MoodleConnection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class MoodleRestClient
{
    public function __construct(
        private readonly MoodleConnection $connection
    ) {}

    public function allCategories(): Collection
    {
        return collect($this->call('core_course_get_categories'))
            ->filter(fn(array $category) => (bool) ($category['visible'] ?? true))
            ->sortBy('name')
            ->values();
    }

    public function categoriesByParent(int $parentId): Collection
    {
        return $this->allCategories()
            ->filter(fn(array $category) => (int) ($category['parent'] ?? -1) === $parentId)
            ->sortBy('name')
            ->values();
    }

    public function coursesByCategory(int $categoryId): Collection
    {
        $response = $this->call('core_course_get_courses_by_field', [
            'field' => 'category',
            'value' => $categoryId,
        ]);

        return collect($response['courses'] ?? [])
            ->filter(fn(array $course) => (bool) ($course['visible'] ?? true))
            ->sortBy('fullname')
            ->values();
    }

    public function enrolledStudents(int $courseId): Collection
    {
        return collect($this->call('core_enrol_get_enrolled_users', [
            'courseid' => $courseId,
        ]))
            ->filter(function (array $user) {
                $roles = collect($user['roles'] ?? [])
                    ->pluck('shortname')
                    ->map(fn($role) => strtolower((string) $role));

                return $roles->isEmpty() || $roles->contains('student');
            })
            ->values();
    }

    private function call(string $function, array $params = []): array
    {
        $endpoint = rtrim($this->connection->host, '/') . '/webservice/rest/server.php';

        $response = Http::timeout(15)
            ->asForm()
            ->acceptJson()
            ->post($endpoint, array_merge($params, [
                'wstoken' => $this->connection->token,
                'wsfunction' => $function,
                'moodlewsrestformat' => 'json',
            ]));

        if (! $response->ok()) {
            throw new RuntimeException('Moodle respondió con HTTP ' . $response->status());
        }

        $data = $response->json();

        if ($data === null) {
            return [];
        }

        if (! is_array($data)) {
            throw new RuntimeException('Moodle devolvió una respuesta inválida.');
        }

        if (isset($data['exception'])) {
            throw new RuntimeException($data['message'] ?? $data['errorcode'] ?? 'Error desconocido de Moodle.');
        }

        return $data;
    }

    public function courseFinalGradesByUsers(int $courseId, array $userIds): Collection
    {
        $userIds = collect($userIds)
            ->filter()
            ->map(fn($userId) => (int) $userId)
            ->unique()
            ->values();

        $grades = collect();

        try {
            $response = $this->call('gradereport_user_get_grade_items', [
                'courseid' => $courseId,
                'userid' => 0,
            ]);

            $grades = $this->extractCourseFinalGrades($response, $userIds->all());
        } catch (RuntimeException $exception) {
            if ($userIds->isEmpty()) {
                throw $exception;
            }
        }

        $missingUserIds = $userIds
            ->reject(fn(int $userId) => $grades->has($userId))
            ->values();

        foreach ($missingUserIds as $userId) {
            try {
                $response = $this->call('gradereport_user_get_grade_items', [
                    'courseid' => $courseId,
                    'userid' => $userId,
                ]);

                $grades = $grades->merge(
                    $this->extractCourseFinalGrades($response, [$userId])
                );
            } catch (RuntimeException) {
                continue;
            }
        }

        return $grades;
    }

    private function extractCourseFinalGrades(array $response, array $allowedUserIds = []): Collection
    {
        $allowedUserIds = collect($allowedUserIds)
            ->map(fn($userId) => (int) $userId)
            ->filter()
            ->values()
            ->all();

        return collect($response['usergrades'] ?? [])
            ->filter(function (array $userGrade) use ($allowedUserIds) {
                $userId = (int) ($userGrade['userid'] ?? 0);

                return empty($allowedUserIds) || in_array($userId, $allowedUserIds, true);
            })
            ->mapWithKeys(function (array $userGrade) {
                $userId = (int) ($userGrade['userid'] ?? 0);
                $grade = $this->extractCourseFinalGrade($userGrade);

                return $userId > 0 && $grade
                    ? [$userId => $grade]
                    : [];
            });
    }

    private function extractCourseFinalGrade(array $userGrade): ?array
    {
        $gradeItems = collect($userGrade['gradeitems'] ?? []);

        $courseGradeItem = $gradeItems->first(
            fn(array $item) => ($item['itemtype'] ?? null) === 'course'
        );

        if (! $courseGradeItem) {
            $courseGradeItem = $gradeItems->last();
        }

        if (! is_array($courseGradeItem)) {
            return null;
        }

        $formatted = $this->cleanMoodleGradeValue($courseGradeItem['gradeformatted'] ?? null);

        if (! $formatted && isset($courseGradeItem['graderaw'])) {
            $formatted = $this->cleanMoodleGradeValue($courseGradeItem['graderaw']);
        }

        return [
            'formatted' => $formatted ?: '—',
            'percentage' => $this->cleanMoodleGradeValue($courseGradeItem['percentageformatted'] ?? null),
            'raw' => $courseGradeItem['graderaw'] ?? null,
            'max' => $courseGradeItem['grademax'] ?? null,
            'item_name' => $this->cleanMoodleGradeValue($courseGradeItem['itemname'] ?? null),
        ];
    }

    private function cleanMoodleGradeValue(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        $text = trim(
            html_entity_decode(
                strip_tags((string) $value),
                ENT_QUOTES | ENT_HTML5,
                'UTF-8'
            )
        );

        return $text !== '' && $text !== '-'
            ? $text
            : null;
    }

    public function findUserByEmail(string $email): ?array
    {
        $users = $this->call('core_user_get_users_by_field', [
            'field' => 'email',
            'values' => [$email],
        ]);

        return collect($users)->first();
    }

    public function createUser(array $student): array
    {
        $response = $this->call('core_user_create_users', [
            'users' => [
                [
                    'username' => $student['username'],
                    'password' => $student['password'],
                    'firstname' => $student['firstname'],
                    'lastname' => $student['lastname'],
                    'email' => $student['email'],
                    'idnumber' => $student['idnumber'] ?? '',
                    'auth' => 'manual',
                ],
            ],
        ]);

        $createdUser = collect($response)->first();

        if (! $createdUser || ! isset($createdUser['id'])) {
            throw new RuntimeException('Moodle no devolvió el ID del estudiante creado.');
        }

        return $createdUser;
    }

    public function enrollStudent(int $roleId, int $userId, int $courseId): void
    {
        $this->call('enrol_manual_enrol_users', [
            'enrolments' => [
                [
                    'roleid' => $roleId,
                    'userid' => $userId,
                    'courseid' => $courseId,
                ],
            ],
        ]);
    }
}
