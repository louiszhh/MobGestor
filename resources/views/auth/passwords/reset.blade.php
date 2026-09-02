@extends('layouts.acesso')

@section('titulo', 'Redefinir senha')

@section('conteudo')
    <h1 class="acesso__titulo">Redefinir senha</h1>
    <p class="acesso__subtitulo">Escolha uma nova senha para a sua conta.</p>

    <form method="POST" action="{{ route('password.update') }}">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">

        <div class="acesso__campo">
            <label for="email">E-mail</label>
            <input id="email" type="email" name="email" value="{{ $email ?? old('email') }}"
                   class="form-control @error('email') is-invalid @enderror"
                   required autocomplete="email" autofocus>
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="acesso__campo">
            <label for="password">Nova senha</label>
            <input id="password" type="password" name="password"
                   class="form-control @error('password') is-invalid @enderror"
                   required autocomplete="new-password">
            @error('password') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="acesso__campo">
            <label for="password-confirm">Confirmar nova senha</label>
            <input id="password-confirm" type="password" name="password_confirmation"
                   class="form-control" required autocomplete="new-password">
        </div>

        <div class="acesso__acoes">
            <button type="submit" class="btn btn-primary">Redefinir senha</button>
        </div>
    </form>
@endsection
