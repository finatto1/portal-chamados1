@extends('layouts.portal')

@section('titulo', 'Consultar chamado')

@section('conteudo')
    <h1>Consultar chamado</h1>
    <p>Digite o número do protocolo para acompanhar o atendimento.</p>

    <form method="GET" action="{{ route('chamados.consultar') }}" class="card">
        <label for="protocolo">Número do protocolo</label>
        <input type="text" id="protocolo" name="protocolo" value="{{ $protocolo }}" placeholder="Ex.: CH-2026-A1B2C3" required>

        <button type="submit">Consultar</button>
    </form>

    @if ($naoEncontrado)
        <div class="alert-error" style="margin-top: 20px;">
            Nenhum chamado encontrado com o protocolo <strong>{{ $protocolo }}</strong>. Confira o número e tente novamente.
        </div>
    @endif

    @if ($chamado)
        @php
            $etapas = ['aberto' => 'Aberto', 'em_atendimento' => 'Em atendimento', 'resolvido' => 'Resolvido'];
            $atual = array_search($chamado->status, array_keys($etapas));
        @endphp

        <div class="card" style="margin-top: 20px;">
            <div class="protocolo">{{ $chamado->protocolo }}</div>

            <div class="etapas">
                @foreach ($etapas as $chave => $rotulo)
                    <div class="etapa @if ($loop->index <= $atual) ativa @endif">
                        <span class="bolinha">{{ $loop->iteration }}</span>
                        <span>{{ $rotulo }}</span>
                    </div>
                @endforeach
            </div>

            <dl>
                <dt>Servidor</dt>
                <dd>{{ $chamado->nome }} ({{ $chamado->setor }})</dd>

                <dt>Tipo / Urgência</dt>
                <dd>{{ ucfirst($chamado->tipo) }} · {{ ucfirst($chamado->urgencia) }}</dd>

                <dt>Responsável</dt>
                <dd>{{ $chamado->tecnico->name ?? 'Aguardando atribuição' }}</dd>

                @if ($chamado->equipamento)
                    <dt>Equipamento</dt>
                    <dd>{{ $chamado->equipamento->descricao }} · patrimônio {{ $chamado->equipamento->patrimonio }}</dd>
                @endif

                @if ($chamado->resolvido_em)
                    <dt>Resolvido em</dt>
                    <dd>{{ $chamado->resolvido_em->format('d/m/Y H:i') }}</dd>
                @else
                    <dt>Previsão de atendimento</dt>
                    <dd>Até {{ $chamado->prazo()->format('d/m/Y H:i') }}</dd>
                @endif

                <dt>Descrição</dt>
                <dd>{{ $chamado->descricao }}</dd>

                <dt>Aberto em</dt>
                <dd>{{ $chamado->created_at->format('d/m/Y H:i') }}</dd>

                <dt>Última atualização</dt>
                <dd>{{ $chamado->updated_at->format('d/m/Y H:i') }}</dd>
            </dl>
            @include('chamados._anexos')
            <h3 class="subtitulo">Andamento</h3>
            @include('chamados._historico', ['chamado' => $chamado, 'mostrarAutor' => false])
        </div>
    @endif

    <p class="link-extra"><a href="{{ route('chamados.create') }}">Abrir um novo chamado</a></p>
@endsection