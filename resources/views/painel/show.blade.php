@extends('layouts.portal')

@section('titulo', 'Chamado ' . $chamado->protocolo)
@section('classe', 'medio')

@section('conteudo')
    <a href="{{ route('painel.index') }}" class="voltar">← Voltar ao painel</a>

    <h1>{{ $chamado->protocolo }}</h1>
    <p>Aberto em {{ $chamado->created_at->format('d/m/Y H:i') }}</p>

    @if (session('sucesso'))
        <div class="alert-success">{{ session('sucesso') }}</div>
    @endif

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

    <div class="card">
        <div>
            <span class="badge status-{{ $chamado->status }}">{{ str_replace('_', ' ', ucfirst($chamado->status)) }}</span>
            <span class="badge urgencia-{{ $chamado->urgencia }}">{{ ucfirst($chamado->urgencia) }}</span>
        </div>

        <dl>
            <dt>Servidor</dt>
            <dd>{{ $chamado->nome }}</dd>

            <dt>Secretaria/setor</dt>
            <dd>{{ $chamado->setor }}</dd>

            <dt>Contato</dt>
            <dd>{{ $chamado->telefone }} · {{ $chamado->local }}</dd>

            <dt>Tipo do problema</dt>
            <dd>{{ ucfirst($chamado->tipo) }}</dd>

            <dt>Responsável</dt>
            <dd>{{ $chamado->tecnico->name ?? 'Sem responsável' }}</dd>

            @php $prazo = $chamado->situacaoPrazo(); @endphp
            <dt>Prazo</dt>
            <dd>
                {{ $chamado->prazo()->format('d/m/Y H:i') }}
                ({{ \App\Models\Chamado::PRAZO_HORAS[$chamado->urgencia] }}h para urgência {{ $chamado->urgencia === 'media' ? 'média' : $chamado->urgencia }})
                <span class="prazo {{ $prazo['classe'] }}">{{ $prazo['texto'] }}</span>
            </dd>

            @if ($chamado->resolvido_em)
                <dt>Resolvido em</dt>
                <dd>{{ $chamado->resolvido_em->format('d/m/Y H:i') }} · levou {{ \App\Models\Chamado::duracao($chamado->minutosAteResolver()) }}</dd>
            @endif

            <dt>Descrição</dt>
            <dd>{{ $chamado->descricao }}</dd>
        </dl>
        @include('chamados._anexos')
    </div>
    
    <div class="card" style="margin-top: 20px;">
        <h3 class="subtitulo">Responsável</h3>

        <form method="POST" action="{{ route('painel.responsavel', $chamado) }}" class="form-linha">
            @csrf
            @method('PATCH')
            <select name="tecnico_id">
                <option value="">Sem responsável</option>
                @foreach ($tecnicos as $tecnico)
                    <option value="{{ $tecnico->id }}" @selected($chamado->tecnico_id == $tecnico->id)>{{ $tecnico->name }}</option>
                @endforeach
            </select>
            <button type="submit">Salvar</button>
        </form>

        @if ((int) $chamado->tecnico_id !== auth()->id())
            <form method="POST" action="{{ route('painel.responsavel', $chamado) }}">
                @csrf
                @method('PATCH')
                <input type="hidden" name="tecnico_id" value="{{ auth()->id() }}">
                <button type="submit">Assumir este chamado</button>
            </form>
        @endif
    </div>

    <div class="card" style="margin-top: 20px;">
        <h3 class="subtitulo">Histórico</h3>
        @include('chamados._historico', ['chamado' => $chamado, 'mostrarAutor' => true])
    </div>

    <form method="POST" action="{{ route('painel.responder', $chamado) }}" class="card" style="margin-top: 20px;">
        @csrf
        <h3 class="subtitulo">Responder</h3>

        <label for="mensagem">Resposta para o servidor</label>
        <textarea id="mensagem" name="mensagem" rows="4" required>{{ old('mensagem') }}</textarea>

        <label for="status">Status do chamado</label>
        <select id="status" name="status" required>
            @foreach (['aberto' => 'Aberto', 'em_atendimento' => 'Em atendimento', 'resolvido' => 'Resolvido'] as $valor => $rotulo)
                <option value="{{ $valor }}" @selected(old('status', $chamado->status) === $valor)>{{ $rotulo }}</option>
            @endforeach
        </select>

        <button type="submit">Registrar resposta</button>
    </form>
@endsection