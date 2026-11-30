@extends('layouts.app')

@section('content')
@php
$currentUser = auth()->user();
@endphp
<section class="page-shell payments-page">
    <div class="payments-shell">

        <header class="payments-hero">
            <div class="payments-hero__content">
                <span>Gestión financiera</span>

                <h1>Registro de pagos</h1>

                <p>
                    Consulta, registra y da seguimiento a los pagos
                    de los estudiantes de tu institución.
                </p>
            </div>

            <div class="payments-hero__actions">
                @if ($currentUser?->canViewPaymentReport())
                <a
                    href="{{ route('payments.report') }}"
                    class="payments-secondary-button">
                    <i class="ph ph-chart-bar"></i>
                    Ver informe
                </a>
                @endif

                @if ($currentUser?->hasPermission('payments.create'))
                <a
                    href="{{ route('payments.create') }}"
                    class="payments-primary-button">
                    <i class="ph ph-plus"></i>
                    Nuevo pago
                </a>
                @endif
            </div>
        </header>


        @if (session('status'))
        <div class="payments-alert payments-alert--success">
            {{ session('status') }}
        </div>
        @endif

        @if (session('error'))
        <div class="payments-alert payments-alert--error">
            {{ session('error') }}
        </div>
        @endif


        <section class="payments-summary-grid">

            <article class="payments-summary-card">
                <span>Total recaudado</span>

                <strong>
                    ${{ number_format(
                        (float) $totalCollected,
                        2
                    ) }}
                </strong>

                <small>
                    Pagos confirmados registrados
                </small>
            </article>

            <article class="payments-summary-card">
                <span>Pagos confirmados</span>

                <strong>
                    {{ $confirmedCount }}
                </strong>

                <small>
                    Registros válidos en el sistema
                </small>
            </article>

            <article class="payments-summary-card">
                <span>Pagos anulados</span>

                <strong>
                    {{ $voidedCount }}
                </strong>

                <small>
                    Registros anulados
                </small>
            </article>

            <article class="payments-summary-card">
                <span>Ticket promedio</span>

                <strong>
                    ${{ number_format(
                        (float) $averagePayment,
                        2
                    ) }}
                </strong>

                <small>
                    Promedio por pago confirmado
                </small>
            </article>

        </section>


        <section class="payments-panel">

            <div class="payments-panel__header">

                <div>
                    <h2>
                        Pagos registrados
                    </h2>

                    <p>
                        Listado general de pagos realizados
                        por estudiantes.
                    </p>
                </div>

                <form
                    method="GET"
                    action="{{ route('payments.index') }}"
                    class="payments-toolbar">
                    <div class="payments-search">
                        <input
                            type="search"
                            name="search"
                            value="{{ request('search') }}"
                            placeholder="Buscar estudiante, concepto...">
                    </div>

                    <button
                        type="submit"
                        class="payments-secondary-button">
                        <i class="ph ph-magnifying-glass"></i>
                        Buscar
                    </button>
                </form>

            </div>


            <div class="payments-table-wrap">

                <table class="payments-table">

                    <thead>
                        <tr>
                            <th>Estudiante</th>
                            <th>Concepto</th>
                            <th>Fecha</th>
                            <th>Método</th>
                            <th>Monto</th>
                            <th>Comprobante</th>
                            <th>Estado</th>
                            <th>Registrado por</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>


                    <tbody>

                        @forelse ($payments as $payment)

                        @php
                        $studentName =
                        $payment
                        ->student
                        ?->fullname
                        ?? 'Estudiante no disponible';

                        $studentDocument =
                        $payment
                        ->student
                        ?->idnumber
                        ?? 'Sin identificación';

                        $initials = collect(
                        explode(
                        ' ',
                        $studentName
                        )
                        )
                        ->filter()
                        ->take(2)
                        ->map(
                        fn ($part) =>
                        mb_substr(
                        $part,
                        0,
                        1
                        )
                        )
                        ->implode('');

                        $methodLabel = match (
                        $payment->payment_method
                        ) {
                        'cash' =>
                        'Efectivo',

                        'bank_transfer' =>
                        'Transferencia',

                        'deposit' =>
                        'Depósito',

                        'card' =>
                        'Tarjeta',

                        'other' =>
                        'Otro',

                        default =>
                        $payment
                        ->payment_method
                        ?: '—',
                        };

                        $extension =
                        $payment->proof_path
                        ? strtolower(
                        pathinfo(
                        $payment
                        ->proof_path,
                        PATHINFO_EXTENSION
                        )
                        )
                        : null;

                        $isImage = in_array(
                        $extension,
                        [
                        'jpg',
                        'jpeg',
                        'png',
                        'webp',
                        ],
                        true
                        );
                        @endphp


                        <tr>

                            <td>
                                <div class="payments-student">

                                    <span class="payments-student__avatar">
                                        {{ $initials ?: 'E' }}
                                    </span>

                                    <div class="payments-student__info">
                                        <strong>
                                            {{ $studentName }}
                                        </strong>

                                        <small>
                                            {{ $studentDocument }}
                                        </small>
                                    </div>

                                </div>
                            </td>


                            <td>
                                <div class="payments-concept">

                                    <strong>
                                        {{ $payment
                                                ->concept
                                                ?->name
                                                ?? 'Sin concepto' }}
                                    </strong>

                                    @if ($payment->reference_number)
                                    <small>
                                        Ref.
                                        {{ $payment->reference_number }}
                                    </small>
                                    @endif

                                </div>
                            </td>


                            <td>
                                {{ $payment
                                        ->payment_date
                                        ?->format('d/m/Y')
                                        ?? '—' }}
                            </td>


                            <td>
                                {{ $methodLabel }}
                            </td>


                            <td>
                                <strong class="payments-amount">
                                    ${{ number_format(
                                            (float) $payment->amount,
                                            2
                                        ) }}
                                </strong>
                            </td>


                            <td>

                                @if ($payment->proof_path)

                                @if ($isImage)
                                <a
                                    href="{{ route(
                                                    'payments.proof',
                                                    $payment
                                                ) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="payments-proof"
                                    title="Ver comprobante">
                                    <img
                                        src="{{ route(
                                                        'payments.proof',
                                                        $payment
                                                    ) }}"
                                        alt="Comprobante de pago"
                                        class="payments-proof__image">
                                </a>
                                @else
                                <a
                                    href="{{ route(
                                                    'payments.proof',
                                                    $payment
                                                ) }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="payments-proof__file">
                                    <i class="ph ph-file-pdf"></i>

                                    Ver archivo
                                </a>
                                @endif

                                @else
                                <span class="payments-muted">
                                    Sin comprobante
                                </span>
                                @endif

                            </td>


                            <td>
                                <span
                                    class="
                                            payments-status
                                            {{
                                                $payment->status
                                                === 'confirmed'
                                                    ? 'payments-status--confirmed'
                                                    : 'payments-status--voided'
                                            }}
                                        ">
                                    {{
                                            $payment->status
                                            === 'confirmed'
                                                ? 'Confirmado'
                                                : 'Anulado'
                                        }}
                                </span>
                            </td>


                            <td>
                                {{ $payment
                                        ->registeredBy
                                        ?->name
                                        ?? 'Sistema' }}
                            </td>


                            <td>
                                <div class="payments-row-actions">

                                    @if (
                                    $payment->status
                                    === \App\Models\StudentPayment::STATUS_CONFIRMED
                                    && $currentUser?->canEditPayment($payment)
                                    )
                                    <a
                                        href="{{ route(
            'payments.edit',
            $payment
        ) }}"
                                        class="payments-table-action">
                                        <i class="ph ph-pencil-simple"></i>

                                        Editar
                                    </a>
                                    @else
                                    <span class="payments-muted">
                                        —
                                    </span>
                                    @endif

                                </div>
                            </td>

                        </tr>

                        @empty

                        <tr>
                            <td colspan="9">

                                <div class="payments-empty">
                                    <i class="ph ph-receipt"></i>

                                    <strong>
                                        No hay pagos registrados
                                    </strong>

                                    <p>
                                        Cuando registres pagos
                                        aparecerán en esta tabla.
                                    </p>

                                    @if (
                                    auth()
                                    ->user()
                                    ?->hasPermission(
                                    'payments.create'
                                    )
                                    )
                                    <a
                                        href="{{ route(
                                                    'payments.create'
                                                ) }}"
                                        class="payments-primary-button">
                                        <i class="ph ph-plus"></i>

                                        Registrar primer pago
                                    </a>
                                    @endif
                                </div>

                            </td>
                        </tr>

                        @endforelse

                    </tbody>

                </table>

            </div>


            @if ($payments->hasPages())
            <div class="payments-pagination">
                {{ $payments->links() }}
            </div>
            @endif

        </section>

    </div>
</section>
@endsection