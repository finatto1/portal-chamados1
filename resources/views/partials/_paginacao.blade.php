{{-- Navegação entre páginas. Espera $paginador (LengthAwarePaginator). --}}
@if ($paginador->total() > 0)
    @php
        $atual = $paginador->currentPage();
        $ultima = $paginador->lastPage();

        // Primeira, última e até 2 vizinhas da atual; o resto vira "…"
        $paginas = collect([1, $ultima])
            ->merge(range(max(1, $atual - 2), min($ultima, $atual + 2)))
            ->unique()
            ->sort()
            ->values();
    @endphp

    <nav class="paginacao" aria-label="Páginas da lista">
        <span class="paginacao-info">
            Mostrando {{ $paginador->firstItem() ?? 0 }}–{{ $paginador->lastItem() ?? 0 }} de {{ $paginador->total() }}
        </span>

        @if ($paginador->hasPages())
            <div class="paginacao-links">
                @if ($paginador->onFirstPage())
                    <span class="paginacao-seta" aria-disabled="true">← Anterior</span>
                @else
                    <a href="{{ $paginador->previousPageUrl() }}" class="paginacao-seta" rel="prev">← Anterior</a>
                @endif

                @foreach ($paginas as $i => $pagina)
                    @if ($i > 0 && $pagina - $paginas[$i - 1] > 1)
                        <span class="paginacao-reticencias">…</span>
                    @endif

                    @if ($pagina === $atual)
                        <span class="paginacao-numero" aria-current="page">{{ $pagina }}</span>
                    @else
                        <a href="{{ $paginador->url($pagina) }}" class="paginacao-numero">{{ $pagina }}</a>
                    @endif
                @endforeach

                @if ($paginador->hasMorePages())
                    <a href="{{ $paginador->nextPageUrl() }}" class="paginacao-seta" rel="next">Próxima →</a>
                @else
                    <span class="paginacao-seta" aria-disabled="true">Próxima →</span>
                @endif
            </div>
        @endif
    </nav>
@endif
