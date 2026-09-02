@extends('layouts.acesso')

@section('titulo', 'Recuperar senha')

@section('conteudo')
    <h1 class="acesso__titulo">Recuperar senha</h1>
    <p class="acesso__subtitulo">Enviaremos um link de redefinição para o seu e-mail.</p>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <form method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="acesso__campo">
            <label for="email">E-mail</label>
            <input id="email" type="email" name="email" value="{{ old('email') }}"
                   class="form-control @error('email') is-invalid @enderror"
                   required autocomplete="email" autofocus>
            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>

        <div class="acesso__acoes">
            <button type="submit" class="btn btn-primary">Enviar link de redefinição</button>
        </div>
    </form>

    <div class="acesso__rodape">
        <a href="{{ route('login') }}">Voltar para o login</a>
    </div>
@endsection
