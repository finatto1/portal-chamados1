@extends('layouts.portal')

@php $editando = $artigo->exists; @endphp

@section('titulo', $editando ? 'Editar artigo' : 'Novo artigo')
@section('classe', 'medio')

@section('conteudo')
    <a href="{{ $editando ? route('ajuda.show', $artigo) : route('artigos.index') }}" class="voltar">← Voltar</a>

    <h1>{{ $editando ? 'Editar artigo' : 'Novo artigo' }}</h1>
    <p>Escreva como se estivesse explicando por telefone: passos curtos e numerados.</p>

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

    <form method="POST" action="{{ $editando ? route('artigos.update', $artigo) : route('artigos.store') }}" class="card">
        @csrf
        @if ($editando)
            @method('PUT')
        @endif

        <label for="titulo">Título</label>
        <input type="text" id="titulo" name="titulo" value="{{ old('titulo', $artigo->titulo) }}" maxlength="150"
               placeholder="Ex.: Impressora não imprime ou o documento fica parado na fila" required>

        <label for="tipo">Tipo de problema</label>
        <select id="tipo" name="tipo">
            <option value="">Geral (vale para todos)</option>
            @foreach ($tipos as $valor => $rotulo)
                <option value="{{ $valor }}" @selected(old('tipo', $artigo->tipo) === $valor)>{{ $rotulo }}</option>
            @endforeach
        </select>

        <label for="palavras_chave">Palavras-chave <small>(opcional)</small></label>
        <input type="text" id="palavras_chave" name="palavras_chave" value="{{ old('palavras_chave', $artigo->palavras_chave) }}" maxlength="255"
               placeholder="Ex.: impressora, fila, travada, papel, toner">
        <small class="ajuda">Palavras que o servidor costuma usar ao descrever o problema, separadas por vírgula. Ajudam o artigo a aparecer como sugestão.</small>

        <label for="conteudo">Texto do artigo</label>
        <textarea id="conteudo" name="conteudo" rows="14" maxlength="10000" required>{{ old('conteudo', $artigo->conteudo) }}</textarea>
        <small class="ajuda">As quebras de linha são mantidas. Use "1." "2." para passos e "-" para listas.</small>

        <label class="check">
            <input type="hidden" name="publicado" value="0">
            <input type="checkbox" name="publicado" value="1" @checked(old('publicado', $artigo->publicado))>
            Publicado <small>(desmarcado fica como rascunho: só a TI vê)</small>
        </label>

        <button type="submit">{{ $editando ? 'Salvar alterações' : 'Publicar artigo' }}</button>
    </form>
@endsection
