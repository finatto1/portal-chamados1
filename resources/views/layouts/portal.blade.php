<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('titulo', 'Portal de Chamados')</title>
    <link rel="stylesheet" href="{{ asset('css/portal.css') }}">
</head>
<body>
    @auth
        <header class="topo">
            <div class="topo-conteudo">
                <strong>Portal de Chamados</strong>

                <nav>
                    @if (auth()->user()->perfil === 'ti')
                        <a href="{{ route('painel.index') }}">Painel</a>
                    @else
                        <a href="{{ route('chamados.create') }}">Novo chamado</a>
                        <a href="{{ route('chamados.meus') }}">Meus chamados</a>
                    @endif

                    <span>{{ auth()->user()->name }}</span>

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