@extends('layouts.acesso')

@section('titulo', 'Entrar')

@section('conteudo')
    <h1 class="acesso__titulo">Entrar</h1>
    <p class="acesso__subtitulo">Acesse o painel da sua marcenaria.</p>

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="acesso__campo">
            <label for="email">E-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror"
                   required autocomplete="email" autofocus>
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="acesso__campo">
            <label for="password">Senha</label>
            <input id="password" type="password" name="password"
                   class="form-control @error('password') is-invalid @enderror"
                   required autocomplete="current-password">
            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="form-check">
            <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
            <label class="form-check-label" for="remember">Manter conectado</label>
        </div>

        <div class="acesso__acoes">
            <button type="submit" class="btn btn-primary">Entrar</button>
        </div>

        @if (Route::has('password.request'))
            <div class="acesso__links-extra">
                <a href="{{ route('password.request') }}">Esqueceu a senha?</a>
            </div>
        @endif
    </form>

    @if (Route::has('register'))
        <div class="acesso__rodape">
            Ainda não tem conta? <a href="{{ route('register') }}">Cadastre-se</a>
        </div>
    @endif
@endsection
