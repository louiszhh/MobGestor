@extends('layouts.painel')

@section('titulo', 'Materiais')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Materiais</h1>
            {{-- RF01 a RF10 --}}
            <p>Cadastro único de materiais, separados por categoria.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('materiais.movimentacoes.index') }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                @include('layouts.partials.icone', ['nome' => 'relatorios']) Movimentações
            </a>
            <a href="{{ route('materiais.entrada.create') }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                @include('layouts.partials.icone', ['nome' => 'estoque']) Entrada de material
            </a>
            <a href="{{ route('materiais.saida.create') }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                @include('layouts.partials.icone', ['nome' => 'sair']) Saída de material
            </a>
            <a href="{{ route('materiais.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
                @include('layouts.partials.icone', ['nome' => 'mais']) Novo material
            </a>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="cartoes-indicadores">
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--azul">
                @include('layouts.partials.icone', ['nome' => 'materiais'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['total'] }}</span>
                <span class="cartao-indicador__rotulo">Total de materiais</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--verde">
                @include('layouts.partials.icone', ['nome' => 'check'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['disponiveis'] }}</span>
                <span class="cartao-indicador__rotulo">Disponíveis</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--ambar">
                @include('layouts.partials.icone', ['nome' => 'alerta'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['baixo'] }}</span>
                <span class="cartao-indicador__rotulo">Estoque baixo</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--vermelho">
                @include('layouts.partials.icone', ['nome' => 'x-circulo'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['sem_estoque'] }}</span>
                <span class="cartao-indicador__rotulo">Sem estoque</span>
            </span>
        </div>
    </div>

    <div class="cartao">
        <form method="GET" action="{{ route('materiais.index') }}" class="barra-ferramentas">
            <input type="search" name="busca" value="{{ $busca }}"
                   class="form-control barra-ferramentas__busca" placeholder="Buscar material...">

            <select name="categoria" class="form-select" style="max-width: 220px;" onchange="this.form.submit()">
                <option value="">Todas as categorias</option>
                @foreach ($categorias as $categoria)
                    <option value="{{ $categoria }}" @selected($categoriaSelecionada === $categoria)>{{ $categoria }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-outline-secondary">Filtrar</button>

            @if ($busca || $categoriaSelecionada)
                <a href="{{ route('materiais.index') }}" class="btn btn-link px-1">Limpar</a>
            @endif
        </form>

        <div class="table-responsive">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Material</th>
                        <th>Categoria</th>
                        <th>Unidade</th>
                        <th class="num">Estoque</th>
                        <th class="num">Mínimo</th>
                        <th>Situação</th>
                        <th>Localização</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($materiais as $material)
                        <tr>
                            <td>
                                <span class="tabela__material">
                                    <span class="icone-miniatura">@include('layouts.partials.icone', ['nome' => 'materiais'])</span>
                                    <span>
                                        {{ $material->nome }}
                                        @if ($material->especificacao)
                                            <span class="tabela__material-spec">{{ $material->especificacao }}</span>
                                        @endif
                                    </span>
                                </span>
                            </td>
                            <td class="text-body-secondary">{{ $material->categoria }}</td>
                            <td>{{ $material->unidade }}</td>
                            <td class="num nivel-estoque nivel-estoque--{{ $material->situacaoEstoque() }}">
                                <span class="mono">{{ $material->estoque_atual + 0 }}</span>
                                <div class="nivel-estoque__barra">
                                    <span style="width: {{ $material->percentualNivelEstoque() }}%"></span>
                                </div>
                            </td>
                            <td class="num mono">{{ $material->estoque_minimo + 0 }}</td>
                            <td>
                                <span class="badge-situacao badge-situacao--{{ $material->situacaoEstoque() }}">
                                    {{ $material->rotuloSituacaoEstoque() }}
                                </span>
                            </td>
                            <td class="text-body-secondary">{{ $material->localizacao ?: '-' }}</td>
                            <td>
                                <span class="tabela-acoes">
                                    <a href="{{ route('materiais.edit', $material) }}" aria-label="Editar material">
                                        @include('layouts.partials.icone', ['nome' => 'lapis'])
                                    </a>
                                    <form method="POST" action="{{ route('materiais.destroy', $material) }}"
                                          onsubmit="return confirm('Excluir o material {{ $material->nome }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Excluir material">
                                            @include('layouts.partials.icone', ['nome' => 'lixeira'])
                                        </button>
                                    </form>
                                </span>
                            </td>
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
            <span>Mostrando {{ $materiais->count() }} de {{ $materiais->total() }} materiais</span>
            {{ $materiais->links() }}
        </div>
    </div>
@endsection
