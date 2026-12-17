@extends('layouts.portal')

@section('titulo', 'Respostas prontas')
@section('classe', 'medio')

@section('conteudo')
    <div class="titulo-acoes">
        <div>
            <h1>Respostas prontas</h1>
            <p>Textos padrão para responder mais rápido. Aparecem no chamado, em "Responder".</p>
        </div>
        <a href="{{ route('respostas.create') }}" class="btn">Nova resposta</a>
    </div>

    @if (session('sucesso'))
        <div class="alert-success">{{ session('sucesso') }}</div>
    @endif

    @forelse ($respostas->groupBy(fn ($r) => $r->tipo ?? '') as $tipo => $grupo)
        <h3 class="subtitulo grupo-respostas">{{ $tipo === '' ? 'Gerais (todos os chamados)' : 'Para ' . mb_strtolower($tipos[$tipo] ?? $tipo) }}</h3>

        <div class="respostas">
            @foreach ($grupo as $resposta)
                <article class="card resposta">
                    <div class="resposta-topo">
                        <strong>{{ $resposta->titulo }}</strong>
                        <div class="resposta-acoes">
                            <a href="{{ route('respostas.edit', $resposta) }}">Editar</a>
                            <form method="POST" action="{{ route('respostas.destroy', $resposta) }}"
                                  onsubmit="return confirm('Excluir a resposta pronta &quot;{{ $resposta->titulo }}&quot;?')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="link-perigo">Excluir</button>
                            </form>
                        </div>
                    </div>
                    <p>{{ $resposta->texto }}</p>
                </article>
            @endforeach
        </div>
    @empty
        <div class="card vazio">
            Nenhuma resposta pronta ainda.
            <a href="{{ route('respostas.create') }}">Criar a primeira</a>
        </div>
    @endforelse
@endsection
