@extends('layouts.painel')

@section('titulo', $projeto->nome)

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>{{ $projeto->nome }}</h1>
            <p>{{ $projeto->cliente->nome }} &middot; {{ $projeto->rotuloStatus() }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('producao.show', $projeto) }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
                @include('layouts.partials.icone', ['nome' => 'producao']) Abrir checklist
            </a>
        </div>
    </div>

    <div class="painel-detalhe mt-1">
        <div class="cartao p-4">
            <h2 class="h6 mb-3">Dados do projeto</h2>
            <dl class="lista-dados">
                <div><dt>Cliente</dt><dd>{{ $projeto->cliente->nome }}</dd></div>
                <div><dt>Tipo de imóvel</dt><dd>{{ $projeto->tipo_imovel }}</dd></div>
                <div><dt>Situação</dt><dd>{{ $projeto->rotuloStatus() }}</dd></div>
                <div><dt>Previsão de entrega</dt><dd>{{ $projeto->previsao_entrega?->format('d/m/Y') ?: '-' }}</dd></div>
            </dl>
            @if ($projeto->descricao)
                <p class="mt-3 mb-0 text-muted">{{ $projeto->descricao }}</p>
            @endif
        </div>

        <div class="cartao p-4">
            <h2 class="h6 mb-3">Ambientes</h2>
            <ul class="mb-0 ps-3">
                @forelse ($projeto->ambientes as $ambiente)
                    <li>{{ $ambiente->nome }}@if ($ambiente->descricao) <span class="text-muted">&ndash; {{ $ambiente->descricao }}</span>@endif</li>
                @empty
                    <li class="text-muted">Nenhum ambiente cadastrado.</li>
                @endforelse
            </ul>
        </div>
    </div>

    <h2 class="h6 mt-4">Materiais do projeto</h2>
    {{-- RF29: mesma listagem de materiais do RF22, em modo leitura. --}}
    @include('projetos.partials.materiais-lista')
@endsection
