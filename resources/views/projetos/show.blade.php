@extends('layouts.painel')

@section('titulo', $projeto->nome)

@php
    $abas = [
        'resumo' => 'Resumo',
        'ambientes' => 'Ambientes',
        'materiais' => 'Materiais',
    ];
@endphp

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>{{ $projeto->nome }}</h1>
            <p>{{ $projeto->cliente->nome }} &middot; {{ $projeto->tipo_imovel ?: 'Tipo não informado' }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('projetos.checklist', $projeto) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                @include('layouts.partials.icone', ['nome' => 'producao']) Produção / Checklist
            </a>
            <a href="{{ route('projetos.custos', $projeto) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                @include('layouts.partials.icone', ['nome' => 'orcamentos']) Custos
            </a>
            <a href="{{ route('projetos.edit', $projeto) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                @include('layouts.partials.icone', ['nome' => 'lapis']) Editar
            </a>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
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

    @elseif ($aba === 'materiais')
        <div class="cartao p-4 mt-3">
            <h2 class="h6 mb-3">Vincular material ao projeto (RF22)</h2>
            <form method="POST" action="{{ route('projetos.materiais.store', $projeto) }}" class="row g-3">
                @csrf
                <div class="col-md-6">
                    <label class="form-label" for="material_id">Material</label>
                    <select id="material_id" name="material_id" class="form-select" required>
                        <option value="">Selecione um material</option>
                        @foreach ($materiaisDisponiveis as $material)
                            <option value="{{ $material->id }}">
                                {{ $material->nome }}{{ $material->especificacao ? ' - '.$material->especificacao : '' }}
                                (disp. {{ $material->quantidadeDisponivel() + 0 }} {{ $material->unidade }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="quantidade_prevista">Quantidade prevista</label>
                    <input type="number" step="0.001" min="0.001" id="quantidade_prevista" name="quantidade_prevista"
                           value="{{ old('quantidade_prevista') }}" class="form-control" required>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button type="submit" class="btn btn-outline-primary w-100">Adicionar e reservar</button>
                </div>
            </form>
        </div>

        <div class="cartao mt-3">
            <div class="table-responsive">
                <table class="tabela">
                    <thead>
                        <tr>
                            <th>Material</th>
                            <th>Categoria</th>
                            <th>Qtd. prevista</th>
                            <th>Reservado</th>
                            <th>Situação</th>
                            <th>Custo previsto</th>
                            <th class="text-end">Ações</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($projeto->materiais as $material)
                            @php($prevista = (float) $material->pivot->quantidade_prevista)
                            @php($reservada = (float) $material->pivot->quantidade_reservada)
                            @php($custo = $prevista * (float) $material->custo_unitario)
                            <tr>
                                <td>
                                    <span class="tabela__material">
                                        <span class="icone-miniatura">@include('layouts.partials.icone', ['nome' => 'materiais'])</span>
                                        {{ $material->nome }}
                                    </span>
                                </td>
                                <td>{{ $material->categoria }}</td>
                                <td>{{ $prevista + 0 }} {{ $material->unidade }}</td>
                                <td>{{ $reservada + 0 }} {{ $material->unidade }}</td>
                                <td>
                                    @if ($reservada >= $prevista)
                                        <span class="badge-situacao badge-situacao--disponivel">Reservado</span>
                                    @else
                                        <span class="badge-situacao badge-situacao--baixo">Estoque insuficiente</span>
                                    @endif
                                </td>
                                <td>R$ {{ number_format($custo, 2, ',', '.') }}</td>
                                <td>
                                    <span class="tabela-acoes">
                                        <form method="POST" action="{{ route('projetos.materiais.destroy', [$projeto, $material]) }}"
                                              onsubmit="return confirm('Desvincular {{ $material->nome }} do projeto?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" aria-label="Desvincular material">
                                                @include('layouts.partials.icone', ['nome' => 'lixeira'])
                                            </button>
                                        </form>
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="7" class="tabela-vazia">Nenhum material vinculado ainda.</td></tr>
                        @endforelse
                    </tbody>
                    @if ($projeto->materiais->isNotEmpty())
                        <tfoot>
                            <tr>
                                <td colspan="5" class="text-end fw-bold">Custo previsto de materiais</td>
                                <td colspan="2" class="fw-bold">R$ {{ number_format($projeto->custoMateriais(), 2, ',', '.') }}</td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        </div>

    @else
        <div class="painel-detalhe mt-3">
            <div class="cartao p-4">
                <h2 class="h6 mb-3">Dados do projeto</h2>
                <dl class="lista-dados">
                    <div><dt>Cliente</dt><dd>{{ $projeto->cliente->nome }}</dd></div>
                    <div><dt>Tipo de imóvel</dt><dd>{{ $projeto->tipo_imovel ?: '-' }}</dd></div>
                    <div><dt>Situação</dt><dd>{{ $projeto->rotuloStatus() }}</dd></div>
                    <div><dt>Data de início</dt><dd>{{ $projeto->data_inicio?->format('d/m/Y') ?: '-' }}</dd></div>
                    <div><dt>Previsão de entrega</dt><dd>{{ $projeto->previsao_entrega?->format('d/m/Y') ?: '-' }}</dd></div>
                    <div><dt>Valor do orçamento</dt><dd>{{ $projeto->valor_orcamento ? 'R$ '.number_format($projeto->valor_orcamento, 2, ',', '.') : '-' }}</dd></div>
                </dl>
                @if ($projeto->descricao)
                    <p class="mt-3 mb-0 text-muted">{{ $projeto->descricao }}</p>
                @endif
            </div>

            <div class="cartao p-4">
                <h2 class="h6 mb-3">Números do projeto</h2>
                <dl class="lista-dados">
                    <div><dt>Ambientes</dt><dd>{{ $projeto->ambientes->count() }}</dd></div>
                    <div><dt>Materiais vinculados</dt><dd>{{ $projeto->materiais->count() }}</dd></div>
                    <div><dt>Custo previsto de materiais</dt><dd>R$ {{ number_format($projeto->custoMateriais(), 2, ',', '.') }}</dd></div>
                </dl>
            </div>
        </div>
    @endif
@endsection
