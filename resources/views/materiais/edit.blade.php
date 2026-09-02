@extends('layouts.painel')

@section('titulo', 'Editar material')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Editar material</h1>
            <p>{{ $material->nome }}</p>
        </div>
    </div>

    <div class="cartao p-4">
        <form method="POST" action="{{ route('materiais.update', $material) }}">
            @csrf
            @method('PUT')
            @include('materiais._formulario', ['textoBotao' => 'Salvar alterações'])
        </form>
    </div>
@endsection
