@extends('layouts.portal')

@section('titulo', 'Meus chamados')
@section('classe', 'medio')

@section('conteudo')
    <h1>Meus chamados</h1>
    <p>Acompanhe os chamados que você abriu.</p>

    <a href="{{ route('chamados.create') }}" class="btn">Abrir novo chamado</a>

    <div class="table-wrap" style="margin-top: 20px;">
        <table>
            <thead>
                <tr>
                    <th>Protocolo</th>
                    <th>Problema</th>
                    <th>Urgência</th>
                    <th>Status</th>
                    <th>Aberto em</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($chamados as $chamado)
                    <tr>
                        <td>
                            <a href="{{ route('chamados.consultar', ['protocolo' => $chamado->protocolo]) }}">{{ $chamado->protocolo }}</a>
                        </td>
                        <td>
                            <strong>{{ ucfirst($chamado->tipo) }}</strong><br>
                            <small>{{ \Illuminate\Support\Str::limit($chamado->descricao, 60) }}</small>
                        </td>
                        <td><span class="badge urgencia-{{ $chamado->urgencia }}">{{ ucfirst($chamado->urgencia) }}</span></td>
                        <td><span class="badge status-{{ $chamado->status }}">{{ str_replace('_', ' ', ucfirst($chamado->status)) }}</span></td>
                        <td>{{ $chamado->created_at->format('d/m/Y H:i') }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="vazio">Você ainda não abriu nenhum chamado.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection