@if ($paginator->hasPages())
    <nav class="nova-pagination" role="navigation" aria-label="Paginación">
        <div class="nova-pagination__summary">
            Mostrando
            <strong>{{ $paginator->firstItem() }}</strong>
            a
            <strong>{{ $paginator->lastItem() }}</strong>
            de
            <strong>{{ $paginator->total() }}</strong>
            resultados
        </div>

        <div class="nova-pagination__links">
            @if ($paginator->onFirstPage())
                <span class="nova-pagination__button is-disabled">
                    Anterior
                </span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="nova-pagination__button" rel="prev">
                    Anterior
                </a>
            @endif

            @foreach ($elements as $element)
                @if (is_string($element))
                    <span class="nova-pagination__ellipsis">
                        {{ $element }}
                    </span>
                @endif

                @if (is_array($element))
                    @foreach ($element as $page => $url)
                        @if ($page == $paginator->currentPage())
                            <span class="nova-pagination__button is-active">
                                {{ $page }}
                            </span>
                        @else
                            <a href="{{ $url }}" class="nova-pagination__button">
                                {{ $page }}
                            </a>
                        @endif
                    @endforeach
                @endif
            @endforeach

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="nova-pagination__button" rel="next">
                    Siguiente
                </a>
            @else
                <span class="nova-pagination__button is-disabled">
                    Siguiente
                </span>
            @endif
        </div>
    </nav>
@endif