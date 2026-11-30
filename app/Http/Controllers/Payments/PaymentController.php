<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Http\Requests\Payments\StorePaymentRequest;
use App\Http\Requests\Payments\UpdatePaymentRequest;
use App\Models\MoodleStudent;
use App\Models\PaymentConcept;
use App\Models\StudentPayment;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class PaymentController extends Controller
{
    public function index(Request $request): View
    {
        $user = $this->currentUser();

        abort_if(
            ! $user->institution_id,
            403,
            'El usuario no tiene una institución asignada.'
        );

        $paymentsQuery = StudentPayment::query()
            ->with([
                'student',
                'concept',
                'registeredBy',
            ])
            ->where(
                'institution_id',
                $user->institution_id
            );

        $payments = (clone $paymentsQuery)
            ->latest('payment_date')
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $confirmedPayments = StudentPayment::query()
            ->where(
                'institution_id',
                $user->institution_id
            )
            ->where(
                'status',
                StudentPayment::STATUS_CONFIRMED
            );

        $totalCollected = (clone $confirmedPayments)
            ->sum('amount');

        $confirmedCount = (clone $confirmedPayments)
            ->count();

        $voidedCount = StudentPayment::query()
            ->where(
                'institution_id',
                $user->institution_id
            )
            ->where(
                'status',
                StudentPayment::STATUS_VOIDED
            )
            ->count();

        $averagePayment = $confirmedCount > 0
            ? $totalCollected / $confirmedCount
            : 0;

        return view(
            'payments.index',
            [
                'payments' => $payments,
                'totalCollected' => $totalCollected,
                'confirmedCount' => $confirmedCount,
                'voidedCount' => $voidedCount,
                'averagePayment' => $averagePayment,
            ]
        );
    }

    public function create(): View
    {
        $user = $this->currentUser();

        abort_if(
            ! $user->institution_id,
            403,
            'El usuario no tiene una institución asignada.'
        );

        [
            'conceptOptions' => $conceptOptions,
            'conceptAmounts' => $conceptAmounts,
        ] = $this->conceptData($user);

        return view(
            'payments.create',
            [
                'studentOptions' =>
                    $this->studentOptions($user),

                'conceptOptions' =>
                    $conceptOptions,

                'conceptAmounts' =>
                    $conceptAmounts,

                'paymentMethodOptions' =>
                    $this->paymentMethodOptions(),

                'requestUuid' =>
                    (string) Str::uuid(),
            ]
        );
    }

    public function store(
        StorePaymentRequest $request
    ): RedirectResponse {
        $user = $this->currentUser();

        abort_if(
            ! $user->institution_id,
            403,
            'El usuario no tiene una institución asignada.'
        );

        $validated = $request->validated();

        /*
        |--------------------------------------------------------------------------
        | Idempotencia
        |--------------------------------------------------------------------------
        |
        | Evita registrar el mismo pago dos veces si el navegador
        | reenvía accidentalmente una solicitud ya procesada.
        |
        */

        $existingPayment = StudentPayment::query()
            ->where(
                'institution_id',
                $user->institution_id
            )
            ->where(
                'request_uuid',
                $validated['request_uuid']
            )
            ->first();

        if ($existingPayment) {
            return redirect()
                ->route('payments.index')
                ->with(
                    'status',
                    'Este pago ya había sido registrado.'
                );
        }

        $proofPath = null;

        try {
            DB::transaction(
                function () use (
                    $request,
                    $validated,
                    $user,
                    &$proofPath
                ) {
                    /*
                     * Los comprobantes financieros se almacenan
                     * en el disco privado "local".
                     */
                    if ($request->hasFile('proof')) {
                        $proofPath = $request
                            ->file('proof')
                            ->store(
                                'payments/proofs',
                                'local'
                            );
                    }

                    $payment = StudentPayment::query()
                        ->create([
                            /*
                             * La institución siempre se deriva
                             * del usuario autenticado.
                             */
                            'institution_id' =>
                                $user->institution_id,

                            'moodle_student_id' =>
                                $validated[
                                    'moodle_student_id'
                                ],

                            'payment_concept_id' =>
                                $validated[
                                    'payment_concept_id'
                                ],

                            'request_uuid' =>
                                $validated[
                                    'request_uuid'
                                ],

                            'amount' =>
                                $validated['amount'],

                            /*
                             * La moneda no se acepta desde
                             * el navegador.
                             */
                            'currency' =>
                                'USD',

                            'payment_date' =>
                                $validated[
                                    'payment_date'
                                ],

                            'document_date' =>
                                $validated[
                                    'document_date'
                                ] ?? null,

                            'payment_method' =>
                                $validated[
                                    'payment_method'
                                ],

                            'reference_number' =>
                                $validated[
                                    'reference_number'
                                ] ?? null,

                            'proof_path' =>
                                $proofPath,

                            'notes' =>
                                $validated['notes']
                                ?? null,

                            /*
                             * El estado inicial siempre es
                             * confirmado.
                             */
                            'status' =>
                                StudentPayment::
                                    STATUS_CONFIRMED,

                            /*
                             * Se registra quién creó
                             * originalmente el pago.
                             */
                            'registered_by' =>
                                $user->id,
                        ]);

                    /*
                     * El número de comprobante se genera una
                     * sola vez y no cambia posteriormente,
                     * incluso si se edita el pago.
                     */
                    $payment->update([
                        'receipt_number' => sprintf(
                            'NOVA-%d-%s-%06d',
                            $payment->institution_id,
                            $payment
                                ->payment_date
                                ->format('Y'),
                            $payment->id
                        ),
                    ]);
                }
            );
        } catch (QueryException $exception) {
            /*
             * Si la transacción falla después de subir
             * el archivo, evitamos dejarlo huérfano.
             */
            if ($proofPath) {
                Storage::disk('local')
                    ->delete($proofPath);
            }

            /*
             * Otra solicitud concurrente pudo registrar
             * previamente el mismo request_uuid.
             */
            $existingPayment = StudentPayment::query()
                ->where(
                    'institution_id',
                    $user->institution_id
                )
                ->where(
                    'request_uuid',
                    $validated['request_uuid']
                )
                ->first();

            if ($existingPayment) {
                return redirect()
                    ->route('payments.index')
                    ->with(
                        'status',
                        'Este pago ya había sido registrado.'
                    );
            }

            throw $exception;
        } catch (Throwable $exception) {
            if ($proofPath) {
                Storage::disk('local')
                    ->delete($proofPath);
            }

            report($exception);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'No fue posible registrar el pago. Intenta nuevamente.'
                );
        }

        return redirect()
            ->route('payments.index')
            ->with(
                'status',
                'Pago registrado correctamente.'
            );
    }

    public function edit(
        StudentPayment $studentPayment
    ): View|RedirectResponse {
        $user = $this->currentUser();

        /*
        |--------------------------------------------------------------------------
        | Autorización de edición
        |--------------------------------------------------------------------------
        |
        | admin / admin_institucion:
        |   pueden editar cualquier pago de su institución.
        |
        | otros roles:
        |   únicamente pueden editar pagos registrados por ellos.
        |
        */
        $this->ensureUserCanEditPayment(
            $user,
            $studentPayment
        );

        if (
            $studentPayment->status
            === StudentPayment::STATUS_VOIDED
        ) {
            return redirect()
                ->route('payments.index')
                ->with(
                    'error',
                    'Los pagos anulados no pueden editarse.'
                );
        }

        [
            'conceptOptions' => $conceptOptions,
        ] = $this->conceptData(
            $user,
            $studentPayment->payment_concept_id
        );

        return view(
            'payments.edit',
            [
                'payment' =>
                    $studentPayment,

                'studentOptions' =>
                    $this->studentOptions(
                        $user,
                        $studentPayment
                            ->moodle_student_id
                    ),

                'conceptOptions' =>
                    $conceptOptions,

                'paymentMethodOptions' =>
                    $this->paymentMethodOptions(),
            ]
        );
    }

    public function update(
        UpdatePaymentRequest $request,
        StudentPayment $studentPayment
    ): RedirectResponse {
        $user = $this->currentUser();

        /*
         * No confiamos únicamente en el middleware
         * ni en el FormRequest.
         *
         * Se vuelve a verificar el propietario
         * del pago en el controlador.
         */
        $this->ensureUserCanEditPayment(
            $user,
            $studentPayment
        );

        if (
            $studentPayment->status
            === StudentPayment::STATUS_VOIDED
        ) {
            return redirect()
                ->route('payments.index')
                ->with(
                    'error',
                    'Los pagos anulados no pueden editarse.'
                );
        }

        $validated = $request->validated();

        $oldProofPath =
            $studentPayment->proof_path;

        $newProofPath =
            null;

        $finalProofPath =
            $oldProofPath;

        try {
            /*
             * Primero almacenamos el nuevo comprobante.
             *
             * El anterior todavía no se elimina hasta
             * que la transacción de base de datos
             * se confirme correctamente.
             */
            if ($request->hasFile('proof')) {
                $newProofPath = $request
                    ->file('proof')
                    ->store(
                        'payments/proofs',
                        'local'
                    );

                $finalProofPath =
                    $newProofPath;
            } elseif (
                $validated['remove_proof']
                ?? false
            ) {
                $finalProofPath =
                    null;
            }

            DB::transaction(
                function () use (
                    $studentPayment,
                    $validated,
                    $finalProofPath,
                    $user
                ) {
                    $studentPayment->update([
                        'moodle_student_id' =>
                            $validated[
                                'moodle_student_id'
                            ],

                        'payment_concept_id' =>
                            $validated[
                                'payment_concept_id'
                            ],

                        'amount' =>
                            $validated['amount'],

                        'payment_date' =>
                            $validated[
                                'payment_date'
                            ],

                        'document_date' =>
                            $validated[
                                'document_date'
                            ] ?? null,

                        'payment_method' =>
                            $validated[
                                'payment_method'
                            ],

                        'reference_number' =>
                            $validated[
                                'reference_number'
                            ] ?? null,

                        'proof_path' =>
                            $finalProofPath,

                        'notes' =>
                            $validated['notes']
                            ?? null,

                        /*
                         * Se registra quién realizó
                         * la última modificación.
                         */
                        'updated_by' =>
                            $user->id,

                        /*
                         * No se permite modificar:
                         *
                         * institution_id
                         * request_uuid
                         * receipt_number
                         * currency
                         * registered_by
                         * status
                         * voided_by
                         * voided_at
                         * void_reason
                         */
                    ]);
                }
            );

            /*
             * El comprobante anterior solo se elimina
             * después de confirmar correctamente
             * la modificación del pago.
             */
            if (
                $oldProofPath
                && $oldProofPath !== $finalProofPath
            ) {
                $this->deleteStoredProof(
                    $oldProofPath
                );
            }
        } catch (Throwable $exception) {
            /*
             * Si falló la actualización, eliminamos
             * solamente el archivo nuevo.
             *
             * El comprobante anterior permanece intacto.
             */
            if ($newProofPath) {
                Storage::disk('local')
                    ->delete($newProofPath);
            }

            report($exception);

            return back()
                ->withInput()
                ->with(
                    'error',
                    'No fue posible actualizar el pago. Intenta nuevamente.'
                );
        }

        return redirect()
            ->route('payments.index')
            ->with(
                'status',
                'Pago actualizado correctamente.'
            );
    }

    public function void(
        Request $request,
        StudentPayment $studentPayment
    ): RedirectResponse {
        $user = $this->currentUser();

        /*
         * La anulación utiliza su propio permiso:
         *
         * payments.void
         *
         * El middleware valida el permiso y aquí
         * protegemos el aislamiento institucional.
         */
        $this->ensurePaymentBelongsToInstitution(
            $user,
            $studentPayment
        );

        if (
            $studentPayment->status
            === StudentPayment::STATUS_VOIDED
        ) {
            return redirect()
                ->route('payments.index')
                ->with(
                    'status',
                    'El pago ya estaba anulado.'
                );
        }

        $validated = $request->validate([
            'void_reason' => [
                'required',
                'string',
                'max:1000',
            ],
        ]);

        DB::transaction(
            function () use (
                $studentPayment,
                $validated,
                $user
            ) {
                $studentPayment->update([
                    'status' =>
                        StudentPayment::
                            STATUS_VOIDED,

                    'voided_by' =>
                        $user->id,

                    'voided_at' =>
                        now(),

                    'void_reason' =>
                        trim(
                            $validated[
                                'void_reason'
                            ]
                        ),
                ]);
            }
        );

        return redirect()
            ->route('payments.index')
            ->with(
                'status',
                'Pago anulado correctamente.'
            );
    }

    private function studentOptions(
        User $user,
        ?int $includeStudentId = null
    ): array {
        return MoodleStudent::query()
            ->where(
                'institution_id',
                $user->institution_id
            )
            ->where(
                function ($query) use (
                    $includeStudentId
                ) {
                    $query->where(
                        'is_active',
                        true
                    );

                    /*
                     * Si el estudiante del pago quedó
                     * inactivo posteriormente, todavía
                     * debe poder mostrarse al editar.
                     */
                    if ($includeStudentId !== null) {
                        $query->orWhere(
                            'id',
                            $includeStudentId
                        );
                    }
                }
            )
            ->orderBy('lastname')
            ->orderBy('firstname')
            ->get()
            ->mapWithKeys(
                fn (MoodleStudent $student) => [
                    $student->id => trim(
                        $student->fullname
                        . (
                            $student->idnumber
                            ? ' · '
                                . $student->idnumber
                            : ''
                        )
                    ),
                ]
            )
            ->all();
    }

    private function conceptData(
        User $user,
        ?int $includeConceptId = null
    ): array {
        $concepts = PaymentConcept::query()
            ->where(
                'institution_id',
                $user->institution_id
            )
            ->where(
                function ($query) use (
                    $includeConceptId
                ) {
                    $query->where(
                        'is_active',
                        true
                    );

                    /*
                     * Conservamos el concepto actual
                     * aunque haya sido desactivado después
                     * de registrar el pago.
                     */
                    if ($includeConceptId !== null) {
                        $query->orWhere(
                            'id',
                            $includeConceptId
                        );
                    }
                }
            )
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get([
                'id',
                'name',
                'default_amount',
            ]);

        return [
            'conceptOptions' =>
                $concepts
                    ->pluck(
                        'name',
                        'id'
                    )
                    ->all(),

            'conceptAmounts' =>
                $concepts
                    ->mapWithKeys(
                        fn (
                            PaymentConcept $concept
                        ) => [
                            $concept->id =>
                                $concept
                                    ->default_amount
                                    !== null
                                    ? (float)
                                        $concept
                                            ->default_amount
                                    : null,
                        ]
                    )
                    ->all(),
        ];
    }

    private function paymentMethodOptions(): array
    {
        return [
            'cash' =>
                'Efectivo',

            'bank_transfer' =>
                'Transferencia bancaria',

            'deposit' =>
                'Depósito',

            'card' =>
                'Tarjeta',

            'other' =>
                'Otro',
        ];
    }

    /*
    |--------------------------------------------------------------------------
    | Payment authorization
    |--------------------------------------------------------------------------
    */

    private function ensureUserCanEditPayment(
        User $user,
        StudentPayment $studentPayment
    ): void {
        /*
         * canEditPayment() contiene toda la política:
         *
         * - requiere payments.edit
         * - requiere misma institución
         * - admin puede editar todos
         * - admin_institucion puede editar todos
         * - los demás únicamente sus propios pagos
         */
        abort_unless(
            $user->canEditPayment(
                $studentPayment
            ),
            403,
            'No tienes permiso para editar este pago.'
        );
    }

    private function ensurePaymentBelongsToInstitution(
        User $user,
        StudentPayment $studentPayment
    ): void {
        /*
         * Devolvemos 404 ante acceso cruzado entre
         * instituciones para no revelar si el pago
         * existe en otra institución.
         */
        abort_if(
            ! $user->institution_id
                || (int) $studentPayment
                    ->institution_id
                !== (int) $user
                    ->institution_id,
            404
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Proof storage
    |--------------------------------------------------------------------------
    */

    private function deleteStoredProof(
        string $path
    ): void {
        if (
            Storage::disk('local')
                ->exists($path)
        ) {
            Storage::disk('local')
                ->delete($path);

            return;
        }

        /*
         * Compatibilidad temporal con comprobantes
         * almacenados en public antes de migrar
         * a almacenamiento privado.
         */
        if (
            Storage::disk('public')
                ->exists($path)
        ) {
            Storage::disk('public')
                ->delete($path);
        }
    }

    /*
    |--------------------------------------------------------------------------
    | Authentication
    |--------------------------------------------------------------------------
    */

    private function currentUser(): User
    {
        $user = Auth::user();

        abort_unless(
            $user instanceof User,
            403,
            'Usuario no autenticado.'
        );

        return $user;
    }
}