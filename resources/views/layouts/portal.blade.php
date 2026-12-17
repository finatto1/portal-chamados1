<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('titulo', 'Portal de Chamados')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Instrument+Sans:wght@400;500;600;700&family=JetBrains+Mono:wght@600;700&display=swap">
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
</head>
<body>
    @auth
        @php
            $iniciais = collect(explode(' ', auth()->user()->name))
                ->filter()
                ->take(2)
                ->map(fn ($parte) => mb_strtoupper(mb_substr($parte, 0, 1)))
                ->join('');
        @endphp

        <header class="topo">
            <div class="topo-conteudo">
                <a href="{{ route('dashboard') }}" class="marca">
                    <span class="marca-icone">@include('layouts._icone')</span>
                    <span>
                        Portal de Chamados
                        <small>{{ auth()->user()->perfil === 'ti' ? 'Equipe de TI' : 'Área do servidor' }}</small>
                    </span>
                </a>

                <nav>
                    @if (auth()->user()->perfil === 'ti')
                        <a href="{{ route('painel.index') }}" @class(['ativo' => request()->routeIs('painel.*') && ! request()->routeIs('painel.create')])>Painel</a>
                        <a href="{{ route('painel.create') }}" @class(['ativo' => request()->routeIs('painel.create')])>Novo chamado</a>
                        <a href="{{ route('equipamentos.index') }}" @class(['ativo' => request()->routeIs('equipamentos.*')])>Equipamentos</a>
                        <a href="{{ route('respostas.index') }}" @class(['ativo' => request()->routeIs('respostas.*')])>Respostas prontas</a>
                        <a href="{{ route('artigos.index') }}" @class(['ativo' => request()->routeIs('artigos.*', 'ajuda.*')])>Base de conhecimento</a>
                    @else
                        <a href="{{ route('chamados.create') }}" @class(['ativo' => request()->routeIs('chamados.create', 'chamados.show')])>Novo chamado</a>
                        <a href="{{ route('chamados.meus') }}" @class(['ativo' => request()->routeIs('chamados.meus', 'chamados.consultar')])>Meus chamados</a>
                        <a href="{{ route('ajuda.index') }}" @class(['ativo' => request()->routeIs('ajuda.*')])>Ajuda</a>
                    @endif

                    <span class="usuario">
                        <span class="avatar">{{ $iniciais }}</span>
                        <span>{{ auth()->user()->name }}</span>
                    </span>

                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">Sair</button>
                    </form>
                </nav>
            </div>
        </header>
    @endauth

    <main class="container @yield('classe')">
        @yield('conteudo')
    </main>
</body>
</html>
