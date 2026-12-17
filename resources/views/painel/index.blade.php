@extends('layouts.portal')

@section('titulo', 'Painel da TI')
@section('classe', 'wide')

@section('conteudo')
    <h1>Painel da TI</h1>
    <p>Acompanhe e atenda os chamados abertos pelos servidores.</p>

    {{-- <form method="POST" action="{{ route('logout') }}" class="logout">
        @csrf
        <span>{{ auth()->user()->name }}</span>
        <button type="submit">Sair</button>
    </form> --}}

    @if (session('sucesso'))
        <div class="alert-success">{{ session('sucesso') }}</div>
    @endif

    <div class="stats">
        <div class="stat-card"><span>{{ $total }}</span><span>Total</span></div>
        <div class="stat-card"><span>{{ $abertos }}</span><span>Abertos</span></div>
        <div class="stat-card"><span>{{ $emAtendimento }}</span><span>Em atendimento</span></div>
        <div class="stat-card"><span>{{ $resolvidos }}</span><span>Resolvidos</span></div>
    </div>

    {{-- Prazo e tempo de atendimento: calculados sobre os chamados da lista (seguem os filtros) --}}
    <div class="indicadores">
        <a href="{{ route('painel.index', ['status' => 'atrasados']) }}" @class(['indicador', 'indicador-alerta' => $indicadores['atrasados'] > 0])>
            <span class="indicador-valor">{{ $indicadores['atrasados'] }}</span>
            <span class="indicador-nome">{{ $indicadores['atrasados'] === 1 ? 'Chamado atrasado' : 'Chamados atrasados' }}</span>
            <small>Fora do prazo e ainda não resolvidos</small>
        </a>
        <div class="indicador">
            <span class="indicador-valor">{{ $indicadores['tempoMedio'] }}</span>
            <span class="indicador-nome">Tempo médio de resolução</span>
            <small>Da abertura até resolver · {{ $indicadores['qtdResolvidos'] }} {{ $indicadores['qtdResolvidos'] === 1 ? 'chamado' : 'chamados' }}</small>
        </div>
        <div class="indicador">
            <span class="indicador-valor">{{ $indicadores['percentualPrazo'] === null ? '—' : $indicadores['percentualPrazo'] . '%' }}</span>
            <span class="indicador-nome">Resolvidos no prazo</span>
            <small>Prazos: alta {{ \App\Models\Chamado::PRAZO_HORAS['alta'] }}h · média {{ \App\Models\Chamado::PRAZO_HORAS['media'] }}h · baixa {{ \App\Models\Chamado::PRAZO_HORAS['baixa'] }}h</small>
        </div>
    </div>

    <form method="GET" action="{{ route('painel.index') }}" class="toolbar">
        <input type="search" name="busca" value="{{ request('busca') }}" placeholder="Pesquisar por protocolo, nome ou setor...">

        <select name="status">
            <option value="">Todos os status</option>
            <option value="aberto" @selected(request('status') === 'aberto')>Aberto</option>
            <option value="em_atendimento" @selected(request('status') === 'em_atendimento')>Em atendimento</option>
            <option value="resolvido" @selected(request('status') === 'resolvido')>Resolvido</option>
            <option value="atrasados" @selected(request('status') === 'atrasados')>Atrasados</option>
        </select>

        <select name="responsavel">
            <option value="">Todos os responsáveis</option>
            <option value="meus" @selected(request('responsavel') === 'meus')>Meus chamados</option>
            <option value="sem" @selected(request('responsavel') === 'sem')>Sem responsável</option>
            @foreach ($tecnicos as $tecnico)
                <option value="{{ $tecnico->id }}" @selected((string) $tecnico->id === request('responsavel'))>{{ $tecnico->name }}</option>
            @endforeach
        </select>

        <label class="campo-data">
            <span>De</span>
            <input type="date" name="de" value="{{ request('de') }}" max="{{ request('ate') }}">
        </label>

        <label class="campo-data">
            <span>Até</span>
            <input type="date" name="ate" value="{{ request('ate') }}" min="{{ request('de') }}">
        </label>

        <select name="ordem" aria-label="Ordenar">
            <option value="">Mais recentes primeiro</option>
            <option value="antigos" @selected(request('ordem') === 'antigos')>Mais antigos primeiro</option>
            <option value="prioridade" @selected(request('ordem') === 'prioridade')>Por prioridade</option>
        </select>

        <div class="toolbar-acoes">
            <button type="submit">Filtrar</button>
            @if (request()->hasAny(['busca', 'status', 'responsavel', 'de', 'ate', 'ordem', 'coluna']))
                <a href="{{ route('painel.index') }}" class="limpar">Limpar</a>
            @endif
        </div>
    </form>

    <div class="exportar">
        <span>{{ $chamados->total() }} {{ $chamados->total() === 1 ? 'chamado' : 'chamados' }} na lista</span>
        <a href="{{ route('painel.csv', request()->query()) }}" class="btn btn-secundario">Exportar planilha (CSV)</a>
        <a href="{{ route('painel.relatorio', request()->query()) }}" class="btn btn-secundario" target="_blank">Relatório para PDF</a>
    </div>

    @include('painel._graficos')

    <div class="table-wrap">
        @php
            // Cabeçalhos que ordenam a tabela (no servidor, valendo para todas as páginas).
            // 1º clique: a direção mais útil da coluna; clicar de novo inverte.
            $colunas = [
                'id'          => ['ID', 'desc'],
                'protocolo'   => ['Protocolo', 'asc'],
                'servidor'    => ['Servidor', 'asc'],
                'problema'    => ['Problema', 'asc'],
                'urgencia'    => ['Urgência', 'desc'],
                'status'      => ['Status', 'asc'],
                'responsavel' => ['Responsável', 'asc'],
                'aberto'      => ['Aberto em / prazo', 'desc'],
            ];

            [$colunaAtual, $direcaoAtual] = \App\Http\Controllers\PainelController::ordemDaTabela(request());

            // Sem clique no cabeçalho, a seta segue o campo "Ordem" dos filtros
            if ($colunaAtual === null && request('ordem') !== 'prioridade') {
                [$colunaAtual, $direcaoAtual] = ['aberto', request('ordem') === 'antigos' ? 'asc' : 'desc'];
            }
        @endphp

        <table>
            <thead>
                <tr>
                    @foreach ($colunas as $coluna => [$rotulo, $primeira])
                        @php
                            $ativa = $coluna === $colunaAtual;
                            $proxima = $ativa ? ($direcaoAtual === 'asc' ? 'desc' : 'asc') : $primeira;
                        @endphp
                        <th @class(['col-id' => $coluna === 'id']) @if ($ativa) aria-sort="{{ $direcaoAtual === 'asc' ? 'ascending' : 'descending' }}" @endif>
                            <a href="{{ request()->fullUrlWithQuery(['coluna' => $coluna, 'direcao' => $proxima, 'page' => null]) }}" class="ordenar">{{ $rotulo }}</a>
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @forelse ($chamados as $chamado)
                    <tr @class(['linha-atrasada' => $chamado->atrasado()])>
                        <td class="col-id">#{{ $chamado->id }}</td>
                        <td>
                            <a href="{{ route('painel.show', $chamado) }}">{{ $chamado->protocolo }}</a>
                        </td>
                        <td>
                            <strong>{{ $chamado->nome }}</strong><br>
                            <small>{{ $chamado->setor }} · {{ $chamado->local }}<br>{{ $chamado->telefone }}</small>
                        </td>
                        <td>
                            <strong>{{ ucfirst($chamado->tipo) }}</strong><br>
                            <small>{{ \Illuminate\Support\Str::limit($chamado->descricao, 80) }}</small>
                            @if ($chamado->equipamento)
                                <a href="{{ route('equipamentos.show', $chamado->equipamento) }}" class="patrimonio">{{ $chamado->equipamento->patrimonio }}</a>
                            @endif
                        </td>
                        <td>
                            <span class="badge urgencia-{{ $chamado->urgencia }}">{{ ucfirst($chamado->urgencia) }}</span>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('painel.status', $chamado) }}">
                                @csrf
                                @method('PATCH')
                                <select name="status" class="status-select status-{{ $chamado->status }}" onchange="this.form.submit()">
                                    <option value="aberto" @selected($chamado->status === 'aberto')>Aberto</option>
                                    <option value="em_atendimento" @selected($chamado->status === 'em_atendimento')>Em atendimento</option>
                                    <option value="resolvido" @selected($chamado->status === 'resolvido')>Resolvido</option>
                                </select>
                            </form>
                        </td>
                        <td>
                            <form method="POST" action="{{ route('painel.responsavel', $chamado) }}">
                                @csrf
                                @method('PATCH')
                                <select name="tecnico_id" class="responsavel-select" onchange="this.form.submit()">
                                    <option value="">Sem responsável</option>
                                    @foreach ($tecnicos as $tecnico)
                                        <option value="{{ $tecnico->id }}" @selected($chamado->tecnico_id == $tecnico->id)>{{ $tecnico->name }}</option>
                                    @endforeach
                                </select>
                            </form>
                        </td>
                        <td>
                            {{ $chamado->created_at->format('d/m/Y H:i') }}
                            @php $prazo = $chamado->situacaoPrazo(); @endphp
                            <span class="prazo {{ $prazo['classe'] }}">{{ $prazo['texto'] }}</span>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="vazio">Nenhum chamado encontrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials._paginacao', ['paginador' => $chamados])
@endsection