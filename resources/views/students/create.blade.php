@extends('layouts.app')

@section('title', 'Nuevo ingreso | NOVA')

@section('page-title', 'Nuevo ingreso')

@section('page-description')
Registra un estudiante y matricúlalo automáticamente en la ruta académica configurada.
@endsection

@section('content')
@if (session('error'))
<div class="students-alert students-alert--error">
    {{ session('error') }}
</div>
@endif

@if ($apiError)
<div class="students-alert students-alert--error">
    {{ $apiError }}
</div>
@endif

@if ($errors->any())
<div class="students-alert students-alert--error">
    Revisa los campos del formulario.
</div>
@endif

<section class="student-entry-page">
    @if (! $entryRoute)
    <article class="student-entry-empty">
        <div class="student-entry-empty__icon">
            <i class="ph-bold ph-path"></i>
        </div>

        <strong>No hay ruta de ingreso configurada</strong>

        <span>
            Primero configura una ruta activa en Configuración > Rutas de ingreso.
        </span>
    </article>
    @else
    <div class="student-entry-card">
        <aside class="student-entry-side">
            <div class="student-entry-side__title">
                <h2>Crear estudiante</h2>

                <p>
                    El estudiante se matriculará automáticamente según la ruta académica activa.
                </p>
            </div>

            <div class="student-entry-steps">
                @foreach ($studentEntrySteps as $index => $step)
                <x-student-entry.step
                    :index="$index"
                    :label="$step['label']"
                    :active="$index === 0" />
                @endforeach
            </div>
        </aside>

        <form
            method="POST"
            action="{{ route('students.store') }}"
            class="student-entry-form"
            enctype="multipart/form-data"
            data-student-entry-form>
            @csrf

            <header class="student-entry-form__header">
                <div>
                    <span>Registro académico</span>

                    <h3 data-step-title>{{ $studentEntrySteps[0]['title'] }}</h3>

                    <p data-step-description>
                        {{ $studentEntrySteps[0]['description'] }}
                    </p>
                </div>
            </header>

            <x-student-entry.section
                :index="0"
                :title="$studentEntrySteps[0]['title']"
                :description="$studentEntrySteps[0]['section_description']">
                <x-form.select
                    name="student_entry_route_id"
                    id="student_entry_route_id"
                    label="Ruta académica asignada"
                    :options="$entryRouteOptions"
                    :selected="old('student_entry_route_id', $entryRoute?->id)"
                    placeholder="Selecciona una ruta académica"
                    required
                    wide />

                <x-form.select
                    name="country_code"
                    label="País"
                    :options="$countryOptions"
                    :selected="$defaultCountry"
                    required />

                <x-form.input
                    name="idnumber"
                    label="Cédula / identificación"
                    placeholder="Ej. 1800000000"
                    required />

                <x-form.input
                    id="username_preview"
                    label="Usuario generado"
                    readonly
                    placeholder="Se genera automáticamente" />

                <x-form.input
                    name="firstname"
                    label="Nombres"
                    placeholder="Nombres del estudiante"
                    required />

                <x-form.input
                    name="lastname"
                    label="Apellidos"
                    placeholder="Apellidos del estudiante"
                    required />
            </x-student-entry.section>

            <x-student-entry.section
                :index="1"
                :title="$studentEntrySteps[1]['title']"
                :description="$studentEntrySteps[1]['section_description']"
                hidden>
                <x-form.input
                    name="personal_phone"
                    label="Teléfono personal"
                    placeholder="Ej. 0999999999"
                    required />

                <x-form.input
                    name="family_phone"
                    label="Teléfono de familiar"
                    placeholder="Contacto de emergencia"
                    required />
            </x-student-entry.section>

            <x-student-entry.section
                :index="2"
                :title="$studentEntrySteps[2]['title']"
                :description="$studentEntrySteps[2]['section_description']"
                hidden>
                <x-form.select
                    name="birth_country_code"
                    id="birth_country_code"
                    label="País de nacimiento"
                    :options="$countryOptions"
                    :selected="$defaultCountry"
                    required
                    data-location-country="birth" />

                <x-form.select
                    name="birth_province_code"
                    id="birth_province_code"
                    label="Provincia de nacimiento"
                    :options="[]"
                    placeholder="Selecciona una provincia"
                    data-location-prefix="birth"
                    data-location-role="province"
                    data-selected="{{ old('birth_province_code') }}" />

                <x-form.select
                    name="birth_canton_code"
                    id="birth_canton_code"
                    label="Cantón de nacimiento"
                    :options="[]"
                    placeholder="Selecciona un cantón"
                    data-location-prefix="birth"
                    data-location-role="canton"
                    data-selected="{{ old('birth_canton_code') }}" />

                <x-form.select
                    name="birth_city_code"
                    id="birth_city_code"
                    label="Ciudad de nacimiento"
                    :options="[]"
                    placeholder="Selecciona una ciudad"
                    data-location-prefix="birth"
                    data-location-role="city"
                    data-selected="{{ old('birth_city_code') }}" />

                <div class="student-entry-field student-entry-field--wide student-entry-location-note" data-location-note="birth">
                    <small class="field-help">
                        Cantón y ciudad están vinculados. Si seleccionas un cantón, la ciudad se actualizará automáticamente; si seleccionas una ciudad, el cantón también cambiará.
                    </small>
                </div>

                <x-form.input
                    name="birth_province"
                    id="birth_province"
                    label="Provincia / estado de nacimiento"
                    placeholder="Ej. Madrid, Florida, Antioquia"
                    data-location-foreign="birth" />

                <x-form.input
                    name="birth_city"
                    id="birth_city"
                    label="Ciudad de nacimiento"
                    placeholder="Ej. Madrid, Miami, Medellín"
                    data-location-foreign="birth" />

                <x-form.input
                    name="birth_date"
                    label="Fecha de nacimiento"
                    type="date"
                    max="{{ now()->toDateString() }}"
                    required />

                <x-form.input
                    id="age_preview"
                    label="Edad"
                    readonly
                    placeholder="Se calcula automáticamente" />
            </x-student-entry.section>

            <x-student-entry.section
                :index="3"
                :title="$studentEntrySteps[3]['title']"
                :description="$studentEntrySteps[3]['section_description']"
                hidden>
                <x-form.select
                    name="residence_country_code"
                    id="residence_country_code"
                    label="País de residencia"
                    :options="$countryOptions"
                    :selected="$defaultCountry"
                    required
                    data-location-country="residence" />

                <x-form.select
                    name="residence_province_code"
                    id="residence_province_code"
                    label="Provincia de residencia"
                    :options="[]"
                    placeholder="Selecciona una provincia"
                    data-location-prefix="residence"
                    data-location-role="province"
                    data-selected="{{ old('residence_province_code') }}" />

                <x-form.select
                    name="residence_canton_code"
                    id="residence_canton_code"
                    label="Cantón de residencia"
                    :options="[]"
                    placeholder="Selecciona un cantón"
                    data-location-prefix="residence"
                    data-location-role="canton"
                    data-selected="{{ old('residence_canton_code') }}" />

                <x-form.select
                    name="residence_city_code"
                    id="residence_city_code"
                    label="Ciudad de residencia"
                    :options="[]"
                    placeholder="Selecciona una ciudad"
                    data-location-prefix="residence"
                    data-location-role="city"
                    data-selected="{{ old('residence_city_code') }}" />

                <div class="student-entry-field student-entry-field--wide student-entry-location-note" data-location-note="residence">
                    <small class="field-help">
                        Cantón y ciudad están vinculados. Si seleccionas un cantón, la ciudad se actualizará automáticamente; si seleccionas una ciudad, el cantón también cambiará.
                    </small>
                </div>

                <x-form.input
                    name="residence_province"
                    id="residence_province"
                    label="Provincia / estado de residencia"
                    placeholder="Ej. Madrid, Florida, Antioquia"
                    data-location-foreign="residence" />

                <x-form.input
                    name="residence_city"
                    id="residence_city"
                    label="Ciudad de residencia"
                    placeholder="Ej. Madrid, Miami, Medellín"
                    data-location-foreign="residence" />
            </x-student-entry.section>

            <x-student-entry.section
                :index="4"
                :title="$studentEntrySteps[4]['title']"
                :description="$studentEntrySteps[4]['section_description']"
                hidden>
                <x-form.select
                    name="occupation"
                    label="Ocupación"
                    :options="$occupationOptions"
                    placeholder="Selecciona una ocupación"
                    required />

                <x-form.input
                    name="occupation_other"
                    id="occupation_other"
                    label="Otra ocupación"
                    placeholder="Especifica la ocupación"
                    wrapper-class="student-entry-field" />

                <x-form.file
                    name="photo"
                    label="Foto del estudiante"
                    title="Subir foto opcional"
                    :description="$photoDescription"
                    :accept="$photoAccept"
                    wide />
            </x-student-entry.section>

            <footer class="student-entry-actions">
                <button type="button" class="students-secondary-button" data-prev-step>
                    Anterior
                </button>

                <div class="student-entry-actions__note">
                    <strong data-step-counter>Paso 1 de {{ count($studentEntrySteps) }}</strong>
                    <span data-step-hint>{{ $studentEntrySteps[0]['hint'] }}</span>
                </div>

                <button type="button" class="students-primary-button" data-next-step>
                    Siguiente
                    <i class="ph-bold ph-arrow-right"></i>
                </button>

                <button type="submit" class="students-primary-button is-hidden" data-submit-step>
                    <i class="ph-bold ph-user-plus"></i>
                    Crear y matricular
                </button>
            </footer>
        </form>
    </div>
    @endif
</section>
@endsection

@push('scripts')
@php
$studentEntryConfig = base64_encode(json_encode([
'countryPrefixes' => $countryPrefixes,
'occupationOtherValue' => $occupationOtherValue,
'steps' => $studentEntrySteps,
'ecuadorCountryCode' => $ecuadorCountryCode,
'ecuadorProvincesUrl' => $ecuadorProvincesUrl,
'ecuadorCantonsUrl' => $ecuadorCantonsUrl,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
@endphp

<div
    id="student-entry-config"
    data-config="{{ $studentEntryConfig }}"
    hidden></div>

<script>
    (() => {
        const configElement = document.getElementById('student-entry-config');

        function decodeConfig(encodedConfig) {
            const bytes = Uint8Array.from(atob(encodedConfig), (char) => char.charCodeAt(0));

            return new TextDecoder().decode(bytes);
        }

        let config = {};

        try {
            const encodedConfig = configElement?.dataset.config || '';
            const decodedConfig = encodedConfig ? decodeConfig(encodedConfig) : '{}';

            config = JSON.parse(decodedConfig);
        } catch (error) {
            console.error('No se pudo leer la configuración del formulario:', error);
            config = {};
        }

        const countryPrefixes = config.countryPrefixes || {
            ECU: 'ecu',
        };

        const occupationOtherValue = config.occupationOtherValue || 'otro';
        const stepMeta = config.steps || [];

        const ecuadorCountryCode = config.ecuadorCountryCode || 'ECU';
        const ecuadorProvincesUrl = config.ecuadorProvincesUrl || '';
        const ecuadorCantonsUrl = config.ecuadorCantonsUrl || '';

        let ecuadorProvinces = [];
        const ecuadorCantonsByProvince = {};

        const form = document.querySelector('[data-student-entry-form]');
        const sections = Array.from(document.querySelectorAll('[data-entry-section]'));
        const indicators = Array.from(document.querySelectorAll('[data-step-indicator]'));
        const prevButton = document.querySelector('[data-prev-step]');
        const nextButton = document.querySelector('[data-next-step]');
        const submitButton = document.querySelector('[data-submit-step]');
        const stepTitle = document.querySelector('[data-step-title]');
        const stepDescription = document.querySelector('[data-step-description]');
        const stepCounter = document.querySelector('[data-step-counter]');
        const stepHint = document.querySelector('[data-step-hint]');

        const countrySelect = document.getElementById('country_code');
        const idnumberInput = document.getElementById('idnumber');
        const usernamePreview = document.getElementById('username_preview');
        const birthDateInput = document.getElementById('birth_date');
        const agePreview = document.getElementById('age_preview');
        const occupationSelect = document.getElementById('occupation');
        const occupationOtherInput = document.getElementById('occupation_other');
        const occupationOtherWrap = occupationOtherInput?.closest('.student-entry-field');

        if (!form || sections.length === 0) {
            return;
        }

        let currentStep = 0;

        function cleanIdentifier(value) {
            return String(value || '')
                .replace(/[^a-zA-Z0-9]/g, '')
                .toLowerCase();
        }

        function updateUsernamePreview() {
            if (!countrySelect || !idnumberInput || !usernamePreview) return;

            const prefix = countryPrefixes[countrySelect.value] || 'ecu';
            const identifier = cleanIdentifier(idnumberInput.value);

            usernamePreview.value = identifier ? `${prefix}${identifier}` : '';
        }

        function updateAgePreview() {
            if (!birthDateInput || !agePreview) return;

            if (!birthDateInput.value) {
                agePreview.value = '';
                return;
            }

            const birthDate = new Date(`${birthDateInput.value}T00:00:00`);
            const today = new Date();

            let age = today.getFullYear() - birthDate.getFullYear();
            const monthDiff = today.getMonth() - birthDate.getMonth();

            if (
                monthDiff < 0 ||
                (monthDiff === 0 && today.getDate() < birthDate.getDate())
            ) {
                age--;
            }

            agePreview.value = age >= 0 ? `${age} años` : '';
        }

        function toggleOccupationOther() {
            if (!occupationSelect || !occupationOtherWrap || !occupationOtherInput) return;

            const isOther = occupationSelect.value === occupationOtherValue;

            occupationOtherWrap.style.display = isOther ? 'grid' : 'none';
            occupationOtherInput.required = isOther;

            if (!isOther) {
                occupationOtherInput.value = '';
            }
        }

        async function fetchJson(url) {
            const response = await fetch(url, {
                headers: {
                    Accept: 'application/json',
                },
            });

            if (!response.ok) {
                throw new Error(`Error cargando catálogo: ${url}`);
            }

            return response.json();
        }

        async function loadEcuadorProvinces() {
            if (ecuadorProvinces.length > 0) {
                return ecuadorProvinces;
            }

            const response = await fetchJson(ecuadorProvincesUrl);
            ecuadorProvinces = response.data || [];

            return ecuadorProvinces;
        }

        async function loadEcuadorCantons(provinceCode) {
            if (!provinceCode) {
                return [];
            }

            if (ecuadorCantonsByProvince[provinceCode]) {
                return ecuadorCantonsByProvince[provinceCode];
            }

            const url = `${ecuadorCantonsUrl}?province_code=${encodeURIComponent(provinceCode)}`;
            const response = await fetchJson(url);

            ecuadorCantonsByProvince[provinceCode] = response.data || [];

            return ecuadorCantonsByProvince[provinceCode];
        }

        function resetSelect(select, placeholder) {
            if (!select) return;

            select.innerHTML = '';

            const option = document.createElement('option');
            option.value = '';
            option.textContent = placeholder;

            select.appendChild(option);
        }

        function populateSelect(select, items, placeholder, labelResolver) {
            if (!select) return;

            const selectedValue = select.dataset.selected || select.value;

            resetSelect(select, placeholder);

            items.forEach((item) => {
                const option = document.createElement('option');
                option.value = item.code;
                option.textContent = labelResolver(item);

                select.appendChild(option);
            });

            if (selectedValue) {
                select.value = selectedValue;
            }
        }

        function locationElements(prefix) {
            return {
                country: document.getElementById(`${prefix}_country_code`),
                provinceSelect: document.getElementById(`${prefix}_province_code`),
                cantonSelect: document.getElementById(`${prefix}_canton_code`),
                citySelect: document.getElementById(`${prefix}_city_code`),
                foreignProvince: document.getElementById(`${prefix}_province`),
                foreignCity: document.getElementById(`${prefix}_city`),
                note: document.querySelector(`[data-location-note="${prefix}"]`),
            };
        }

        function toggleField(field, visible, required) {
            if (!field) return;

            const wrapper = field.closest('.student-entry-field');

            if (wrapper) {
                wrapper.style.display = visible ? 'grid' : 'none';
            }

            field.required = visible && required;

            if (!visible) {
                field.value = '';
            }
        }

        async function renderLocationMode(prefix) {
            const elements = locationElements(prefix);

            if (!elements.country) return;

            const isEcuador = elements.country.value === ecuadorCountryCode;

            toggleField(elements.provinceSelect, isEcuador, true);
            toggleField(elements.cantonSelect, isEcuador, true);
            toggleField(elements.citySelect, isEcuador, true);

            toggleField(elements.foreignProvince, !isEcuador, true);
            toggleField(elements.foreignCity, !isEcuador, true);

            if (elements.note) {
                elements.note.style.display = isEcuador ? 'grid' : 'none';
            }

            if (!isEcuador) {
                return;
            }

            const provinces = await loadEcuadorProvinces();

            populateSelect(
                elements.provinceSelect,
                provinces,
                'Selecciona una provincia',
                (province) => province.name
            );

            if (elements.provinceSelect.value) {
                await renderCantonsForProvince(prefix, elements.provinceSelect.value);
            }
        }

        async function renderCantonsForProvince(prefix, provinceCode) {
            const elements = locationElements(prefix);
            const cantons = await loadEcuadorCantons(provinceCode);

            populateSelect(
                elements.cantonSelect,
                cantons,
                'Selecciona un cantón',
                (item) => item.canton_name || item.name
            );

            populateSelect(
                elements.citySelect,
                cantons,
                'Selecciona una ciudad',
                (item) => item.city_name || item.name
            );
        }

        function syncLocationPair(prefix, source) {
            const elements = locationElements(prefix);

            if (source === 'canton' && elements.cantonSelect && elements.citySelect) {
                elements.citySelect.value = elements.cantonSelect.value;
            }

            if (source === 'city' && elements.cantonSelect && elements.citySelect) {
                elements.cantonSelect.value = elements.citySelect.value;
            }
        }

        function bootLocationSelectors(prefix) {
            const elements = locationElements(prefix);

            elements.country?.addEventListener('change', async () => {
                await renderLocationMode(prefix);
            });

            elements.provinceSelect?.addEventListener('change', async () => {
                if (elements.cantonSelect) {
                    elements.cantonSelect.dataset.selected = '';
                }

                if (elements.citySelect) {
                    elements.citySelect.dataset.selected = '';
                }

                await renderCantonsForProvince(prefix, elements.provinceSelect.value);
            });

            elements.cantonSelect?.addEventListener('change', () => {
                syncLocationPair(prefix, 'canton');
            });

            elements.citySelect?.addEventListener('change', () => {
                syncLocationPair(prefix, 'city');
            });

            renderLocationMode(prefix);
        }

        function validateCurrentStep() {
            const currentSection = sections[currentStep];

            if (!currentSection) return true;

            const fields = Array.from(
                currentSection.querySelectorAll('input, select, textarea')
            );

            const firstInvalid = fields.find((field) => !field.checkValidity());

            if (firstInvalid) {
                firstInvalid.reportValidity();
                return false;
            }

            return true;
        }

        function renderStep(step) {
            currentStep = Math.max(0, Math.min(step, sections.length - 1));

            sections.forEach((section, index) => {
                section.classList.toggle('is-hidden', index !== currentStep);
            });

            indicators.forEach((indicator, index) => {
                indicator.classList.toggle('is-active', index === currentStep);
                indicator.classList.toggle('is-completed', index < currentStep);

                const marker = indicator.querySelector('span');

                if (marker) {
                    marker.innerHTML = index < currentStep ?
                        '<i class="ph-bold ph-check"></i>' :
                        String(index + 1);
                }
            });

            if (stepTitle) {
                stepTitle.textContent = stepMeta[currentStep]?.title || 'Nuevo ingreso';
            }

            if (stepDescription) {
                stepDescription.textContent = stepMeta[currentStep]?.description || '';
            }

            if (stepCounter) {
                stepCounter.textContent = `Paso ${currentStep + 1} de ${sections.length}`;
            }

            if (stepHint) {
                stepHint.textContent = stepMeta[currentStep]?.hint || '';
            }

            if (prevButton) {
                prevButton.disabled = currentStep === 0;
            }

            const isLastStep = currentStep === sections.length - 1;

            nextButton?.classList.toggle('is-hidden', isLastStep);
            submitButton?.classList.toggle('is-hidden', !isLastStep);
        }

        nextButton?.addEventListener('click', () => {
            if (!validateCurrentStep()) return;

            renderStep(currentStep + 1);
        });

        prevButton?.addEventListener('click', () => {
            renderStep(currentStep - 1);
        });

        indicators.forEach((indicator, index) => {
            indicator.addEventListener('click', () => {
                if (index <= currentStep) {
                    renderStep(index);
                    return;
                }

                if (!validateCurrentStep()) return;

                renderStep(index);
            });
        });

        form?.addEventListener('submit', (event) => {
            if (!validateCurrentStep()) {
                event.preventDefault();
            }
        });

        countrySelect?.addEventListener('change', updateUsernamePreview);
        idnumberInput?.addEventListener('input', updateUsernamePreview);
        birthDateInput?.addEventListener('change', updateAgePreview);
        occupationSelect?.addEventListener('change', toggleOccupationOther);

        bootLocationSelectors('birth');
        bootLocationSelectors('residence');

        updateUsernamePreview();
        updateAgePreview();
        toggleOccupationOther();
        renderStep(0);
    })();
</script>
@endpush