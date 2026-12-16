@extends('layouts.portal')

@section('titulo', 'Entrar')
@section('classe', 'estreito')

@section('conteudo')
    <div class="centro">
        <div class="selo">@include('layouts._icone')</div>
        <h1>Portal de Chamados da TI</h1>
        <p>Entre para abrir e acompanhar seus chamados.</p>
    </div>

    @if (session('status'))
        <div class="alert-success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert-error">
            E-mail ou senha incorretos. Confira os dados e tente novamente.
        </div>
    @endif

    <form method="POST" action="{{ route('login') }}" class="card">
        @csrf

        <label for="email">E-mail</label>
        <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">

        <label for="password">Senha</label>
        <input type="password" id="password" name="password" required autocomplete="current-password">

        <label class="check">
            <input type="checkbox" id="mostrarSenha">
            Mostrar senha
        </label>

        <label class="check">
            <input type="checkbox" name="remember">
            Manter conectado
        </label>

        <button type="submit">Entrar</button>
    </form>

    <p class="link-extra"><a href="{{ route('register') }}">Ainda não tem conta? Cadastre-se</a></p>
    
    <script>
        document.getElementById('mostrarSenha').addEventListener('change', function () {
            document.getElementById('password').type = this.checked ? 'text' : 'password';
        });
    </script>
@endsection