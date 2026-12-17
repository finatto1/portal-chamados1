@extends('layouts.portal')

@section('titulo', 'Base de conhecimento')
@section('classe', 'wide')

@section('conteudo')
    <div class="titulo-acoes">
        <div>
            <h1>Base de conhecimento</h1>
            <p>Aparecem para o servidor em "Ajuda" e como sugestão ao abrir chamado.</p>
        </div>
        <div class="acoes-grupo">
            <a href="{{ route('ajuda.index') }}" class="btn btn-secundario">Ver como o servidor vê</a>
            <a href="{{ route('artigos.create') }}" class="btn">Novo artigo</a>
        </div>
    </div>

    @if (session('sucesso'))
        <div class="alert-success">{{ session('sucesso') }}</div>
    @endif

    <form method="GET" action="{{ route('artigos.index') }}" class="toolbar toolbar-simples toolbar-artigos">
        <input type="search" name="busca" value="{{ request('busca') }}" placeholder="Pesquisar por título, palavra-chave ou texto...">

        <select name="tipo" aria-label="Tipo de problema">
            <option value="">Todos os tipos</option>
            <option value="geral" @selected(request('tipo') === 'geral')>Gerais</option>
            @foreach ($tipos as $valor => $rotulo)
                <option value="{{ $valor }}" @selected(request('tipo') === $valor)>{{ $rotulo }}</option>
            @endforeach
        </select>

        <select name="ordem" aria-label="Ordenar">
            <option value="">Mais acessados primeiro</option>
            <option value="nao_ajudou" @selected(request('ordem') === 'nao_ajudou')>Mais "não resolveu"</option>
            <option value="recentes" @selected(request('ordem') === 'recentes')>Atualizados recentemente</option>
            <option value="titulo" @selected(request('ordem') === 'titulo')>Título</option>
        </select>

        <div class="toolbar-acoes">
            <button type="submit">Filtrar</button>
            @if (request()->hasAny(['busca', 'tipo', 'ordem']) && request()->query())
                <a href="{{ route('artigos.index') }}" class="limpar">Limpar</a>
            @endif
        </div>
    </form>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Artigo</th>
                    <th>Tipo</th>
                    <th>Acessos</th>
                    <th>Resolveu?</th>
                    <th>Atualizado</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @forelse ($artigos as $artigo)
                    <tr>
                        <td>
                            <a href="{{ route('ajuda.show', $artigo) }}" class="link-titulo">{{ $artigo->titulo }}</a>
                            @unless ($artigo->publicado)
                                <span class="badge badge-neutro">Rascunho</span>
                            @endunless
                            <br><small>{{ $artigo->resumo(90) }}</small>
                        </td>
                        <td>{{ $artigo->tipo ? $tipos[$artigo->tipo] ?? $artigo->tipo : 'Geral' }}</td>
                        <td><span class="contagem">{{ $artigo->visualizacoes }}</span></td>
                        <td>
                            @if (($pct = $artigo->aproveitamento()) !== null)
                                <span @class(['aproveitamento', 'aproveitamento-baixo' => $pct < 50])>{{ $pct }}% sim</span>
                                <br><small>{{ $artigo->util_sim }} sim · {{ $artigo->util_nao }} não</small>
                            @else
                                <small>Sem respostas</small>
                            @endif
                        </td>
                        <td>{{ $artigo->updated_at->format('d/m/Y') }}</td>
                        <td class="acoes-linha">
                            <a href="{{ route('artigos.edit', $artigo) }}">Editar</a>
                            <form method="POST" action="{{ route('artigos.destroy', $artigo) }}" data-confirmar="{{ $artigo->titulo }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="link-perigo">Excluir</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="vazio">
                            Nenhum artigo encontrado.
                            <a href="{{ route('artigos.create') }}">Escrever o primeiro</a>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @include('partials._paginacao', ['paginador' => $artigos])

    <script>
        // Confirma antes de excluir (o título vem de data-, sem montar JS com texto do usuário)
        document.querySelectorAll('form[data-confirmar]').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                if (!confirm('Excluir o artigo "' + form.dataset.confirmar + '"?')) e.preventDefault();
            });
        });
    </script>
@endsection
