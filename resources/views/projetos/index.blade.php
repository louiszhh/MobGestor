@extends('layouts.painel')

@section('titulo', 'Projetos')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Projetos</h1>
            {{-- RF19 --}}
            <p>Projetos vinculados aos clientes.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('projetos.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
                @include('layouts.partials.icone', ['nome' => 'mais']) Novo projeto
            </a>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="cartoes-indicadores">
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--azul">
                @include('layouts.partials.icone', ['nome' => 'projetos'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['total'] }}</span>
                <span class="cartao-indicador__rotulo">Total de projetos</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--verde">
                @include('layouts.partials.icone', ['nome' => 'orcamentos'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['orcamento'] }}</span>
                <span class="cartao-indicador__rotulo">Em orçamento</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--ambar">
                @include('layouts.partials.icone', ['nome' => 'producao'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['em_producao'] }}</span>
                <span class="cartao-indicador__rotulo">Em produção ou montagem</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--vermelho">
                @include('layouts.partials.icone', ['nome' => 'check'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['concluidos'] }}</span>
                <span class="cartao-indicador__rotulo">Concluídos</span>
            </span>
        </div>
    </div>

    <div class="cartao">
        <form method="GET" action="{{ route('projetos.index') }}" class="barra-ferramentas">
            <input type="search" name="busca" value="{{ $busca }}"
                   class="form-control barra-ferramentas__busca" placeholder="Buscar projeto...">

            <select name="status" class="form-select" style="max-width: 220px;" onchange="this.form.submit()">
                <option value="">Todas as situações</option>
                @foreach ($situacoes as $valor => $rotulo)
                    <option value="{{ $valor }}" @selected($statusSelecionado === $valor)>{{ $rotulo }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-outline-secondary">Filtrar</button>

            @if ($busca || $statusSelecionado)
                <a href="{{ route('projetos.index') }}" class="btn btn-link px-1">Limpar</a>
            @endif
        </form>

        <div class="table-responsive">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Projeto</th>
                        <th>Cliente</th>
                        <th>Tipo de imóvel</th>
                        <th>Ambientes</th>
                        <th>Situação</th>
                        <th>Previsão de entrega</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($projetos as $projeto)
                        <tr>
                            <td>
                                <span class="tabela__material">
                                    <span class="icone-miniatura">@include('layouts.partials.icone', ['nome' => 'projetos'])</span>
                                    <a href="{{ route('projetos.show', $projeto) }}">{{ $projeto->nome }}</a>
                                </span>
                            </td>
                            <td>{{ $projeto->cliente->nome }}</td>
                            <td>{{ $projeto->tipo_imovel }}</td>
                            <td>{{ $projeto->ambientes_count }}</td>
                            <td>
                                <span class="badge-situacao badge-situacao--{{ $projeto->status === 'concluido' ? 'disponivel' : ($projeto->status === 'pausado' ? 'sem_estoque' : 'baixo') }}">
                                    {{ $projeto->rotuloStatus() }}
                                </span>
                            </td>
                            <td>{{ $projeto->previsao_entrega?->format('d/m/Y') ?: '-' }}</td>
                            <td>
                                <span class="tabela-acoes">
                                    <a href="{{ route('projetos.edit', $projeto) }}" aria-label="Editar projeto">
                                        @include('layouts.partials.icone', ['nome' => 'lapis'])
                                    </a>
                                    <form method="POST" action="{{ route('projetos.destroy', $projeto) }}"
                                          onsubmit="return confirm('Excluir o projeto {{ $projeto->nome }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Excluir projeto">
                                            @include('layouts.partials.icone', ['nome' => 'lixeira'])
                                        </button>
                                    </form>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="tabela-vazia">Nenhum projeto encontrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="rodape-tabela">
            <span>Mostrando {{ $projetos->count() }} de {{ $projetos->total() }} projetos</span>
            {{ $projetos->links() }}
        </div>
    </div>
@endsection
