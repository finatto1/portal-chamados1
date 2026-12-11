@extends('layouts.portal')

@section('titulo', 'Abrir chamado')

@section('conteudo')
    <h1>Portal de Chamados da TI</h1>
    <p>Descreva o problema e a equipe de TI entrará em contato.</p>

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

    <form method="POST" action="{{ route('chamados.store') }}" class="card">
        @csrf

        <label for="nome">Nome do servidor</label>
        <input type="text" id="nome" name="nome" value="{{ old('nome') }}" required>

        <label for="setor">Secretaria/setor</label>
        <input type="text" id="setor" name="setor" value="{{ old('setor') }}" required>

        <label for="telefone">Telefone ou ramal</label>
        <input type="text" id="telefone" name="telefone" value="{{ old('telefone') }}" required>

        <label for="local">Local/sala</label>
        <input type="text" id="local" name="local" value="{{ old('local') }}" required>

        <label for="tipo">Tipo do problema</label>
        <select id="tipo" name="tipo" required>
            <option value="">Selecione...</option>
            @foreach (['computador' => 'Computador', 'impressora' => 'Impressora', 'internet' => 'Internet', 'sistema' => 'Sistema', 'email' => 'E-mail', 'outros' => 'Outros'] as $valor => $rotulo)
                <option value="{{ $valor }}" @selected(old('tipo') === $valor)>{{ $rotulo }}</option>
            @endforeach
        </select>

        <label for="urgencia">Urgência</label>
        <select id="urgencia" name="urgencia" required>
            @foreach (['baixa' => 'Baixa', 'media' => 'Média', 'alta' => 'Alta'] as $valor => $rotulo)
                <option value="{{ $valor }}" @selected(old('urgencia', 'media') === $valor)>{{ $rotulo }}</option>
            @endforeach
        </select>

        <label for="descricao">Descrição do problema</label>
        <textarea id="descricao" name="descricao" rows="5" required>{{ old('descricao') }}</textarea>

        <button type="submit">Abrir chamado</button>
    </form>
    <p class="link-extra"><a href="{{ route('chamados.consultar') }}">Já abriu um chamado? Consulte pelo protocolo</a></p>
@endsection