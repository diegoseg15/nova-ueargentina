@extends('layouts.app')

@section('content')
<section class="page-shell payments-page">

    <div class="payments-shell">

        {{-- =====================================================
             HEADER
             ===================================================== --}}

        <header class="payments-hero">
            <div class="payments-hero__content">
                <span>Gestión financiera</span>

                <h1>Registrar pago</h1>

                <p>
                    Registra una transacción y su documentación de respaldo.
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


        {{-- =====================================================
             SESSION ERROR
             ===================================================== --}}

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


        {{-- =====================================================
             VALIDATION SUMMARY
             ===================================================== --}}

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
                    Hay campos que necesitan tu atención antes
                    de registrar la transacción.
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


        {{-- =====================================================
             FORM
             ===================================================== --}}

        <form
            id="payment-create-form"
            method="POST"
            action="{{ route('payments.store') }}"
            enctype="multipart/form-data"
            class="payment-form">
            @csrf

            {{-- Protección contra registros duplicados --}}
            <input
                type="hidden"
                name="request_uuid"
                value="{{ old('request_uuid', $requestUuid) }}">


            <section class="payment-form-card">

                {{-- =================================================
                     1. STUDENT AND CONCEPT
                     ================================================= --}}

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
                                Identifica a quién corresponde el pago
                                y el motivo de la transacción.
                            </p>
                        </div>
                    </header>


                    <div class="payment-form-grid">

                        {{-- Student --}}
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
                                required
                                aria-required="true"
                                @error('moodle_student_id')
                                aria-invalid="true"
                                aria-describedby="moodle_student_id_error"
                                @enderror>
                                <option value="">
                                    Selecciona un estudiante
                                </option>

                                @foreach ($studentOptions as $studentId => $studentLabel)
                                <option
                                    value="{{ $studentId }}"
                                    @selected(
                                    (string) old('moodle_student_id')===(string) $studentId
                                    )>
                                    {{ $studentLabel }}
                                </option>
                                @endforeach
                            </select>

                            @error('moodle_student_id')
                            <small
                                id="moodle_student_id_error"
                                class="field-error">
                                {{ $message }}
                            </small>
                            @enderror
                        </div>


                        {{-- Concept --}}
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
                                required
                                aria-required="true"
                                @error('payment_concept_id')
                                aria-invalid="true"
                                aria-describedby="payment_concept_id_error"
                                @enderror>
                                <option value="">
                                    Selecciona un concepto
                                </option>

                                @foreach ($conceptOptions as $conceptId => $conceptLabel)
                                <option
                                    value="{{ $conceptId }}"
                                    @selected(
                                    (string) old('payment_concept_id')===(string) $conceptId
                                    )>
                                    {{ $conceptLabel }}
                                </option>
                                @endforeach
                            </select>

                            @error('payment_concept_id')
                            <small
                                id="payment_concept_id_error"
                                class="field-error">
                                {{ $message }}
                            </small>
                            @enderror
                        </div>


                        {{-- Amount --}}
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
                                    placeholder="0.00"
                                    value="{{ old('amount') }}"
                                    required
                                    aria-required="true"
                                    @error('amount')
                                    aria-invalid="true"
                                    aria-describedby="amount_error"
                                    @enderror>
                            </div>

                            <small class="payment-field-help">
                                Valor registrado en dólares estadounidenses.
                            </small>

                            @error('amount')
                            <small
                                id="amount_error"
                                class="field-error">
                                {{ $message }}
                            </small>
                            @enderror
                        </div>

                    </div>

                </div>


                {{-- =================================================
                     2. TRANSACTION DATA
                     ================================================= --}}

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
                                Registra cuándo y cómo se realizó el pago.
                            </p>
                        </div>
                    </header>


                    <div class="payment-form-grid">

                        {{-- Payment date --}}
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
                                    now()->toDateString()
                                ) }}"
                                required
                                aria-required="true"
                                @error('payment_date')
                                aria-invalid="true"
                                aria-describedby="payment_date_error"
                                @enderror>

                            @error('payment_date')
                            <small
                                id="payment_date_error"
                                class="field-error">
                                {{ $message }}
                            </small>
                            @enderror
                        </div>


                        {{-- Payment method --}}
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
                                required
                                aria-required="true"
                                aria-describedby="payment_method_help"
                                @error('payment_method')
                                aria-invalid="true"
                                @enderror>
                                <option value="">
                                    Selecciona un método
                                </option>

                                @foreach ($paymentMethodOptions as $methodValue => $methodLabel)
                                <option
                                    value="{{ $methodValue }}"
                                    @selected(
                                    old('payment_method')===$methodValue
                                    )>
                                    {{ $methodLabel }}
                                </option>
                                @endforeach
                            </select>

                            <small
                                id="payment_method_help"
                                class="payment-field-help">
                                Algunos métodos requieren comprobante
                                y referencia.
                            </small>

                            @error('payment_method')
                            <small class="field-error">
                                {{ $message }}
                            </small>
                            @enderror
                        </div>


                        {{-- Reference --}}
                        <div class="student-entry-field">
                            <label for="reference_number">
                                Referencia

                                <span
                                    id="reference-required-indicator"
                                    class="payment-required-indicator"
                                    aria-hidden="true"
                                    hidden>
                                    *
                                </span>
                            </label>

                            <input
                                id="reference_number"
                                name="reference_number"
                                type="text"
                                maxlength="120"
                                value="{{ old('reference_number') }}"
                                placeholder="Ej. número de transferencia"
                                autocomplete="off"
                                aria-describedby="reference_help"
                                @error('reference_number')
                                aria-invalid="true"
                                @enderror>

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


                        {{-- Document date --}}
                        <div class="student-entry-field">
                            <label for="document_date">
                                Fecha del documento

                                <span
                                    id="document-date-required-indicator"
                                    class="payment-required-indicator"
                                    aria-hidden="true"
                                    hidden>
                                    *
                                </span>
                            </label>

                            <input
                                id="document_date"
                                name="document_date"
                                type="date"
                                max="{{ now()->toDateString() }}"
                                value="{{ old('document_date') }}"
                                aria-describedby="document_date_help"
                                @error('document_date')
                                aria-invalid="true"
                                @enderror>

                            <small
                                id="document_date_help"
                                class="payment-field-help">
                                Fecha que consta en el comprobante
                                o documento de respaldo.
                            </small>

                            @error('document_date')
                            <small class="field-error">
                                {{ $message }}
                            </small>
                            @enderror
                        </div>

                    </div>

                </div>


                {{-- =================================================
                     3. DOCUMENTATION
                     ================================================= --}}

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
                                Adjunta la evidencia de la transacción
                                cuando corresponda.
                            </p>
                        </div>
                    </header>


                    <div class="payment-form-grid">

                        {{-- Proof --}}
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
                                    aria-hidden="true"
                                    hidden>
                                    *
                                </span>
                            </label>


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
                                        Adjuntar comprobante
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
                                accept=".jpg,.jpeg,.png,.webp,.pdf,image/jpeg,image/png,image/webp,application/pdf"
                                aria-describedby="proof_help proof_client_error">


                            {{-- Selected file --}}
                            <div
                                id="payment-proof-meta"
                                class="payment-upload-file"
                                hidden>
                                {{-- Preview de imágenes --}}
                                <div
                                    id="payment-proof-preview"
                                    class="payment-upload-file__preview"
                                    hidden>
                                    <img
                                        id="payment-proof-preview-image"
                                        src=""
                                        alt="Vista previa del comprobante">
                                </div>


                                {{-- Icono para PDF / archivos --}}
                                <div
                                    id="payment-proof-icon-wrapper"
                                    class="payment-upload-file__icon">
                                    <i
                                        id="payment-proof-icon"
                                        class="ph ph-file"
                                        aria-hidden="true"></i>
                                </div>


                                <div class="payment-upload-file__info">
                                    <strong id="payment-proof-name"></strong>

                                    <small id="payment-proof-size"></small>
                                </div>


                                <button
                                    id="payment-proof-remove"
                                    type="button"
                                    aria-label="Quitar comprobante seleccionado"
                                    title="Quitar archivo">
                                    <i class="ph ph-x"></i>
                                </button>
                            </div>


                            <small
                                id="proof_help"
                                class="payment-field-help">
                                Obligatorio para transferencias,
                                depósitos y pagos con tarjeta.
                            </small>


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
                        </div>


                        {{-- Notes --}}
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
                                placeholder="Información adicional relevante sobre el pago..."
                                aria-describedby="notes_counter"
                                @error('notes')
                                aria-invalid="true"
                                @enderror>{{ old('notes') }}</textarea>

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


            {{-- =================================================
                 ACTIONS
                 ================================================= --}}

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
                    <i class="ph ph-check"></i>

                    <span>
                        Registrar pago
                    </span>
                </button>

            </footer>

        </form>

    </div>

</section>


{{-- =========================================================
     FORM CONFIGURATION

     Se mantiene fuera del bloque JavaScript para evitar el error
     de VS Code/Intelephense:
     "Decorators are not valid here".
     ========================================================= --}}

<div
    id="payment-form-config"
    data-concept-amounts='@json($conceptAmounts)'
    hidden></div>

{{-- =========================================================
     FORM BEHAVIOUR
     ========================================================= --}}

<script>
    document.addEventListener('DOMContentLoaded', () => {

        /*
         * =====================================================
         * CONFIGURATION
         * =====================================================
         */

        const configElement = document.getElementById(
            'payment-form-config'
        );

        let conceptAmounts = {};

        try {
            conceptAmounts = JSON.parse(
                configElement?.dataset.conceptAmounts ?? '{}'
            );
        } catch (error) {
            console.error(
                'No fue posible cargar los valores de los conceptos.',
                error
            );

            conceptAmounts = {};
        }


        /*
         * =====================================================
         * ELEMENTS
         * =====================================================
         */

        const form = document.getElementById(
            'payment-create-form'
        );

        const conceptSelect = document.getElementById(
            'payment_concept_id'
        );

        const amountInput = document.getElementById(
            'amount'
        );

        const methodSelect = document.getElementById(
            'payment_method'
        );

        const referenceInput = document.getElementById(
            'reference_number'
        );

        const referenceHelp = document.getElementById(
            'reference_help'
        );

        const documentDateInput = document.getElementById(
            'document_date'
        );

        const proofInput = document.getElementById(
            'proof'
        );

        const proofMeta = document.getElementById(
            'payment-proof-meta'
        );

        const proofIcon = document.getElementById(
            'payment-proof-icon'
        );

        const proofIconWrapper = document.getElementById(
            'payment-proof-icon-wrapper'
        );

        const proofPreview = document.getElementById(
            'payment-proof-preview'
        );

        const proofPreviewImage = document.getElementById(
            'payment-proof-preview-image'
        );

        let proofPreviewUrl = null;

        const proofName = document.getElementById(
            'payment-proof-name'
        );

        const proofSize = document.getElementById(
            'payment-proof-size'
        );

        const proofRemove = document.getElementById(
            'payment-proof-remove'
        );

        const proofClientError = document.getElementById(
            'proof_client_error'
        );

        const referenceRequired = document.getElementById(
            'reference-required-indicator'
        );

        const proofRequired = document.getElementById(
            'proof-required-indicator'
        );

        const documentRequired = document.getElementById(
            'document-date-required-indicator'
        );

        const notes = document.getElementById(
            'notes'
        );

        const notesCounter = document.getElementById(
            'notes_counter'
        );

        const submitButton = document.getElementById(
            'payment-submit'
        );


        /*
         * =====================================================
         * PAYMENT METHOD RULES
         * =====================================================
         */

        const methodsRequiringSupport = new Set([
            'bank_transfer',
            'deposit',
            'card',
        ]);


        /*
         * =====================================================
         * DEFAULT AMOUNT
         * =====================================================
         *
         * El valor predeterminado del concepto solo se coloca
         * automáticamente mientras el usuario no haya modificado
         * manualmente el campo.
         */

        let amountWasEdited =
            amountInput?.value.trim() !== '';


        amountInput?.addEventListener(
            'input',
            () => {
                amountWasEdited = true;
            }
        );


        function applyConceptDefaultAmount() {
            if (
                !conceptSelect ||
                !amountInput ||
                amountWasEdited
            ) {
                return;
            }

            const conceptId =
                conceptSelect.value;

            if (!conceptId) {
                return;
            }

            const defaultAmount =
                conceptAmounts[conceptId];

            if (
                defaultAmount === null ||
                defaultAmount === undefined ||
                defaultAmount === ''
            ) {
                return;
            }

            const numericAmount =
                Number(defaultAmount);

            if (!Number.isFinite(numericAmount)) {
                return;
            }

            amountInput.value =
                numericAmount.toFixed(2);
        }


        conceptSelect?.addEventListener(
            'change',
            applyConceptDefaultAmount
        );


        /*
         * =====================================================
         * DYNAMIC REQUIREMENTS
         * =====================================================
         */

        function updatePaymentRequirements() {
            const method =
                methodSelect?.value ?? '';

            const requiresSupport =
                methodsRequiringSupport.has(method);

            const hasProof =
                (proofInput?.files?.length ?? 0) > 0;


            /*
             * Reference.
             */
            if (referenceInput) {
                referenceInput.required =
                    requiresSupport;

                referenceInput.setAttribute(
                    'aria-required',
                    requiresSupport ?
                    'true' :
                    'false'
                );
            }

            if (referenceRequired) {
                referenceRequired.hidden = !requiresSupport;
            }


            /*
             * Proof.
             */
            if (proofInput) {
                proofInput.required =
                    requiresSupport;

                proofInput.setAttribute(
                    'aria-required',
                    requiresSupport ?
                    'true' :
                    'false'
                );
            }

            if (proofRequired) {
                proofRequired.hidden = !requiresSupport;
            }


            /*
             * Document date.
             *
             * También es obligatoria si el usuario adjunta
             * voluntariamente un comprobante.
             */
            const requiresDocumentDate =
                requiresSupport || hasProof;

            if (documentDateInput) {
                documentDateInput.required =
                    requiresDocumentDate;

                documentDateInput.setAttribute(
                    'aria-required',
                    requiresDocumentDate ?
                    'true' :
                    'false'
                );
            }

            if (documentRequired) {
                documentRequired.hidden = !requiresDocumentDate;
            }


            /*
             * Contextual help.
             */
            if (referenceHelp) {
                referenceHelp.textContent =
                    requiresSupport ?
                    'Obligatoria para el método de pago seleccionado.' :
                    'Opcional para pagos en efectivo.';
            }
        }


        methodSelect?.addEventListener(
            'change',
            updatePaymentRequirements
        );


        /*
         * =====================================================
         * PROOF VALIDATION
         * =====================================================
         */

        const maximumProofSize =
            5 * 1024 * 1024;

        const allowedProofExtensions =
            new Set([
                'jpg',
                'jpeg',
                'png',
                'webp',
                'pdf',
            ]);

        const allowedProofMimeTypes =
            new Set([
                'image/jpeg',
                'image/png',
                'image/webp',
                'application/pdf',
            ]);


        function hideProofError() {
            if (!proofClientError) {
                return;
            }

            proofClientError.textContent = '';
            proofClientError.hidden = true;
        }


        function showProofError(message) {
            if (!proofClientError) {
                return;
            }

            proofClientError.textContent =
                message;

            proofClientError.hidden = false;
        }


        function clearProof() {
            if (!proofInput) {
                return;
            }

            proofInput.value = '';

            /*
             * Liberar la URL temporal creada por el navegador.
             */
            if (proofPreviewUrl) {
                URL.revokeObjectURL(
                    proofPreviewUrl
                );

                proofPreviewUrl = null;
            }

            if (proofPreviewImage) {
                proofPreviewImage.src = '';
            }

            if (proofPreview) {
                proofPreview.hidden = true;
            }

            if (proofIconWrapper) {
                proofIconWrapper.hidden = false;
            }

            if (proofMeta) {
                proofMeta.hidden = true;
            }

            if (proofName) {
                proofName.textContent = '';
            }

            if (proofSize) {
                proofSize.textContent = '';
            }

            if (proofIcon) {
                proofIcon.className =
                    'ph ph-file';
            }

            hideProofError();

            updatePaymentRequirements();
        }


        function getFileExtension(filename) {
            const pieces =
                filename
                .toLowerCase()
                .split('.');

            if (pieces.length < 2) {
                return '';
            }

            return pieces.pop() ?? '';
        }


        proofInput?.addEventListener(
            'change',
            () => {
                hideProofError();

                const file =
                    proofInput.files?.[0];

                if (!file) {
                    clearProof();
                    return;
                }

                const extension =
                    getFileExtension(file.name);

                /*
                 * Validación de UX.
                 *
                 * La validación real y autoritativa continúa
                 * ocurriendo en StorePaymentRequest.
                 */
                if (
                    !allowedProofExtensions.has(extension)
                ) {
                    clearProof();

                    showProofError(
                        'El comprobante debe ser JPG, JPEG, PNG, WEBP o PDF.'
                    );

                    return;
                }

                /*
                 * Algunos navegadores pueden devolver file.type vacío.
                 * En ese caso no bloqueamos el archivo aquí:
                 * el servidor realizará la validación definitiva.
                 */
                if (
                    file.type &&
                    !allowedProofMimeTypes.has(file.type)
                ) {
                    clearProof();

                    showProofError(
                        'El tipo de archivo seleccionado no está permitido.'
                    );

                    return;
                }

                if (file.size > maximumProofSize) {
                    clearProof();

                    showProofError(
                        'El comprobante no puede superar los 5 MB.'
                    );

                    return;
                }

                /*
                 * Vista previa local.
                 */
                if (proofPreviewUrl) {
                    URL.revokeObjectURL(
                        proofPreviewUrl
                    );

                    proofPreviewUrl = null;
                }

                const isImage =
                    file.type.startsWith('image/');

                if (
                    isImage &&
                    proofPreview &&
                    proofPreviewImage
                ) {
                    proofPreviewUrl =
                        URL.createObjectURL(file);

                    proofPreviewImage.src =
                        proofPreviewUrl;

                    proofPreview.hidden = false;

                    if (proofIconWrapper) {
                        proofIconWrapper.hidden = true;
                    }
                } else {
                    if (proofPreview) {
                        proofPreview.hidden = true;
                    }

                    if (proofPreviewImage) {
                        proofPreviewImage.src = '';
                    }

                    if (proofIconWrapper) {
                        proofIconWrapper.hidden = false;
                    }
                }

                /*
                 * Selected file information.
                 */
                if (proofName) {
                    proofName.textContent =
                        file.name;
                }

                if (proofSize) {
                    const sizeInMb =
                        file.size /
                        1024 /
                        1024;

                    proofSize.textContent =
                        `${sizeInMb.toFixed(2)} MB`;
                }

                if (proofIcon) {
                    proofIcon.className =
                        extension === 'pdf' ?
                        'ph ph-file-pdf' :
                        'ph ph-image';
                }

                if (proofMeta) {
                    proofMeta.hidden = false;
                }

                updatePaymentRequirements();
            }
        );


        proofRemove?.addEventListener(
            'click',
            () => {
                clearProof();

                proofInput?.focus();
            }
        );


        /*
         * =====================================================
         * NOTES COUNTER
         * =====================================================
         */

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


        /*
         * =====================================================
         * SUBMIT
         * =====================================================
         *
         * Esta protección mejora la UX frente al doble clic.
         *
         * La protección real contra registros duplicados
         * continúa siendo request_uuid + restricción UNIQUE
         * en la base de datos.
         */

        form?.addEventListener(
            'submit',
            () => {
                if (!submitButton) {
                    return;
                }

                submitButton.disabled = true;
                submitButton.setAttribute(
                    'aria-disabled',
                    'true'
                );

                const icon =
                    submitButton.querySelector('i');

                const label =
                    submitButton.querySelector('span');

                if (icon) {
                    icon.className =
                        'ph ph-circle-notch';
                }

                if (label) {
                    label.textContent =
                        'Registrando...';
                }
            }
        );


        /*
         * =====================================================
         * INITIAL STATE
         * =====================================================
         */

        applyConceptDefaultAmount();
        updatePaymentRequirements();
        updateNotesCounter();
    });
</script>
@endsection