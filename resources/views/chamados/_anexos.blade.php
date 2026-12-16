@if ($chamado->anexos->isNotEmpty())
    <div class="anexos">
        @foreach ($chamado->anexos as $anexo)
            <a href="{{ route('anexos.show', $anexo) }}" target="_blank" rel="noopener" class="anexo" title="{{ $anexo->nome_original }}">
                <img src="{{ route('anexos.show', $anexo) }}" alt="Anexo: {{ $anexo->nome_original }}" loading="lazy">
                <span>{{ $anexo->nome_original }} · {{ $anexo->tamanhoLegivel() }}</span>
            </a>
        @endforeach
    </div>
@endif
