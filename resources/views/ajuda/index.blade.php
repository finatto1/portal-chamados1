@extends('layouts.portal')

@section('titulo', 'Ajuda')
@section('classe', 'medio')

@section('conteudo')
    <h1>Central de ajuda</h1>
    <p>Muitos problemas se resolvem em poucos minutos. Pesquise antes de abrir um chamado.</p>

    <form method="GET" action="{{ route('ajuda.index') }}" class="busca-ajuda">
        <input type="search" name="busca" value="{{ $busca }}" placeholder="Descreva o problema. Ex.: impressora não imprime" aria-label="Pesquisar na ajuda" autofocus>
        @if ($tipo)
            <input type="hidden" name="tipo" value="{{ $tipo }}">
        @endif
        <button type="submit">Pesquisar</button>
    </form>

    <nav class="filtro-chips" aria-label="Filtrar por tipo de problema">
        <a href="{{ route('ajuda.index', array_filter(['busca' => $busca])) }}" @class(['chip', 'chip-ativo' => ! $tipo])>Todos</a>
        @foreach ($tipos as $valor => $rotulo)
            <a href="{{ route('ajuda.index', array_filter(['busca' => $busca, 'tipo' => $valor])) }}" @class(['chip', 'chip-ativo' => $tipo === $valor])>{{ $rotulo }}</a>
        @endforeach
    </nav>

    @if ($busca !== '')
        <p class="resultado-info">
            {{ $artigos->count() }} {{ $artigos->count() === 1 ? 'artigo encontrado' : 'artigos encontrados' }} para "{{ $busca }}"
        </p>
    @endif

    <div class="lista-artigos">
        @forelse ($artigos as $artigo)
            <a href="{{ route('ajuda.show', $artigo) }}" class="card artigo-item">
                <span class="artigo-tipo">{{ $artigo->tipo ? $tipos[$artigo->tipo] ?? $artigo->tipo : 'Geral' }}</span>
                <strong>{{ $artigo->titulo }}</strong>
                <small>{{ $artigo->resumo() }}</small>
            </a>
        @empty
            <div class="card vazio">
                Nenhum artigo encontrado{{ $busca !== '' ? ' para essa busca' : '' }}.
                @if (auth()->user()->perfil === 'ti')
                    <a href="{{ route('artigos.create') }}">Escrever um artigo</a>
                @else
                    <a href="{{ route('chamados.create') }}">Abrir um chamado</a>
                @endif
            </div>
        @endforelse
    </div>

    @if (auth()->user()->perfil !== 'ti')
        <div class="card ajuda-chamado">
            <strong>Não encontrou o que precisava?</strong>
            <span>A equipe de TI resolve para você.</span>
            <a href="{{ route('chamados.create') }}" class="btn">Abrir chamado</a>
        </div>
    @endif
@endsection
