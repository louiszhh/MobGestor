@extends('layouts.painel')

@section('titulo', 'Novo cliente')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Novo cliente</h1>
            <p>Cadastro de cliente (RF18).</p>
        </div>
    </div>

    <div class="cartao p-4">
        <form method="POST" action="{{ route('clientes.store') }}">
            @csrf
            @include('clientes._formulario', ['textoBotao' => 'Cadastrar cliente'])
        </form>
    </div>
@endsection
