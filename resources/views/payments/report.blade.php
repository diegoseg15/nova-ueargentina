@extends('layouts.app')

@section('content')
@php
$institution = auth()->user()?->institution;

$dateFrom = request('date_from')
? \Carbon\Carbon::parse(request('date_from'))->format('d/m/Y')
: null;

$dateTo = request('date_to')
? \Carbon\Carbon::parse(request('date_to'))->format('d/m/Y')
: null;

$reportPeriod = match (true) {
$dateFrom && $dateTo => "{$dateFrom} - {$dateTo}",
$dateFrom => "Desde {$dateFrom}",
$dateTo => "Hasta {$dateTo}",
default => 'Todos los registros',
};
@endphp
<section class="page-shell payments-page payments-report-page">

    <div class="payments-shell">

        <div class="payments-report-screen-actions">
            <a
                href="{{ route('payments.index') }}"
                class="payments-secondary-button">
                <i class="ph ph-arrow-left"></i>
                Volver
            </a>

            <button
                type="button"
                class="payments-primary-button"
                onclick="printPaymentReport()">
                <i class="ph ph-printer"></i>
                Imprimir
            </button>
        </div>

        <header class="payment-report-document-header">

            <div class="payment-report-document-header__accent"></div>

            <div class="payment-report-document-header__main">

                {{-- Institución --}}
                <div class="payment-report-document-header__institution">

                    @if ($institution?->logo_path)
                    <div class="payment-report-document-header__logo">
                        <img
                            src="{{ asset('storage/' . $institution->logo_path) }}"
                            alt="{{ $institution->name }}">
                    </div>
                    @else
                    <div class="payment-report-document-header__logo payment-report-document-header__logo--placeholder">
                        {{ mb_substr($institution?->name ?? 'I', 0, 1) }}
                    </div>
                    @endif

                    <div class="payment-report-document-header__institution-data">
                        <span>Institución</span>

                        <strong>
                            {{ $institution?->name ?? 'Institución educativa' }}
                        </strong>

                        <small>Gestión financiera</small>
                    </div>

                </div>


                {{-- Documento --}}
                <div class="payment-report-document-header__document">
                    <span>Documento institucional</span>

                    <h1>Informe de pagos</h1>

                    <div class="payment-report-document-header__nova">
                        @if (file_exists(public_path('images/nova-logo.png')))
                        <img
                            src="{{ asset('images/nova-logo.png') }}"
                            alt="NOVA">
                        @endif

                        <div>
                            <strong>NOVA</strong>
                            <small>Sistema de gestión educativa</small>
                        </div>
                    </div>
                </div>

            </div>


            <div class="payment-report-document-header__divider"></div>


            <div class="payment-report-document-header__meta">

                <div>
                    <span>Informe</span>
                    <strong>Pagos institucionales</strong>
                </div>

                <div>
                    <span>Período</span>
                    <strong>{{ $reportPeriod }}</strong>
                </div>

                <div>
                    <span>Fecha de generación</span>
                    <strong>{{ now()->format('d/m/Y H:i') }}</strong>
                </div>

                <div>
                    <span>Generado por</span>
                    <strong>{{ auth()->user()?->name ?? 'Sistema' }}</strong>
                </div>

            </div>

        </header>


        {{-- =====================================================
             FILTERS
             ===================================================== --}}
        <form
            method="GET"
            action="{{ route('payments.report') }}"
            class="payments-report-filters">
            <div class="filter-field">
                <label for="date_from">Desde</label>

                <input
                    id="date_from"
                    type="date"
                    name="date_from"
                    value="{{ request('date_from') }}">
            </div>

            <div class="filter-field">
                <label for="date_to">Hasta</label>

                <input
                    id="date_to"
                    type="date"
                    name="date_to"
                    value="{{ request('date_to') }}">
            </div>

            <div class="payments-report-filters__action">
                <button
                    type="submit"
                    class="payments-primary-button">
                    <i class="ph ph-funnel"></i>
                    Aplicar filtros
                </button>
            </div>
        </form>


        {{-- =====================================================
             SUMMARY
             ===================================================== --}}
        <section class="payments-summary-grid">

            <article class="payments-summary-card">
                <span>Total recaudado</span>

                <strong>
                    ${{ number_format((float) $totalCollected, 2) }}
                </strong>

                <small>Valor confirmado</small>
            </article>


            <article class="payments-summary-card">
                <span>Pagos confirmados</span>

                <strong>
                    {{ $confirmedCount }}
                </strong>

                <small>Transacciones válidas</small>
            </article>


            <article class="payments-summary-card">
                <span>Promedio</span>

                <strong>
                    ${{ number_format((float) $averagePayment, 2) }}
                </strong>

                <small>Promedio por transacción</small>
            </article>


            <article class="payments-summary-card">
                <span>Anulados</span>

                <strong>
                    {{ $voidedCount }}
                </strong>

                <small>Movimientos anulados</small>
            </article>

        </section>


        {{-- =====================================================
             REPORT
             ===================================================== --}}
        <section class="payments-report-section">


            @if ($payments->isEmpty())

            <div class="payments-empty">
                <i class="ph ph-receipt"></i>

                <strong>No hay pagos para mostrar</strong>

                <p>
                    No existen movimientos que coincidan con los filtros seleccionados.
                </p>
            </div>

            @else

            <div class="payments-report-grid">

                @foreach ($payments as $payment)

                @php
                $studentName =
                $payment->student?->fullname
                ?? 'Estudiante no disponible';

                $studentDocument =
                $payment->student?->idnumber
                ?? 'Sin identificación';

                $extension = $payment->proof_path
                ? strtolower(
                pathinfo(
                $payment->proof_path,
                PATHINFO_EXTENSION
                )
                )
                : null;

                $isImage = in_array(
                $extension,
                ['jpg', 'jpeg', 'png', 'webp']
                );

                $methodLabel = match ($payment->payment_method) {
                'cash' => 'Efectivo',
                'bank_transfer' => 'Transferencia',
                'deposit' => 'Depósito',
                'card' => 'Tarjeta',
                'other' => 'Otro',
                default => $payment->payment_method ?: '—',
                };

                $isVoided = $payment->status === 'voided';
                @endphp


                <article class="payment-report-card">

                    {{-- =========================================
                                 PROOF
                                 ========================================= --}}
                    <div class="payment-report-card__proof">

                        @if ($payment->proof_path && $isImage)

                        <a
                            href="{{ asset('storage/' . $payment->proof_path) }}"
                            target="_blank"
                            class="payment-report-card__proof-link">
                            <img
                                src="{{ asset('storage/' . $payment->proof_path) }}"
                                alt="Comprobante de pago de {{ $studentName }}"
                                class="payment-report-card__proof-image"
                                loading="eager">
                        </a>


                        @elseif ($payment->proof_path)

                        <a
                            href="{{ asset('storage/' . $payment->proof_path) }}"
                            target="_blank"
                            class="payment-report-card__proof-file">
                            <i class="ph ph-file-pdf"></i>

                            <strong>Documento PDF</strong>

                            <span>Abrir comprobante</span>
                        </a>


                        @else

                        <div class="payment-report-card__proof-empty">
                            <i class="ph ph-image"></i>

                            <strong>Sin comprobante</strong>

                            <span>
                                No se adjuntó un archivo.
                            </span>
                        </div>

                        @endif

                    </div>


                    {{-- =========================================
                                 BODY
                                 ========================================= --}}
                    <div class="payment-report-card__body">

                        <div class="payment-report-card__top">

                            <div>
                                <span class="payment-report-card__eyebrow">
                                    {{ $payment->concept?->name ?? 'Sin concepto' }}
                                </span>

                                <h3>
                                    {{ $studentName }}
                                </h3>

                                <small>
                                    {{ $studentDocument }}
                                </small>
                            </div>


                            <span
                                class="
                                            payments-status
                                            {{ $isVoided
                                                ? 'payments-status--voided'
                                                : 'payments-status--confirmed'
                                            }}
                                        ">
                                {{ $isVoided
                                            ? 'Anulado'
                                            : 'Confirmado'
                                        }}
                            </span>

                        </div>


                        {{-- AMOUNT --}}
                        <div class="payment-report-card__amount">
                            <span>Monto</span>

                            <strong>
                                ${{ number_format((float) $payment->amount, 2) }}
                            </strong>
                        </div>


                        {{-- DETAILS --}}
                        <dl class="payment-report-card__details">

                            <div>
                                <dt>Fecha de pago</dt>

                                <dd>
                                    {{ $payment->payment_date?->format('d/m/Y') ?? '—' }}
                                </dd>
                            </div>


                            <div>
                                <dt>Fecha documento</dt>

                                <dd>
                                    {{ $payment->document_date?->format('d/m/Y') ?? '—' }}
                                </dd>
                            </div>


                            <div>
                                <dt>Método</dt>

                                <dd>
                                    {{ $methodLabel }}
                                </dd>
                            </div>


                            <div>
                                <dt>Referencia</dt>

                                <dd>
                                    {{ $payment->reference_number ?: '—' }}
                                </dd>
                            </div>


                            <div>
                                <dt>N.º de comprobante</dt>

                                <dd>
                                    {{ $payment->receipt_number ?: '—' }}
                                </dd>
                            </div>


                            <div>
                                <dt>Registrado por</dt>

                                <dd>
                                    {{ $payment->registeredBy?->name ?? 'Sistema' }}
                                </dd>
                            </div>

                        </dl>


                        {{-- NOTES --}}
                        @if ($payment->notes)

                        <div class="payment-report-card__notes">
                            <span>Observaciones</span>

                            <p>
                                {{ $payment->notes }}
                            </p>
                        </div>

                        @endif

                    </div>

                </article>

                @endforeach

            </div>

            @endif

        </section>

    </div>
</section>


<script>
    function printPaymentReport() {
        const images = Array.from(
            document.querySelectorAll(
                '.payment-report-card__proof-image'
            )
        );

        const pendingImages = images.filter(
            image => !image.complete
        );

        if (pendingImages.length === 0) {
            window.print();
            return;
        }

        Promise.all(
            pendingImages.map(
                image => new Promise(resolve => {
                    image.addEventListener(
                        'load',
                        resolve, {
                            once: true
                        }
                    );

                    image.addEventListener(
                        'error',
                        resolve, {
                            once: true
                        }
                    );
                })
            )
        ).then(() => {
            window.print();
        });
    }
</script>
@endsection