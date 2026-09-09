@extends('layouts.painel')

@section('titulo', 'Novo projeto')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Novo projeto</h1>
            {{-- RF19 --}}
            <p>Preencha as informações abaixo para criar um novo projeto.</p>
        </div>
    </div>

    @include('projetos._passos', ['atual' => 1])

    <div class="cartao p-4 mt-3">
        <form method="POST" action="{{ route('projetos.store') }}">
            @csrf
            @include('projetos._formulario', ['textoBotao' => 'Próximo: ambientes'])
        </form>
    </div>
@endsection
