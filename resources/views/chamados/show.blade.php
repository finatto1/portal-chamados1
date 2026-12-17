@extends('layouts.portal')

@section('titulo', 'Chamado ' . $chamado->protocolo)

@section('conteudo')
    <h1>Chamado registrado</h1>
    <p>Guarde o número do protocolo para acompanhar o atendimento.</p>

    <div class="card">
        <div class="protocolo">{{ $chamado->protocolo }}</div>

        <dl>
            <dt>Status</dt>
            <dd>{{ str_replace('_', ' ', ucfirst($chamado->status)) }}</dd>

            <dt>Servidor</dt>
            <dd>{{ $chamado->nome }} ({{ $chamado->setor }})</dd>

            <dt>Contato</dt>
            <dd>{{ $chamado->telefone }} · {{ $chamado->local }}</dd>

            <dt>Tipo / Urgência</dt>
            <dd>{{ ucfirst($chamado->tipo) }} · {{ ucfirst($chamado->urgencia) }}</dd>

            @if ($chamado->equipamento)
                <dt>Equipamento</dt>
                <dd>{{ $chamado->equipamento->descricao }} · patrimônio {{ $chamado->equipamento->patrimonio }}</dd>
            @endif

            <dt>Descrição</dt>
            <dd>{{ $chamado->descricao }}</dd>

            <dt>Aberto em</dt>
            <dd>{{ $chamado->created_at->format('d/m/Y H:i') }}</dd>
        </dl>
        @include('chamados._anexos')
        <a href="{{ route('chamados.consultar', ['protocolo' => $chamado->protocolo]) }}" class="btn">Acompanhar andamento</a>
        <a href="{{ route('chamados.create') }}" class="btn">Abrir novo chamado</a>
    </div>
@endsection