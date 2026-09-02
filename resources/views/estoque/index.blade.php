@extends('layouts.painel')

@section('titulo', 'Estoque')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Estoque</h1>
            <p>Acompanhe e gerencie todos os materiais disponíveis em estoque (RF17).</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('materiais.entrada.create') }}" class="btn btn-outline-primary d-inline-flex align-items-center gap-2">
                @include('layouts.partials.icone', ['nome' => 'estoque']) Entrada
            </a>
            <a href="{{ route('materiais.saida.create') }}" class="btn btn-outline-primary d-inline-flex align-items-center gap-2">
                @include('layouts.partials.icone', ['nome' => 'sair']) Saída
            </a>
            <a href="{{ route('materiais.movimentacoes.index') }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                @include('layouts.partials.icone', ['nome' => 'relatorios']) Movimentações
            </a>
        </div>
    </div>

    <div class="cartoes-indicadores">
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--azul">@include('layouts.partials.icone', ['nome' => 'materiais'])</span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['total'] }}</span>
                <span class="cartao-indicador__rotulo">Total de itens</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--verde">@include('layouts.partials.icone', ['nome' => 'check'])</span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['disponiveis'] }}</span>
                <span class="cartao-indicador__rotulo">Itens disponíveis</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--ambar">@include('layouts.partials.icone', ['nome' => 'alerta'])</span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['baixo'] }}</span>
                <span class="cartao-indicador__rotulo">Estoque baixo</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--vermelho">@include('layouts.partials.icone', ['nome' => 'x-circulo'])</span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['sem_estoque'] }}</span>
                <span class="cartao-indicador__rotulo">Itens sem estoque</span>
            </span>
        </div>
    </div>

    <div class="cartao">
        <form method="GET" action="{{ route('estoque.index') }}" class="barra-ferramentas">
            <input type="search" name="busca" value="{{ $busca }}"
                   class="form-control barra-ferramentas__busca" placeholder="Buscar material...">

            <select name="categoria" class="form-select" style="max-width: 200px;" onchange="this.form.submit()">
                <option value="">Todas as categorias</option>
                @foreach ($categorias as $categoria)
                    <option value="{{ $categoria }}" @selected($categoriaSelecionada === $categoria)>{{ $categoria }}</option>
                @endforeach
            </select>

            <select name="situacao" class="form-select" style="max-width: 180px;" onchange="this.form.submit()">
                <option value="">Todos os status</option>
                <option value="disponivel" @selected($situacaoSelecionada === 'disponivel')>Disponível</option>
                <option value="baixo" @selected($situacaoSelecionada === 'baixo')>Estoque baixo</option>
                <option value="sem_estoque" @selected($situacaoSelecionada === 'sem_estoque')>Sem estoque</option>
            </select>

            @if ($busca || $categoriaSelecionada || $situacaoSelecionada)
                <a href="{{ route('estoque.index') }}" class="btn btn-link px-1">Limpar</a>
            @endif
        </form>

        <div class="table-responsive">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Material</th>
                        <th>Categoria</th>
                        <th>Unidade</th>
                        <th>Estoque atual</th>
                        <th>Estoque mínimo</th>
                        <th>Reservado</th>
                        <th>Status</th>
                        <th>Localização</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($materiais as $material)
                        <tr>
                            <td>
                                <span class="tabela__material">
                                    <span class="icone-miniatura">@include('layouts.partials.icone', ['nome' => 'materiais'])</span>
                                    {{ $material->nome }}
                                </span>
                            </td>
                            <td>{{ $material->categoria }}</td>
                            <td>{{ $material->unidade }}</td>
                            <td>{{ $material->estoque_atual + 0 }}</td>
                            <td>{{ $material->estoque_minimo + 0 }}</td>
                            <td>{{ $material->quantidade_reservada + 0 }}</td>
                            <td>
                                <span class="badge-situacao badge-situacao--{{ $material->situacaoEstoque() }}">
                                    {{ $material->rotuloSituacaoEstoque() }}
                                </span>
                            </td>
                            <td>{{ $material->localizacao ?: '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="tabela-vazia">Nenhum material encontrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="rodape-tabela">
            <span>Mostrando {{ $materiais->count() }} de {{ $materiais->total() }} itens</span>
            {{ $materiais->links() }}
        </div>
    </div>
@endsection
