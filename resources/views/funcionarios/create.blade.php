@extends('layouts.painel')

@section('titulo', 'Novo funcionário')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Novo funcionário</h1>
            <p>Cadastro de funcionário (RF25).</p>
        </div>
    </div>

    <div class="cartao p-4">
        <form method="POST" action="{{ route('funcionarios.store') }}">
            @csrf
            @include('funcionarios._formulario', ['textoBotao' => 'Cadastrar funcionário'])
        </form>
    </div>
@endsection
