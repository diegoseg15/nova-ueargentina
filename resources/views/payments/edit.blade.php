@extends('layouts.app')

@section('content')
@php
$currentProofExtension = $payment->proof_path
? strtolower(
pathinfo(
$payment->proof_path,
PATHINFO_EXTENSION
)
)
: null;

$currentProofIsImage = in_array(
$currentProofExtension,
[
'jpg',
'jpeg',
'png',
'webp',
],
true
);

$currentProofRemoved =
(string) old('remove_proof', '0') === '1';
@endphp

<section class="page-shell payments-page">
    <div class="payments-shell">

        <header class="payments-hero">
            <div class="payments-hero__content">
                <span>Gestión financiera</span>

                <h1>Editar pago</h1>

                <p>
                    Corrige la información del pago
                    {{ $payment->receipt_number
                        ? '· ' . $payment->receipt_number
                        : '' }}.
                </p>
            </div>

            <div class="payments-hero__actions">
                <a
                    href="{{ route('payments.index') }}"
                    class="payments-secondary-button">
                    <i class="ph ph-arrow-left"></i>
                    Volver
                </a>
            </div>
        </header>


        @if (session('error'))
        <div
            class="payments-alert payments-alert--error"
            role="alert">
            <i class="ph ph-warning-circle"></i>

            <span>
                {{ session('error') }}
            </span>
        </div>
        @endif


        @if ($errors->any())
        <div
            class="payment-form-errors"
            role="alert"
            aria-live="polite">
            <div class="payment-form-errors__icon">
                <i class="ph ph-warning-circle"></i>
            </div>

            <div>
                <strong>
                    Revisa la información del pago
                </strong>

                <p>
                    Hay campos que necesitan tu atención
                    antes de guardar los cambios.
                </p>

                <ul>
                    @foreach ($errors->all() as $error)
                    <li>
                        {{ $error }}
                    </li>
                    @endforeach
                </ul>
            </div>
        </div>
        @endif


        <form
            id="payment-edit-form"
            method="POST"
            action="{{ route(
                'payments.update',
                $payment
            ) }}"
            enctype="multipart/form-data"
            class="payment-form">
            @csrf
            @method('PUT')

            <input
                id="remove_proof"
                type="hidden"
                name="remove_proof"
                value="{{ old('remove_proof', '0') }}">


            <section class="payment-form-card">

                {{-- =============================================
                     1. STUDENT AND CONCEPT
                     ============================================= --}}

                <div class="payment-form-section">

                    <header class="payment-form-section__header">
                        <span
                            class="payment-form-section__number"
                            aria-hidden="true">
                            1
                        </span>

                        <div>
                            <h2>
                                Estudiante y concepto
                            </h2>

                            <p>
                                Corrige el estudiante o concepto
                                asociado a la transacción.
                            </p>
                        </div>
                    </header>


                    <div class="payment-form-grid">

                        <div
                            class="
                                student-entry-field
                                student-entry-field--wide
                            ">
                            <label for="moodle_student_id">
                                Estudiante

                                <span
                                    class="payment-required-indicator"
                                    aria-hidden="true">
                                    *
                                </span>
                            </label>

                            <select
                                id="moodle_student_id"
                                name="moodle_student_id"
                                required>
                                <option value="">
                                    Selecciona un estudiante
                                </option>

                                @foreach ($studentOptions as $studentId => $studentLabel)
                                <option
                                    value="{{ $studentId }}"
                                    @selected(
                                    (string) old( 'moodle_student_id' ,
                                    $payment->moodle_student_id
                                    )
                                    === (string) $studentId
                                    )
                                    >
                                    {{ $studentLabel }}
                                </option>
                                @endforeach
                            </select>

                            @error('moodle_student_id')
                            <small class="field-error">
                                {{ $message }}
                            </small>
                            @enderror
                        </div>


                        <div class="student-entry-field">
                            <label for="payment_concept_id">
                                Concepto

                                <span
                                    class="payment-required-indicator"
                                    aria-hidden="true">
                                    *
                                </span>
                            </label>

                            <select
                                id="payment_concept_id"
                                name="payment_concept_id"
                                required>
                                <option value="">
                                    Selecciona un concepto
                                </option>

                                @foreach ($conceptOptions as $conceptId => $conceptLabel)
                                <option
                                    value="{{ $conceptId }}"
                                    @selected(
                                    (string) old( 'payment_concept_id' ,
                                    $payment->payment_concept_id
                                    )
                                    === (string) $conceptId
                                    )
                                    >
                                    {{ $conceptLabel }}
                                </option>
                                @endforeach
                            </select>

                            @error('payment_concept_id')
                            <small class="field-error">
                                {{ $message }}
                            </small>
                            @enderror
                        </div>


                        <div class="student-entry-field">
                            <label for="amount">
                                Valor

                                <span
                                    class="payment-required-indicator"
                                    aria-hidden="true">
                                    *
                                </span>
                            </label>

                            <div class="payment-amount-input">
                                <span
                                    class="payment-amount-input__currency"
                                    aria-hidden="true">
                                    $
                                </span>

                                <input
                                    id="amount"
                                    name="amount"
                                    type="number"
                                    min="0.01"
                                    max="999999.99"
                                    step="0.01"
                                    inputmode="decimal"
                                    value="{{ old(
                                        'amount',
                                        $payment->amount
                                    ) }}"
                                    required>
                            </div>

                            <small class="payment-field-help">
                                Dólares estadounidenses.
                            </small>

                            @error('amount')
                            <small class="field-error">
                                {{ $message }}
                            </small>
                            @enderror
                        </div>

                    </div>

                </div>


                {{-- =============================================
                     2. TRANSACTION
                     ============================================= --}}

                <div class="payment-form-section">

                    <header class="payment-form-section__header">
                        <span
                            class="payment-form-section__number"
                            aria-hidden="true">
                            2
                        </span>

                        <div>
                            <h2>
                                Datos de la transacción
                            </h2>

                            <p>
                                Modifica los datos documentales
                                del pago.
                            </p>
                        </div>
                    </header>


                    <div class="payment-form-grid">

                        <div class="student-entry-field">
                            <label for="payment_date">
                                Fecha de pago

                                <span
                                    class="payment-required-indicator"
                                    aria-hidden="true">
                                    *
                                </span>
                            </label>

                            <input
                                id="payment_date"
                                name="payment_date"
                                type="date"
                                max="{{ now()->toDateString() }}"
                                value="{{ old(
                                    'payment_date',
                                    $payment
                                        ->payment_date
                                        ?->format('Y-m-d')
                                ) }}"
                                required>

                            @error('payment_date')
                            <small class="field-error">
                                {{ $message }}
                            </small>
                            @enderror
                        </div>


                        <div class="student-entry-field">
                            <label for="payment_method">
                                Método de pago

                                <span
                                    class="payment-required-indicator"
                                    aria-hidden="true">
                                    *
                                </span>
                            </label>

                            <select
                                id="payment_method"
                                name="payment_method"
                                required>
                                <option value="">
                                    Selecciona un método
                                </option>

                                @foreach ($paymentMethodOptions as $methodValue => $methodLabel)
                                <option
                                    value="{{ $methodValue }}"
                                    @selected(
                                    old( 'payment_method' ,
                                    $payment->payment_method
                                    )
                                    === $methodValue
                                    )
                                    >
                                    {{ $methodLabel }}
                                </option>
                                @endforeach
                            </select>

                            @error('payment_method')
                            <small class="field-error">
                                {{ $message }}
                            </small>
                            @enderror
                        </div>


                        <div class="student-entry-field">
                            <label for="reference_number">
                                Referencia

                                <span
                                    id="reference-required-indicator"
                                    class="payment-required-indicator"
                                    hidden>
                                    *
                                </span>
                            </label>

                            <input
                                id="reference_number"
                                name="reference_number"
                                type="text"
                                maxlength="120"
                                autocomplete="off"
                                placeholder="Ej. número de transferencia"
                                value="{{ old(
                                    'reference_number',
                                    $payment->reference_number
                                ) }}">

                            <small
                                id="reference_help"
                                class="payment-field-help">
                                Opcional para pagos en efectivo.
                            </small>

                            @error('reference_number')
                            <small class="field-error">
                                {{ $message }}
                            </small>
                            @enderror
                        </div>


                        <div class="student-entry-field">
                            <label for="document_date">
                                Fecha del documento

                                <span
                                    id="document-date-required-indicator"
                                    class="payment-required-indicator"
                                    hidden>
                                    *
                                </span>
                            </label>

                            <input
                                id="document_date"
                                name="document_date"
                                type="date"
                                max="{{ now()->toDateString() }}"
                                value="{{ old(
                                    'document_date',
                                    $payment
                                        ->document_date
                                        ?->format('Y-m-d')
                                ) }}">

                            <small class="payment-field-help">
                                Fecha que consta en el comprobante.
                            </small>

                            @error('document_date')
                            <small class="field-error">
                                {{ $message }}
                            </small>
                            @enderror
                        </div>

                    </div>

                </div>


                {{-- =============================================
                     3. PROOF AND NOTES
                     ============================================= --}}

                <div class="payment-form-section">

                    <header class="payment-form-section__header">
                        <span
                            class="payment-form-section__number"
                            aria-hidden="true">
                            3
                        </span>

                        <div>
                            <h2>
                                Comprobante y observaciones
                            </h2>

                            <p>
                                Conserva, reemplaza o elimina el
                                documento de respaldo cuando sea válido.
                            </p>
                        </div>
                    </header>


                    <div class="payment-form-grid">

                        <div
                            class="
                                student-entry-field
                                student-entry-field--wide
                            ">
                            <label for="proof">
                                Comprobante

                                <span
                                    id="proof-required-indicator"
                                    class="payment-required-indicator"
                                    hidden>
                                    *
                                </span>
                            </label>


                            {{-- Current proof --}}
                            @if ($payment->proof_path)
                            <div
                                id="payment-current-proof"
                                class="payment-upload-file"
                                @if ($currentProofRemoved)
                                hidden
                                @endif>
                                @if ($currentProofIsImage)
                                <div
                                    class="payment-upload-file__preview">
                                    <img
                                        src="{{ route(
                                                    'payments.proof',
                                                    $payment
                                                ) }}"
                                        alt="Comprobante actual">
                                </div>
                                @else
                                <div
                                    class="payment-upload-file__icon">
                                    <i
                                        class="ph ph-file-pdf"
                                        aria-hidden="true"></i>
                                </div>
                                @endif

                                <div class="payment-upload-file__info">
                                    <strong>
                                        Comprobante actual
                                    </strong>

                                    <small>
                                        {{ strtoupper(
                                                $currentProofExtension
                                                ?? 'ARCHIVO'
                                            ) }}
                                    </small>

                                    <a
                                        href="{{ route(
                                                'payments.proof',
                                                $payment
                                            ) }}"
                                        target="_blank"
                                        rel="noopener noreferrer"
                                        class="payment-current-proof-link">
                                        Ver archivo
                                    </a>
                                </div>

                                <button
                                    id="payment-current-proof-remove"
                                    type="button"
                                    title="Quitar comprobante actual"
                                    aria-label="Quitar comprobante actual">
                                    <i class="ph ph-trash"></i>
                                </button>
                            </div>


                            <button
                                id="payment-current-proof-restore"
                                type="button"
                                class="
                                        payments-secondary-button
                                        payment-proof-restore
                                    "
                                @if (! $currentProofRemoved)
                                hidden
                                @endif>
                                <i class="ph ph-arrow-counter-clockwise"></i>
                                Restaurar comprobante actual
                            </button>
                            @endif


                            {{-- New proof --}}
                            <label
                                for="proof"
                                class="payment-upload">
                                <span
                                    class="payment-upload__icon"
                                    aria-hidden="true">
                                    <i class="ph ph-upload-simple"></i>
                                </span>

                                <span class="payment-upload__content">
                                    <strong>
                                        Reemplazar comprobante
                                    </strong>

                                    <small>
                                        JPG, JPEG, PNG, WEBP o PDF · máximo 5 MB
                                    </small>
                                </span>

                                <span class="payment-upload__action">
                                    Seleccionar archivo
                                </span>
                            </label>


                            <input
                                id="proof"
                                name="proof"
                                type="file"
                                class="payment-upload__input"
                                accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf">


                            <div
                                id="payment-proof-meta"
                                class="payment-upload-file"
                                hidden>
                                <div
                                    id="payment-proof-preview"
                                    class="payment-upload-file__preview"
                                    hidden>
                                    <img
                                        id="payment-proof-preview-image"
                                        src=""
                                        alt="Vista previa del nuevo comprobante">
                                </div>

                                <div
                                    id="payment-proof-icon-wrapper"
                                    class="payment-upload-file__icon">
                                    <i
                                        id="payment-proof-icon"
                                        class="ph ph-file"
                                        aria-hidden="true"></i>
                                </div>

                                <div class="payment-upload-file__info">
                                    <strong
                                        id="payment-proof-name"></strong>

                                    <small
                                        id="payment-proof-size"></small>
                                </div>

                                <button
                                    id="payment-proof-remove"
                                    type="button"
                                    title="Quitar nuevo archivo"
                                    aria-label="Quitar nuevo archivo">
                                    <i class="ph ph-x"></i>
                                </button>
                            </div>


                            <small
                                id="proof_client_error"
                                class="field-error"
                                role="alert"
                                hidden></small>


                            @error('proof')
                            <small class="field-error">
                                {{ $message }}
                            </small>
                            @enderror

                            @error('remove_proof')
                            <small class="field-error">
                                {{ $message }}
                            </small>
                            @enderror
                        </div>


                        <div
                            class="
                                student-entry-field
                                student-entry-field--wide
                            ">
                            <label for="notes">
                                Observaciones
                            </label>

                            <textarea
                                id="notes"
                                name="notes"
                                rows="4"
                                maxlength="1000"
                                placeholder="Información adicional relevante sobre el pago...">{{ old(
                                'notes',
                                $payment->notes
                            ) }}</textarea>

                            <div class="payment-textarea-meta">
                                <span>
                                    Opcional
                                </span>

                                <span id="notes_counter">
                                    0 / 1000
                                </span>
                            </div>

                            @error('notes')
                            <small class="field-error">
                                {{ $message }}
                            </small>
                            @enderror
                        </div>

                    </div>

                </div>

            </section>


            <footer class="payment-form-actions">
                <a
                    href="{{ route('payments.index') }}"
                    class="payments-secondary-button">
                    Cancelar
                </a>

                <button
                    id="payment-submit"
                    type="submit"
                    class="payments-primary-button">
                    <i class="ph ph-floppy-disk"></i>

                    <span>
                        Guardar cambios
                    </span>
                </button>
            </footer>

        </form>

    </div>
</section>


<div
    id="payment-edit-config"
    data-has-current-proof="{{ $payment->proof_path ? '1' : '0' }}"
    hidden></div>


<script>
    document.addEventListener('DOMContentLoaded', () => {

        const form =
            document.getElementById(
                'payment-edit-form'
            );

        const methodSelect =
            document.getElementById(
                'payment_method'
            );

        const referenceInput =
            document.getElementById(
                'reference_number'
            );

        const referenceHelp =
            document.getElementById(
                'reference_help'
            );

        const documentDateInput =
            document.getElementById(
                'document_date'
            );

        const proofInput =
            document.getElementById(
                'proof'
            );

        const removeProofInput =
            document.getElementById(
                'remove_proof'
            );

        const currentProof =
            document.getElementById(
                'payment-current-proof'
            );

        const currentProofRemove =
            document.getElementById(
                'payment-current-proof-remove'
            );

        const currentProofRestore =
            document.getElementById(
                'payment-current-proof-restore'
            );

        const config =
            document.getElementById(
                'payment-edit-config'
            );

        const hasOriginalProof =
            config?.dataset.hasCurrentProof ===
            '1';

        const proofMeta =
            document.getElementById(
                'payment-proof-meta'
            );

        const proofPreview =
            document.getElementById(
                'payment-proof-preview'
            );

        const proofPreviewImage =
            document.getElementById(
                'payment-proof-preview-image'
            );

        const proofIconWrapper =
            document.getElementById(
                'payment-proof-icon-wrapper'
            );

        const proofIcon =
            document.getElementById(
                'payment-proof-icon'
            );

        const proofName =
            document.getElementById(
                'payment-proof-name'
            );

        const proofSize =
            document.getElementById(
                'payment-proof-size'
            );

        const proofRemove =
            document.getElementById(
                'payment-proof-remove'
            );

        const proofClientError =
            document.getElementById(
                'proof_client_error'
            );

        const referenceRequired =
            document.getElementById(
                'reference-required-indicator'
            );

        const proofRequired =
            document.getElementById(
                'proof-required-indicator'
            );

        const documentRequired =
            document.getElementById(
                'document-date-required-indicator'
            );

        const notes =
            document.getElementById(
                'notes'
            );

        const notesCounter =
            document.getElementById(
                'notes_counter'
            );

        const submitButton =
            document.getElementById(
                'payment-submit'
            );


        const methodsRequiringSupport =
            new Set([
                'bank_transfer',
                'deposit',
                'card',
            ]);


        let proofPreviewUrl =
            null;


        function hasCurrentProof() {
            return (
                hasOriginalProof &&
                removeProofInput?.value !== '1'
            );
        }


        function hasNewProof() {
            return (
                proofInput?.files?.length ?? 0
            ) > 0;
        }


        function updateRequirements() {
            const method =
                methodSelect?.value ?? '';

            const requiresSupport =
                methodsRequiringSupport.has(
                    method
                );

            const willHaveProof =
                hasCurrentProof() ||
                hasNewProof();

            if (referenceInput) {
                referenceInput.required =
                    requiresSupport;
            }

            if (referenceRequired) {
                referenceRequired.hidden = !requiresSupport;
            }

            if (proofInput) {
                proofInput.required =
                    requiresSupport &&
                    !willHaveProof;
            }

            if (proofRequired) {
                proofRequired.hidden = !requiresSupport;
            }

            if (documentDateInput) {
                documentDateInput.required =
                    requiresSupport ||
                    willHaveProof;
            }

            if (documentRequired) {
                documentRequired.hidden = !(
                    requiresSupport ||
                    willHaveProof
                );
            }

            if (referenceHelp) {
                referenceHelp.textContent =
                    requiresSupport ?
                    'Obligatoria para el método seleccionado.' :
                    'Opcional para pagos en efectivo.';
            }
        }


        methodSelect?.addEventListener(
            'change',
            updateRequirements
        );


        currentProofRemove?.addEventListener(
            'click',
            () => {
                if (removeProofInput) {
                    removeProofInput.value =
                        '1';
                }

                if (currentProof) {
                    currentProof.hidden =
                        true;
                }

                if (currentProofRestore) {
                    currentProofRestore.hidden =
                        false;
                }

                updateRequirements();
            }
        );


        currentProofRestore?.addEventListener(
            'click',
            () => {
                if (removeProofInput) {
                    removeProofInput.value =
                        '0';
                }

                if (currentProof) {
                    currentProof.hidden =
                        false;
                }

                currentProofRestore.hidden =
                    true;

                updateRequirements();
            }
        );


        const maximumProofSize =
            5 * 1024 * 1024;

        const allowedExtensions =
            new Set([
                'jpg',
                'jpeg',
                'png',
                'webp',
                'pdf',
            ]);

        const allowedMimeTypes =
            new Set([
                'image/jpeg',
                'image/png',
                'image/webp',
                'application/pdf',
            ]);


        function getExtension(filename) {
            const pieces =
                filename
                .toLowerCase()
                .split('.');

            return pieces.length > 1 ?
                pieces.pop() ?? '' :
                '';
        }


        function hideProofError() {
            if (!proofClientError) {
                return;
            }

            proofClientError.textContent =
                '';

            proofClientError.hidden =
                true;
        }


        function showProofError(message) {
            if (!proofClientError) {
                return;
            }

            proofClientError.textContent =
                message;

            proofClientError.hidden =
                false;
        }


        function clearNewProof() {
            if (!proofInput) {
                return;
            }

            proofInput.value =
                '';

            if (proofPreviewUrl) {
                URL.revokeObjectURL(
                    proofPreviewUrl
                );

                proofPreviewUrl =
                    null;
            }

            if (proofPreviewImage) {
                proofPreviewImage.src =
                    '';
            }

            if (proofPreview) {
                proofPreview.hidden =
                    true;
            }

            if (proofIconWrapper) {
                proofIconWrapper.hidden =
                    false;
            }

            if (proofMeta) {
                proofMeta.hidden =
                    true;
            }

            if (proofName) {
                proofName.textContent =
                    '';
            }

            if (proofSize) {
                proofSize.textContent =
                    '';
            }

            hideProofError();

            updateRequirements();
        }


        proofInput?.addEventListener(
            'change',
            () => {
                hideProofError();

                const file =
                    proofInput.files?.[0];

                if (!file) {
                    clearNewProof();
                    return;
                }

                const extension =
                    getExtension(file.name);

                if (
                    !allowedExtensions.has(
                        extension
                    )
                ) {
                    clearNewProof();

                    showProofError(
                        'El comprobante debe ser JPG, JPEG, PNG, WEBP o PDF.'
                    );

                    return;
                }

                if (
                    file.type &&
                    !allowedMimeTypes.has(
                        file.type
                    )
                ) {
                    clearNewProof();

                    showProofError(
                        'El tipo de archivo seleccionado no está permitido.'
                    );

                    return;
                }

                if (
                    file.size >
                    maximumProofSize
                ) {
                    clearNewProof();

                    showProofError(
                        'El comprobante no puede superar los 5 MB.'
                    );

                    return;
                }

                if (proofPreviewUrl) {
                    URL.revokeObjectURL(
                        proofPreviewUrl
                    );

                    proofPreviewUrl =
                        null;
                }

                const isImage =
                    file.type.startsWith(
                        'image/'
                    );

                if (
                    isImage &&
                    proofPreview &&
                    proofPreviewImage
                ) {
                    proofPreviewUrl =
                        URL.createObjectURL(
                            file
                        );

                    proofPreviewImage.src =
                        proofPreviewUrl;

                    proofPreview.hidden =
                        false;

                    if (proofIconWrapper) {
                        proofIconWrapper.hidden =
                            true;
                    }
                } else {
                    if (proofPreview) {
                        proofPreview.hidden =
                            true;
                    }

                    if (proofIconWrapper) {
                        proofIconWrapper.hidden =
                            false;
                    }

                    if (proofIcon) {
                        proofIcon.className =
                            extension === 'pdf' ?
                            'ph ph-file-pdf' :
                            'ph ph-file';
                    }
                }

                if (proofName) {
                    proofName.textContent =
                        file.name;
                }

                if (proofSize) {
                    proofSize.textContent =
                        `${(
                        file.size
                        / 1024
                        / 1024
                    ).toFixed(2)} MB`;
                }

                if (proofMeta) {
                    proofMeta.hidden =
                        false;
                }

                updateRequirements();
            }
        );


        proofRemove?.addEventListener(
            'click',
            clearNewProof
        );


        function updateNotesCounter() {
            if (
                !notes ||
                !notesCounter
            ) {
                return;
            }

            notesCounter.textContent =
                `${notes.value.length} / 1000`;
        }


        notes?.addEventListener(
            'input',
            updateNotesCounter
        );


        form?.addEventListener(
            'submit',
            () => {
                if (!submitButton) {
                    return;
                }

                submitButton.disabled =
                    true;

                const icon =
                    submitButton.querySelector(
                        'i'
                    );

                const label =
                    submitButton.querySelector(
                        'span'
                    );

                if (icon) {
                    icon.className =
                        'ph ph-circle-notch';
                }

                if (label) {
                    label.textContent =
                        'Guardando...';
                }
            }
        );


        updateRequirements();
        updateNotesCounter();
    });
</script>
@endsection