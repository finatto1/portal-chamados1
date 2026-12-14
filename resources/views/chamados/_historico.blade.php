<ul class="timeline">
    <li class="tl-item">
        <span class="tl-dot tl-status"></span>
        <div>
            <small>{{ $chamado->created_at->format('d/m/Y H:i') }} · Sistema</small>
            <span class="tl-texto">Chamado aberto.</span>
        </div>
    </li>

    @foreach ($chamado->historicos as $h)
        <li class="tl-item">
            <span class="tl-dot tl-{{ $h->tipo }}"></span>
            <div>
                <small>
                    {{ $h->created_at->format('d/m/Y H:i') }} ·
                    @if ($h->tipo !== 'resposta')
                        Sistema
                    @elseif ($mostrarAutor)
                        {{ $h->user->name ?? 'Equipe de TI' }}
                    @else
                        Equipe de TI
                    @endif
                </small>
                <span class="tl-texto">{{ $h->mensagem }}</span>
            </div>
        </li>
    @endforeach
</ul>