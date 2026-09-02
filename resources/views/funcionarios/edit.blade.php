@extends('layouts.painel')

@section('titulo', 'Editar funcionário')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Editar funcionário</h1>
            <p>{{ $funcionario->nome }}</p>
        </div>
    </div>

    <div class="cartao p-4">
        <form method="POST" action="{{ route('funcionarios.update', $funcionario) }}">
            @csrf
            @method('PUT')
            @include('funcionarios._formulario', ['textoBotao' => 'Salvar alterações'])
        </form>
    </div>
@endsection
