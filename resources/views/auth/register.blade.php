@extends('layouts.acesso')

@section('titulo', 'Criar conta')

@section('conteudo')
    <h1 class="acesso__titulo">Criar conta</h1>
    <p class="acesso__subtitulo">Cadastre-se para começar a usar o MobGestor.</p>

    <form method="POST" action="{{ route('register') }}">
        @csrf

        <div class="acesso__campo">
            <label for="name">Nome</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}"
                   class="form-control @error('name') is-invalid @enderror"
                   required autocomplete="name" autofocus>
            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="acesso__campo">
            <label for="email">E-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror"
                   required autocomplete="email">
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="acesso__campo">
            <label for="password">Senha</label>
            <input id="password" type="password" name="password"
                   class="form-control @error('password') is-invalid @enderror"
                   required autocomplete="new-password">
            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="acesso__campo">
            <label for="password-confirm">Confirmar senha</label>
            <input id="password-confirm" type="password" name="password_confirmation"
                   class="form-control" required autocomplete="new-password">
        </div>

        <div class="acesso__acoes">
            <button type="submit" class="btn btn-primary">Criar conta</button>
        </div>
    </form>

    <div class="acesso__rodape">
        Já tem conta? <a href="{{ route('login') }}">Entrar</a>
    </div>
@endsection
