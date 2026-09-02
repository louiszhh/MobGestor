@extends('layouts.acesso')

@section('titulo', 'Confirmar senha')

@section('conteudo')
    <h1 class="acesso__titulo">Confirmar senha</h1>
    <p class="acesso__subtitulo">Confirme sua senha para continuar.</p>

    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf

        <div class="acesso__campo">
            <label for="password">Senha</label>
            <input id="password" type="password" name="password"
                   class="form-control @error('password') is-invalid @enderror"
                   required autocomplete="current-password">
            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="acesso__acoes">
            <button type="submit" class="btn btn-primary">Confirmar</button>
        </div>

        @if (Route::has('password.request'))
            <div class="acesso__links-extra">
                <a href="{{ route('password.request') }}">Esqueceu a senha?</a>
            </div>
        @endif
    </form>
@endsection
