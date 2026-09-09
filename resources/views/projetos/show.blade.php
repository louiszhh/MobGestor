@extends('layouts.painel')

@section('titulo', $projeto->nome)

@php
    $abas = [
        'resumo' => 'Resumo',
        'ambientes' => 'Ambientes',
    ];
@endphp

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>{{ $projeto->nome }}</h1>
            <p>{{ $projeto->cliente->nome }} &middot; {{ $projeto->tipo_imovel }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('projetos.edit', $projeto) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                @include('layouts.partials.icone', ['nome' => 'lapis']) Editar
            </a>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <nav class="abas">
        @foreach ($abas as $chave => $rotulo)
            <a href="{{ route('projetos.show', ['projeto' => $projeto, 'aba' => $chave]) }}"
               @class(['abas__item', 'abas__item--ativo' => $aba === $chave])>{{ $rotulo }}</a>
        @endforeach
    </nav>

    @if ($aba === 'ambientes')
        <div class="cartao mt-3">
            <div class="barra-ferramentas justify-content-between">
                <strong>{{ $projeto->ambientes->count() }} ambiente(s)</strong>
                <a href="{{ route('projetos.ambientes', $projeto) }}" class="btn btn-outline-primary btn-sm">Gerenciar ambientes</a>
            </div>
            <div class="table-responsive">
                <table class="tabela">
                    <thead><tr><th>Ambiente</th><th>Descrição</th></tr></thead>
                    <tbody>
                        @forelse ($projeto->ambientes as $ambiente)
                            <tr><td>{{ $ambiente->nome }}</td><td>{{ $ambiente->descricao ?: '-' }}</td></tr>
                        @empty
                            <tr><td colspan="2" class="tabela-vazia">Nenhum ambiente cadastrado.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @else
        <div class="painel-detalhe mt-3">
            <div class="cartao p-4">
                <h2 class="h6 mb-3">Dados do projeto</h2>
                <dl class="lista-dados">
                    <div><dt>Cliente</dt><dd>{{ $projeto->cliente->nome }}</dd></div>
                    <div><dt>Tipo de imóvel</dt><dd>{{ $projeto->tipo_imovel }}</dd></div>
                    <div><dt>Situação</dt><dd>{{ $projeto->rotuloStatus() }}</dd></div>
                    <div><dt>Data de início</dt><dd>{{ $projeto->data_inicio?->format('d/m/Y') ?: '-' }}</dd></div>
                    <div><dt>Previsão de entrega</dt><dd>{{ $projeto->previsao_entrega?->format('d/m/Y') ?: '-' }}</dd></div>
                </dl>
                @if ($projeto->descricao)
                    <p class="mt-3 mb-0 text-muted">{{ $projeto->descricao }}</p>
                @endif
            </div>

            <div class="cartao p-4">
                <h2 class="h6 mb-3">Números do projeto</h2>
                <dl class="lista-dados">
                    <div><dt>Ambientes</dt><dd>{{ $projeto->ambientes->count() }}</dd></div>
                </dl>
                <a href="{{ route('projetos.ambientes', $projeto) }}" class="btn btn-outline-primary btn-sm mt-2">Gerenciar ambientes</a>
            </div>
        </div>
    @endif
@endsection
