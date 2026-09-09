@extends('layouts.painel')

@section('titulo', 'Editar projeto')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Editar projeto</h1>
            <p>{{ $projeto->nome }} &middot; {{ $projeto->cliente->nome }}</p>
        </div>
    </div>

    <div class="cartao p-4">
        <form method="POST" action="{{ route('projetos.update', $projeto) }}">
            @csrf
            @method('PUT')
            @include('projetos._formulario', [
                'textoBotao' => 'Salvar alterações',
                'urlCancelar' => route('projetos.show', $projeto),
            ])
        </form>
    </div>
@endsection
