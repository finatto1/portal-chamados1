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

    <form method="GET" action="{{ route('painel.index') }}" class="toolbar">
        <input type="search" name="busca" value="{{ request('busca') }}" placeholder="Pesquisar por protocolo, nome ou setor...">

        <select name="status">
            <option value="">Todos os status</option>
            <option value="aberto" @selected(request('status') === 'aberto')>Aberto</option>
            <option value="em_atendimento" @selected(request('status') === 'em_atendimento')>Em atendimento</option>
            <option value="resolvido" @selected(request('status') === 'resolvido')>Resolvido</option>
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
            @if (request()->hasAny(['busca', 'status', 'responsavel', 'de', 'ate', 'ordem']))
                <a href="{{ route('painel.index') }}" class="limpar">Limpar</a>
            @endif
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Protocolo</th>
                    <th>Servidor</th>
                    <th>Problema</th>
                    <th>Urgência</th>
                    <th>Status</th>
                    <th>Responsável</th>
                    <th>Aberto em</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($chamados as $chamado)
                    <tr>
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
                        <td>{{ $chamado->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="vazio">Nenhum chamado encontrado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection