@extends('layouts.portal')

@section('titulo', 'Equipamentos')
@section('classe', 'wide')

@section('conteudo')
    <div class="titulo-acoes">
        <div>
            <h1>Equipamentos</h1>
            <p>Inventário por número de patrimônio. Os que mais tiveram chamados aparecem primeiro.</p>
        </div>
        <a href="{{ route('equipamentos.create') }}" class="btn">Cadastrar equipamento</a>
    </div>

    @if (session('sucesso'))
        <div class="alert-success">{{ session('sucesso') }}</div>
    @endif

    <form method="GET" action="{{ route('equipamentos.index') }}" class="toolbar toolbar-simples">
        <input type="search" name="busca" value="{{ request('busca') }}" placeholder="Pesquisar por patrimônio, modelo, setor ou local...">

        <select name="tipo" aria-label="Tipo">
            <option value="">Todos os tipos</option>
            @foreach ($tipos as $valor => $rotulo)
                <option value="{{ $valor }}" @selected(request('tipo') === $valor)>{{ $rotulo }}</option>
            @endforeach
        </select>

        <select name="situacao" aria-label="Situação">
            <option value="">Em uso</option>
            <option value="inativos" @selected(request('situacao') === 'inativos')>Desativados</option>
            <option value="todos" @selected(request('situacao') === 'todos')>Todos</option>
        </select>

        <select name="ordem" aria-label="Ordenar">
            <option value="">Mais chamados primeiro</option>
            <option value="recentes" @selected(request('ordem') === 'recentes')>Chamado mais recente</option>
            <option value="patrimonio" @selected(request('ordem') === 'patrimonio')>Nº de patrimônio</option>
        </select>

        <div class="toolbar-acoes">
            <button type="submit">Filtrar</button>
            @if (request()->hasAny(['busca', 'tipo', 'situacao', 'ordem']))
                <a href="{{ route('equipamentos.index') }}" class="limpar">Limpar</a>
            @endif
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Patrimônio</th>
                    <th>Equipamento</th>
                    <th>Setor / local</th>
                    <th>Chamados</th>
                    <th>Último chamado</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($equipamentos as $equipamento)
                    <tr>
                        <td>
                            <a href="{{ route('equipamentos.show', $equipamento) }}" class="patrimonio patrimonio-grande">{{ $equipamento->patrimonio }}</a>
                        </td>
                        <td>
                            <strong>{{ $equipamento->descricao }}</strong><br>
                            <small>{{ $equipamento->tipoLegivel() }}</small>
                            @unless ($equipamento->ativo)
                                <span class="badge badge-neutro">Desativado</span>
                            @endunless
                        </td>
                        <td>
                            {{ $equipamento->setor ?: '—' }}<br>
                            <small>{{ $equipamento->local }}</small>
                        </td>
                        <td>
                            <span @class(['contagem', 'contagem-alta' => $equipamento->chamados_count >= 3])>{{ $equipamento->chamados_count }}</span>
                        </td>
                        <td>
                            {{ $equipamento->chamados_max_created_at
                                ? \Illuminate\Support\Carbon::parse($equipamento->chamados_max_created_at)->format('d/m/Y')
                                : '—' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="vazio">
                            Nenhum equipamento encontrado.
                            <a href="{{ route('equipamentos.create') }}">Cadastrar o primeiro</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials._paginacao', ['paginador' => $equipamentos])
@endsection
