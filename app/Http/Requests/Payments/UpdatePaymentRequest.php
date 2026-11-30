<?php

namespace App\Http\Requests\Payments;

use App\Models\StudentPayment;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class UpdatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user =
            $this->user();

        $payment =
            $this->route(
                'studentPayment'
            );

        return $user !== null
            && $payment instanceof StudentPayment
            && $user->canEditPayment(
                $payment
            );
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'reference_number' => $this->filled('reference_number')
                ? trim((string) $this->input('reference_number'))
                : null,

            'notes' => $this->filled('notes')
                ? trim((string) $this->input('notes'))
                : null,

            'remove_proof' => $this->boolean('remove_proof'),
        ]);
    }

    public function rules(): array
    {
        $payment =
            $this->route(
                'studentPayment'
            );

        $institutionId =
            $payment instanceof StudentPayment
            ? $payment->institution_id
            : $this->user()?->institution_id;

        $currentStudentId = $payment instanceof StudentPayment
            ? $payment->moodle_student_id
            : null;

        $currentConceptId = $payment instanceof StudentPayment
            ? $payment->payment_concept_id
            : null;

        $requiresBankSupport = in_array(
            $this->input('payment_method'),
            [
                'bank_transfer',
                'deposit',
                'card',
            ],
            true
        );

        $hasCurrentProof =
            $payment instanceof StudentPayment
            && ! empty($payment->proof_path);

        $removeProof =
            $this->boolean('remove_proof');

        $hasIncomingProof =
            $this->hasFile('proof');

        $willHaveProof =
            $hasIncomingProof
            || (
                $hasCurrentProof
                && ! $removeProof
            );

        return [
            'moodle_student_id' => [
                'required',
                'integer',

                Rule::exists(
                    'moodle_students',
                    'id'
                )->where(
                    function ($query) use (
                        $institutionId,
                        $currentStudentId
                    ) {
                        $query
                            ->where(
                                'institution_id',
                                $institutionId
                            )
                            ->where(
                                function ($query) use (
                                    $currentStudentId
                                ) {
                                    $query->where(
                                        'is_active',
                                        true
                                    );

                                    if ($currentStudentId !== null) {
                                        $query->orWhere(
                                            'id',
                                            $currentStudentId
                                        );
                                    }
                                }
                            );
                    }
                ),
            ],

            'payment_concept_id' => [
                'required',
                'integer',

                Rule::exists(
                    'payment_concepts',
                    'id'
                )->where(
                    function ($query) use (
                        $institutionId,
                        $currentConceptId
                    ) {
                        $query
                            ->where(
                                'institution_id',
                                $institutionId
                            )
                            ->where(
                                function ($query) use (
                                    $currentConceptId
                                ) {
                                    $query->where(
                                        'is_active',
                                        true
                                    );

                                    if ($currentConceptId !== null) {
                                        $query->orWhere(
                                            'id',
                                            $currentConceptId
                                        );
                                    }
                                }
                            );
                    }
                ),
            ],

            'amount' => [
                'required',
                'numeric',
                'decimal:0,2',
                'min:0.01',
                'max:999999.99',
            ],

            'payment_date' => [
                'required',
                'date',
                'before_or_equal:today',
            ],

            'payment_method' => [
                'required',

                Rule::in([
                    'cash',
                    'bank_transfer',
                    'deposit',
                    'card',
                    'other',
                ]),
            ],

            'reference_number' => [
                Rule::requiredIf(
                    fn() => $requiresBankSupport
                ),

                'nullable',
                'string',
                'max:120',
            ],

            'document_date' => [
                Rule::requiredIf(
                    fn() =>
                    $requiresBankSupport
                        || $willHaveProof
                ),

                'nullable',
                'date',
                'before_or_equal:today',
            ],

            'proof' => [
                Rule::requiredIf(
                    fn() =>
                    $requiresBankSupport
                        && ! $willHaveProof
                ),

                'nullable',

                File::types([
                    'jpg',
                    'jpeg',
                    'png',
                    'webp',
                    'pdf',
                ])->max(5120),

                'extensions:jpg,jpeg,png,webp,pdf',
            ],

            'remove_proof' => [
                'nullable',
                'boolean',

                function (
                    string $attribute,
                    mixed $value,
                    Closure $fail
                ) use (
                    $requiresBankSupport,
                    $hasIncomingProof
                ) {
                    if (
                        (bool) $value
                        && $requiresBankSupport
                        && ! $hasIncomingProof
                    ) {
                        $fail(
                            'Este método de pago requiere un comprobante. Adjunta uno nuevo antes de eliminar el actual.'
                        );
                    }
                },
            ],

            'notes' => [
                'nullable',
                'string',
                'max:1000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'moodle_student_id.required' =>
            'Selecciona un estudiante.',

            'moodle_student_id.exists' =>
            'El estudiante seleccionado no está disponible para esta institución.',

            'payment_concept_id.required' =>
            'Selecciona un concepto de pago.',

            'payment_concept_id.exists' =>
            'El concepto seleccionado no está disponible.',

            'amount.required' =>
            'Ingresa el valor del pago.',

            'amount.numeric' =>
            'El valor del pago debe ser numérico.',

            'amount.min' =>
            'El valor debe ser mayor a cero.',

            'amount.max' =>
            'El valor ingresado supera el máximo permitido.',

            'payment_date.required' =>
            'Ingresa la fecha del pago.',

            'payment_date.before_or_equal' =>
            'La fecha del pago no puede estar en el futuro.',

            'payment_method.required' =>
            'Selecciona el método de pago.',

            'payment_method.in' =>
            'El método de pago seleccionado no es válido.',

            'reference_number.required' =>
            'La referencia es obligatoria para este método de pago.',

            'reference_number.max' =>
            'La referencia no puede superar los 120 caracteres.',

            'document_date.required' =>
            'Ingresa la fecha que consta en el comprobante.',

            'document_date.before_or_equal' =>
            'La fecha del documento no puede estar en el futuro.',

            'proof.required' =>
            'Debes mantener o adjuntar un comprobante para este método de pago.',

            'proof.extensions' =>
            'El comprobante debe ser JPG, JPEG, PNG, WEBP o PDF.',

            'notes.max' =>
            'Las observaciones no pueden superar los 1000 caracteres.',
        ];
    }

    public function attributes(): array
    {
        return [
            'moodle_student_id' => 'estudiante',
            'payment_concept_id' => 'concepto',
            'amount' => 'valor',
            'payment_date' => 'fecha de pago',
            'document_date' => 'fecha del documento',
            'payment_method' => 'método de pago',
            'reference_number' => 'referencia',
            'proof' => 'comprobante',
            'notes' => 'observaciones',
        ];
    }
}
