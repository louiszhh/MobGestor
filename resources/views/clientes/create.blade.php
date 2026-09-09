@extends('layouts.painel')

@section('titulo', 'Novo cliente')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Novo cliente</h1>
            {{-- RF18 --}}
            <p>Cadastro de cliente.</p>
        </div>
    </div>

    <div class="cartao p-4">
        <form method="POST" action="{{ route('clientes.store') }}">
            @csrf
            @include('clientes._formulario', ['textoBotao' => 'Cadastrar cliente'])
        </form>
    </div>
@endsection
