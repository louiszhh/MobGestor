@extends('layouts.acesso')

@section('titulo', 'Verificar e-mail')

@section('conteudo')
    <h1 class="acesso__titulo">Verifique seu e-mail</h1>
    <p class="acesso__subtitulo">Enviamos um link de verificação para o seu endereço de e-mail.</p>

    @if (session('resent'))
        <div class="alert alert-success">
            Um novo link de verificação foi enviado para o seu e-mail.
        </div>
    @endif

    <p class="acesso__subtitulo">
        Antes de continuar, confira sua caixa de entrada. Se não recebeu o e-mail, solicite outro abaixo.
    </p>

    <form method="POST" action="{{ route('verification.resend') }}">
        @csrf
        <div class="acesso__acoes">
            <button type="submit" class="btn btn-primary">Reenviar link de verificação</button>
        </div>
    </form>

    <div class="acesso__rodape">
        <a href="{{ route('login') }}">Voltar para o login</a>
    </div>
@endsection
