@extends('layouts.painel')

@section('titulo', 'Novo material')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Novo material</h1>
            {{-- RF01 a RF10 --}}
            <p>Cadastro de material.</p>
        </div>
    </div>

    <div class="cartao p-4">
        <form method="POST" action="{{ route('materiais.store') }}">
            @csrf
            @include('materiais._formulario', ['textoBotao' => 'Cadastrar material'])
        </form>
    </div>
@endsection
