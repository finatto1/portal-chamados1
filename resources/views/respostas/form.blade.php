@extends('layouts.portal')

@php $editando = $resposta->exists; @endphp

@section('titulo', $editando ? 'Editar resposta pronta' : 'Nova resposta pronta')
@section('classe', 'medio')

@section('conteudo')
    <a href="{{ route('respostas.index') }}" class="voltar">← Voltar às respostas prontas</a>

    <h1>{{ $editando ? 'Editar resposta pronta' : 'Nova resposta pronta' }}</h1>

    @if ($errors->any())
        <div class="alert-error">
            <strong>Corrija os campos abaixo:</strong>
            <ul>
                @foreach ($errors->all() as $erro)
                    <li>{{ $erro }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $editando ? route('respostas.update', $resposta) : route('respostas.store') }}" class="card">
        @csrf
        @if ($editando)
            @method('PUT')
        @endif

        <label for="titulo">Título</label>
        <input type="text" id="titulo" name="titulo" value="{{ old('titulo', $resposta->titulo) }}" maxlength="100" placeholder="Ex.: Toner trocado" required>

        <label for="tipo">Aparece primeiro nos chamados de</label>
        <select id="tipo" name="tipo">
            <option value="">Todos os tipos (resposta geral)</option>
            @foreach ($tipos as $valor => $rotulo)
                <option value="{{ $valor }}" @selected(old('tipo', $resposta->tipo) === $valor)>{{ $rotulo }}</option>
            @endforeach
        </select>

        <label for="texto">Texto</label>
        <textarea id="texto" name="texto" rows="5" maxlength="1000" required>{{ old('texto', $resposta->texto) }}</textarea>

        <div class="variaveis">
            <span>Pode usar no texto (trocado na hora de responder):</span>
            @foreach ($variaveis as $variavel => $descricao)
                <code title="{{ $descricao }}">{{ $variavel }}</code> {{ $descricao }}@if (! $loop->last) · @endif
            @endforeach
        </div>

        <button type="submit">{{ $editando ? 'Salvar alterações' : 'Cadastrar' }}</button>
    </form>
@endsection
