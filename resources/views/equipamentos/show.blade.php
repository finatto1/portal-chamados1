@extends('layouts.portal')

@section('titulo', 'Equipamento ' . $equipamento->patrimonio)
@section('classe', 'medio')

@section('conteudo')
    <a href="{{ route('equipamentos.index') }}" class="voltar">← Voltar aos equipamentos</a>

    <div class="titulo-acoes">
        <div>
            <h1>{{ $equipamento->descricao }}</h1>
            <p>Patrimônio <span class="patrimonio patrimonio-grande">{{ $equipamento->patrimonio }}</span></p>
        </div>
        <a href="{{ route('equipamentos.edit', $equipamento) }}" class="btn btn-secundario">Editar</a>
    </div>

    @if (session('sucesso'))
        <div class="alert-success">{{ session('sucesso') }}</div>
    @endif

    <div class="card">
        <dl>
            <dt>Tipo</dt>
            <dd>{{ $equipamento->tipoLegivel() }}</dd>

            <dt>Situação</dt>
            <dd>{{ $equipamento->ativo ? 'Em uso' : 'Desativado' }}</dd>

            <dt>Secretaria/setor</dt>
            <dd>{{ $equipamento->setor ?: '—' }}</dd>

            <dt>Local/sala</dt>
            <dd>{{ $equipamento->local ?: '—' }}</dd>

            @if ($equipamento->observacoes)
                <dt>Observações</dt>
                <dd>{{ $equipamento->observacoes }}</dd>
            @endif

            <dt>Chamados</dt>
            <dd>{{ $chamados->total() }} {{ $chamados->total() === 1 ? 'chamado' : 'chamados' }} ligados a este equipamento</dd>
        </dl>
    </div>

    <h3 class="subtitulo" style="margin-top: 28px;">Histórico de chamados</h3>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Protocolo</th>
                    <th>Aberto em</th>
                    <th>Problema</th>
                    <th>Status</th>
                    <th>Responsável</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($chamados as $chamado)
                    <tr>
                        <td><a href="{{ route('painel.show', $chamado) }}">{{ $chamado->protocolo }}</a></td>
                        <td>{{ $chamado->created_at->format('d/m/Y H:i') }}</td>
                        <td>
                            <strong>{{ ucfirst($chamado->tipo) }}</strong><br>
                            <small>{{ \Illuminate\Support\Str::limit($chamado->descricao, 70) }}</small>
                        </td>
                        <td><span class="badge status-{{ $chamado->status }}">{{ str_replace('_', ' ', ucfirst($chamado->status)) }}</span></td>
                        <td>{{ $chamado->tecnico->name ?? '—' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="vazio">Nenhum chamado ligado a este equipamento ainda.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials._paginacao', ['paginador' => $chamados])
@endsection
