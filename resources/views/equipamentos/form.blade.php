@extends('layouts.portal')

@php $editando = $equipamento->exists; @endphp

@section('titulo', $editando ? 'Editar ' . $equipamento->patrimonio : 'Cadastrar equipamento')
@section('classe', 'medio')

@section('conteudo')
    <a href="{{ $editando ? route('equipamentos.show', $equipamento) : route('equipamentos.index') }}" class="voltar">← Voltar</a>

    <h1>{{ $editando ? 'Editar equipamento' : 'Cadastrar equipamento' }}</h1>
    <p>O número de patrimônio é o da etiqueta colada no equipamento.</p>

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

    <form method="POST" action="{{ $editando ? route('equipamentos.update', $equipamento) : route('equipamentos.store') }}" class="card">
        @csrf
        @if ($editando)
            @method('PUT')
        @endif

        <label for="patrimonio">Nº de patrimônio</label>
        <input type="text" id="patrimonio" name="patrimonio" value="{{ old('patrimonio', $equipamento->patrimonio) }}" maxlength="30" required>

        <label for="tipo">Tipo</label>
        <select id="tipo" name="tipo" required>
            <option value="">Selecione...</option>
            @foreach ($tipos as $valor => $rotulo)
                <option value="{{ $valor }}" @selected(old('tipo', $equipamento->tipo) === $valor)>{{ $rotulo }}</option>
            @endforeach
        </select>

        <label for="descricao">Descrição (marca e modelo)</label>
        <input type="text" id="descricao" name="descricao" value="{{ old('descricao', $equipamento->descricao) }}" maxlength="150" placeholder="Ex.: Impressora HP LaserJet M402" required>

        <label for="setor">Secretaria/setor <small>(opcional)</small></label>
        <input type="text" id="setor" name="setor" value="{{ old('setor', $equipamento->setor) }}" maxlength="100">

        <label for="local">Local/sala <small>(opcional)</small></label>
        <input type="text" id="local" name="local" value="{{ old('local', $equipamento->local) }}" maxlength="100">

        <label for="observacoes">Observações <small>(opcional)</small></label>
        <textarea id="observacoes" name="observacoes" rows="3" maxlength="1000">{{ old('observacoes', $equipamento->observacoes) }}</textarea>

        <label class="check">
            <input type="hidden" name="ativo" value="0">
            <input type="checkbox" name="ativo" value="1" @checked(old('ativo', $equipamento->ativo))>
            Em uso <small>(desmarque quando o equipamento for baixado; o histórico de chamados continua)</small>
        </label>

        <button type="submit">{{ $editando ? 'Salvar alterações' : 'Cadastrar' }}</button>
    </form>
@endsection
