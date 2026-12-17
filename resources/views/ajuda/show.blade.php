@extends('layouts.portal')

@section('titulo', $artigo->titulo)
@section('classe', 'medio')

@section('conteudo')
    <a href="{{ route('ajuda.index') }}" class="voltar">← Voltar à ajuda</a>

    @if (session('sucesso'))
        <div class="alert-success">{{ session('sucesso') }}</div>
    @endif

    <article class="card artigo">
        <span class="artigo-tipo">{{ $artigo->tipo ? $tipos[$artigo->tipo] ?? $artigo->tipo : 'Geral' }}</span>
        @unless ($artigo->publicado)
            <span class="badge badge-neutro">Rascunho: só a TI vê</span>
        @endunless

        <h1>{{ $artigo->titulo }}</h1>

        {{-- Texto escapado; as quebras de linha aparecem pelo CSS (white-space: pre-line) --}}
        <div class="artigo-texto">{{ $artigo->conteudo }}</div>

        <small class="artigo-rodape">Atualizado em {{ $artigo->updated_at->format('d/m/Y') }}</small>

        @if (auth()->user()->perfil === 'ti')
            <div class="artigo-ti">
                <span>{{ $artigo->visualizacoes }} acessos · {{ $artigo->util_sim }} resolveu · {{ $artigo->util_nao }} não resolveu</span>
                <a href="{{ route('artigos.edit', $artigo) }}" class="btn btn-secundario">Editar artigo</a>
            </div>
        @endif
    </article>

    @if ($artigo->publicado)
        <div class="card avaliar-artigo">
            @if ($avaliado === 'sim')
                <strong>Que bom que resolveu!</strong>
                <span>Obrigado por avisar. Isso ajuda a TI a melhorar os artigos.</span>
            @elseif ($avaliado === 'nao')
                <strong>Obrigado por avisar.</strong>
                <span>Vamos melhorar este artigo. Enquanto isso, a equipe de TI pode ajudar.</span>
                @if (auth()->user()->perfil !== 'ti')
                    <a href="{{ route('chamados.create', array_filter(['tipo' => $artigo->tipo])) }}" class="btn">Abrir chamado</a>
                @endif
            @else
                <strong>Isso resolveu o seu problema?</strong>
                <form method="POST" action="{{ route('ajuda.avaliar', $artigo) }}" class="avaliar-botoes">
                    @csrf
                    <button type="submit" name="util" value="sim">Sim, resolveu</button>
                    <button type="submit" name="util" value="nao" class="btn-secundario">Não resolveu</button>
                </form>
            @endif
        </div>
    @endif

    @if ($relacionados->isNotEmpty())
        <h3 class="subtitulo" style="margin-top: 28px;">Veja também</h3>
        <div class="lista-artigos">
            @foreach ($relacionados as $r)
                <a href="{{ route('ajuda.show', $r) }}" class="card artigo-item">
                    <strong>{{ $r->titulo }}</strong>
                    <small>{{ $r->resumo(100) }}</small>
                </a>
            @endforeach
        </div>
    @endif
@endsection
