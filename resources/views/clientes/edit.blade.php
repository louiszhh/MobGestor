@extends('layouts.painel')

@section('titulo', 'Editar cliente')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Editar cliente</h1>
            <p>{{ $cliente->nome }}</p>
        </div>
    </div>

    <div class="cartao p-4">
        <form method="POST" action="{{ route('clientes.update', $cliente) }}">
            @csrf
            @method('PUT')
            @include('clientes._formulario', ['textoBotao' => 'Salvar alterações'])
        </form>
    </div>
@endsection
