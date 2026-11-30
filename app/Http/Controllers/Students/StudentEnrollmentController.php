<?php

namespace App\Http\Controllers\Students;

use App\Constants\StudentEntryForm;
use App\Http\Controllers\Controller;
use App\Models\EcuadorCanton;
use App\Models\EcuadorProvince;
use App\Models\MoodleStudent;
use App\Models\MoodleStudentEnrollment;
use App\Models\StudentEntryRoute;
use App\Models\User;
use App\Services\Catalogs\CountryCatalog;
use App\Services\Moodle\MoodleRestClient;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class StudentEnrollmentController extends Controller
{
    public function create(CountryCatalog $countryCatalog): View
    {
        $user = $this->currentUser();
        $institution = $user->institution;

        abort_if(! $institution, 403, 'El usuario no tiene una institución asignada.');

        $entryRoutes = $this->activeEntryRoutes($user);
        $entryRoute = $entryRoutes->first();
        $apiError = null;

        $entryRouteOptions = $entryRoutes
            ->mapWithKeys(fn(StudentEntryRoute $route) => [
                $route->id => trim(
                    // 'Periodo: ' . $route->period_name .
                        'Curso: ' . $route->course_name .
                        ' · Materia: ' . $route->subject_name
                ),
            ])
            ->all();

        return view('students.create', [
            'institution' => $institution,
            'entryRoute' => $entryRoute,
            'entryRoutes' => $entryRoutes,
            'entryRouteOptions' => $entryRouteOptions,
            'apiError' => $apiError,

            'countryOptions' => $countryCatalog->options(),
            'countryPrefixes' => $countryCatalog->prefixes(),
            'defaultCountry' => StudentEntryForm::DEFAULT_COUNTRY,
            'ecuadorCountryCode' => StudentEntryForm::DEFAULT_COUNTRY,
            'ecuadorProvincesUrl' => route('catalogs.ecuador.provinces'),
            'ecuadorCantonsUrl' => route('catalogs.ecuador.cantons'),

            'occupationOptions' => StudentEntryForm::OCCUPATION_OPTIONS,
            'occupationOtherValue' => StudentEntryForm::OCCUPATION_OTHER,

            'studentEntrySteps' => StudentEntryForm::STEPS,

            'photoAccept' => StudentEntryForm::PHOTO_ACCEPT,
            'photoDescription' => StudentEntryForm::PHOTO_DESCRIPTION,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $this->currentUser();

        abort_if(! $user->institution_id, 403, 'El usuario no tiene una institución asignada.');

        $countryCatalog = app(CountryCatalog::class);

        $validated = $request->validate([
            'student_entry_route_id' => [
                'required',
                'integer',
                Rule::exists('student_entry_routes', 'id')
                    ->where(
                        fn($query) => $query
                            ->where('institution_id', $user->institution_id)
                            ->where('is_active', true)
                            ->whereNotNull('subject_course_id')
                    ),
            ],

            'firstname' => ['required', 'string', 'max:100'],
            'lastname' => ['required', 'string', 'max:100'],

            'country_code' => [
                'required',
                'string',
                Rule::in($countryCatalog->allowedCodes()),
            ],

            'idnumber' => ['required', 'string', 'max:100'],

            'personal_phone' => ['required', 'string', 'max:40'],
            'family_phone' => ['required', 'string', 'max:40'],

            'birth_country_code' => [
                'required',
                'string',
                Rule::in($countryCatalog->allowedCodes()),
            ],

            'birth_province_code' => [
                'nullable',
                'string',
                'max:5',
                Rule::requiredIf(
                    fn() => $request->input('birth_country_code') === StudentEntryForm::DEFAULT_COUNTRY
                ),
            ],

            'birth_canton_code' => [
                'nullable',
                'string',
                'max:5',
                Rule::requiredIf(
                    fn() => $request->input('birth_country_code') === StudentEntryForm::DEFAULT_COUNTRY
                ),
            ],

            'birth_city_code' => [
                'nullable',
                'string',
                'max:5',
                Rule::requiredIf(
                    fn() => $request->input('birth_country_code') === StudentEntryForm::DEFAULT_COUNTRY
                ),
            ],

            'birth_province' => [
                'nullable',
                'string',
                'max:100',
                Rule::requiredIf(
                    fn() => $request->input('birth_country_code') !== StudentEntryForm::DEFAULT_COUNTRY
                ),
            ],

            'birth_city' => [
                'nullable',
                'string',
                'max:100',
                Rule::requiredIf(
                    fn() => $request->input('birth_country_code') !== StudentEntryForm::DEFAULT_COUNTRY
                ),
            ],

            'birth_date' => ['required', 'date', 'before:today'],

            'residence_country_code' => [
                'required',
                'string',
                Rule::in($countryCatalog->allowedCodes()),
            ],

            'residence_province_code' => [
                'nullable',
                'string',
                'max:5',
                Rule::requiredIf(
                    fn() => $request->input('residence_country_code') === StudentEntryForm::DEFAULT_COUNTRY
                ),
            ],

            'residence_canton_code' => [
                'nullable',
                'string',
                'max:5',
                Rule::requiredIf(
                    fn() => $request->input('residence_country_code') === StudentEntryForm::DEFAULT_COUNTRY
                ),
            ],

            'residence_city_code' => [
                'nullable',
                'string',
                'max:5',
                Rule::requiredIf(
                    fn() => $request->input('residence_country_code') === StudentEntryForm::DEFAULT_COUNTRY
                ),
            ],

            'residence_province' => [
                'nullable',
                'string',
                'max:100',
                Rule::requiredIf(
                    fn() => $request->input('residence_country_code') !== StudentEntryForm::DEFAULT_COUNTRY
                ),
            ],

            'residence_city' => [
                'nullable',
                'string',
                'max:100',
                Rule::requiredIf(
                    fn() => $request->input('residence_country_code') !== StudentEntryForm::DEFAULT_COUNTRY
                ),
            ],

            'occupation' => [
                'required',
                'string',
                Rule::in(array_keys(StudentEntryForm::OCCUPATION_OPTIONS)),
            ],

            'occupation_other' => [
                'nullable',
                'string',
                'max:120',
                'required_if:occupation,' . StudentEntryForm::OCCUPATION_OTHER,
            ],

            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ]);

        $entryRoute = $this->entryRouteForUser(
            $user,
            (int) $validated['student_entry_route_id']
        );

        if (! $entryRoute || ! $entryRoute->moodleConnection) {
            throw ValidationException::withMessages([
                'idnumber' => 'No hay una ruta de ingreso activa para registrar estudiantes.',
            ]);
        }

        $connection = $entryRoute->moodleConnection;

        try {
            $client = new MoodleRestClient($connection);

            $idnumber = $this->normalizeIdentifier($validated['idnumber']);
            $username = $this->buildUsername($validated['country_code'], $idnumber);
            $email = $username . '@nova.local';
            $password = $this->generateInitialPassword($idnumber);

            $photoPath = null;

            if ($request->hasFile('photo')) {
                $photoPath = $request->file('photo')->store('students/photos', 'public');
            }

            $existingMoodleUser = $client->findUserByEmail($email);

            if ($existingMoodleUser) {
                $moodleUserId = (int) $existingMoodleUser['id'];
                $username = $existingMoodleUser['username'] ?? $username;
            } else {
                $createdUser = $client->createUser([
                    'username' => $username,
                    'password' => $password,
                    'firstname' => $validated['firstname'],
                    'lastname' => $validated['lastname'],
                    'email' => $email,
                    'idnumber' => $idnumber,
                ]);

                $moodleUserId = (int) $createdUser['id'];
                $username = $createdUser['username'] ?? $username;
            }

            $client->enrollStudent(
                roleId: (int) ($connection->student_role_id ?: 5),
                userId: $moodleUserId,
                courseId: (int) $entryRoute->subject_course_id,
            );

            $birthLocation = $this->resolveLocation(
                prefix: 'birth',
                validated: $validated,
                countryCatalog: $countryCatalog,
            );

            $residenceLocation = $this->resolveLocation(
                prefix: 'residence',
                validated: $validated,
                countryCatalog: $countryCatalog,
            );

            $studentData = [
                'institution_id' => $user->institution_id,
                'firstname' => $validated['firstname'],
                'lastname' => $validated['lastname'],
                'fullname' => trim($validated['firstname'] . ' ' . $validated['lastname']),
                'email' => $email,
                'username' => $username,
                'idnumber' => $idnumber,

                'country_code' => $validated['country_code'],

                'personal_phone' => $validated['personal_phone'],
                'family_phone' => $validated['family_phone'],

                'birth_country_code' => $birthLocation['country_code'],
                'birth_country_name' => $birthLocation['country_name'],
                'birth_place' => $birthLocation['place'],
                'birth_city' => $birthLocation['city_name'],
                'birth_province' => $birthLocation['province_name'],
                'birth_city_name' => $birthLocation['city_name'],
                'birth_city_code' => $birthLocation['city_code'],
                'birth_province_name' => $birthLocation['province_name'],
                'birth_province_code' => $birthLocation['province_code'],
                'birth_canton_name' => $birthLocation['canton_name'],
                'birth_canton_code' => $birthLocation['canton_code'],
                'birth_date' => $validated['birth_date'],

                'residence_country_code' => $residenceLocation['country_code'],
                'residence_country_name' => $residenceLocation['country_name'],
                'residence_place' => $residenceLocation['place'],
                'residence_city' => $residenceLocation['city_name'],
                'residence_province' => $residenceLocation['province_name'],
                'residence_city_name' => $residenceLocation['city_name'],
                'residence_city_code' => $residenceLocation['city_code'],
                'residence_province_name' => $residenceLocation['province_name'],
                'residence_province_code' => $residenceLocation['province_code'],
                'residence_canton_name' => $residenceLocation['canton_name'],
                'residence_canton_code' => $residenceLocation['canton_code'],

                'occupation' => $validated['occupation'],
                'occupation_other' => $validated['occupation'] === StudentEntryForm::OCCUPATION_OTHER
                    ? ($validated['occupation_other'] ?? null)
                    : null,

                'is_active' => true,
            ];

            if ($photoPath) {
                $studentData['photo_path'] = $photoPath;
            }

            $student = MoodleStudent::query()->updateOrCreate(
                [
                    'moodle_connection_id' => $connection->id,
                    'moodle_user_id' => $moodleUserId,
                ],
                $studentData
            );

            MoodleStudentEnrollment::query()
                ->where('moodle_student_id', $student->id)
                ->where('period_category_id', (int) $entryRoute->period_category_id)
                ->where('course_category_id', (int) $entryRoute->course_category_id)
                ->where('status', 'current')
                ->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);

            MoodleStudentEnrollment::query()->updateOrCreate(
                [
                    'moodle_student_id' => $student->id,
                    'subject_course_id' => (int) $entryRoute->subject_course_id,
                ],
                [
                    'period_category_id' => (int) $entryRoute->period_category_id,
                    'period_name' => $entryRoute->period_name,
                    'course_category_id' => (int) $entryRoute->course_category_id,
                    'course_name' => $entryRoute->course_name,
                    'subject_name' => $entryRoute->subject_name,
                    'status' => 'current',
                    'enrolled_at' => now(),
                    'completed_at' => null,
                ]
            );

            return redirect()
                ->route('students.index', [
                    'moodle_connection_id' => $connection->id,
                    'period_id' => $entryRoute->period_category_id,
                    'course_category_id' => $entryRoute->course_category_id,
                    'subject_id' => $entryRoute->subject_course_id,
                ])
                ->with('status', 'Estudiante creado y matriculado correctamente.');
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            return back()
                ->withInput()
                ->with('error', $exception->getMessage());
        }
    }

    private function activeEntryRoutes(User $user)
    {
        return StudentEntryRoute::query()
            ->with('moodleConnection')
            ->where('institution_id', $user->institution_id)
            ->where('is_active', true)
            ->whereNotNull('subject_course_id')
            ->orderBy('period_name')
            ->orderBy('course_name')
            ->orderBy('subject_name')
            ->get();
    }

    private function entryRouteForUser(User $user, int $entryRouteId): ?StudentEntryRoute
    {
        return StudentEntryRoute::query()
            ->with('moodleConnection')
            ->where('id', $entryRouteId)
            ->where('institution_id', $user->institution_id)
            ->where('is_active', true)
            ->whereNotNull('subject_course_id')
            ->first();
    }

    private function buildUsername(string $countryCode, string $idnumber): string
    {
        $countryCatalog = app(CountryCatalog::class);
        $prefix = $countryCatalog->prefixFor($countryCode);

        return $prefix . $this->normalizeIdentifier($idnumber);
    }

    private function resolveLocation(
        string $prefix,
        array $validated,
        CountryCatalog $countryCatalog,
    ): array {
        $countryCode = strtoupper($validated[$prefix . '_country_code']);
        $countryName = $countryCatalog->nameFor($countryCode);

        if ($countryCode !== StudentEntryForm::DEFAULT_COUNTRY) {
            $provinceName = trim($validated[$prefix . '_province'] ?? '');
            $cityName = trim($validated[$prefix . '_city'] ?? '');

            return [
                'country_code' => $countryCode,
                'country_name' => $countryName,
                'province_code' => null,
                'province_name' => $provinceName,
                'canton_code' => null,
                'canton_name' => null,
                'city_code' => null,
                'city_name' => $cityName,
                'place' => $this->composePlace($cityName, $provinceName, $countryName),
            ];
        }

        $provinceCode = $validated[$prefix . '_province_code'] ?? null;
        $cantonCode = $validated[$prefix . '_canton_code'] ?? null;
        $cityCode = $validated[$prefix . '_city_code'] ?? null;

        $province = EcuadorProvince::query()
            ->where('code', $provinceCode)
            ->first();

        $canton = EcuadorCanton::query()
            ->where('code', $cantonCode)
            ->first();

        $city = EcuadorCanton::query()
            ->where('code', $cityCode)
            ->first();

        if (! $province || ! $canton || ! $city) {
            throw ValidationException::withMessages([
                $prefix . '_province_code' => 'Selecciona una ubicación válida de Ecuador.',
            ]);
        }

        if (
            (int) $canton->ecuador_province_id !== (int) $province->id ||
            (int) $city->ecuador_province_id !== (int) $province->id ||
            $canton->code !== $city->code
        ) {
            throw ValidationException::withMessages([
                $prefix . '_canton_code' => 'La provincia, cantón y ciudad seleccionados no corresponden entre sí.',
            ]);
        }

        $provinceName = $province->name;
        $cantonName = $canton->canton_name ?: $canton->name;
        $cityName = $city->city_name ?: $city->name;

        return [
            'country_code' => $countryCode,
            'country_name' => $countryName,
            'province_code' => $province->code,
            'province_name' => $provinceName,
            'canton_code' => $canton->code,
            'canton_name' => $cantonName,
            'city_code' => $city->code,
            'city_name' => $cityName,
            'place' => $this->composePlace($cityName, $cantonName, $provinceName, $countryName),
        ];
    }

    private function composePlace(?string ...$parts): string
    {
        return collect($parts)
            ->filter(fn(?string $part) => filled($part))
            ->map(fn(string $part) => trim($part))
            ->implode(', ');
    }

    private function normalizeIdentifier(string $value): string
    {
        $identifier = Str::lower(trim($value));

        $identifier = preg_replace('/[^a-z0-9]/', '', $identifier);

        return $identifier ?: (string) now()->timestamp;
    }

    private function generateInitialPassword(string $idnumber): string
    {
        $lastDigits = substr($this->normalizeIdentifier($idnumber), -4) ?: '2026';

        return 'Nova' . $lastDigits . '*' . now()->format('Y');
    }

    private function currentUser(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403, 'Usuario no autenticado.');

        return $user;
    }
}
