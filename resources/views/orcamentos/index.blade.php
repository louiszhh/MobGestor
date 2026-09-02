@extends('layouts.painel')

@section('titulo', 'Orçamentos')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Orçamentos</h1>
            <p>Valor aprovado x custo total de cada projeto (RF40, RF41).</p>
        </div>
    </div>

    <div class="cartoes-indicadores" style="grid-template-columns: repeat(3, 1fr);">
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--azul">@include('layouts.partials.icone', ['nome' => 'orcamentos'])</span>
            <span>
                <span class="cartao-indicador__valor d-block">R$ {{ number_format($totais['valor_aprovado'], 2, ',', '.') }}</span>
                <span class="cartao-indicador__rotulo">Total aprovado</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--ambar">@include('layouts.partials.icone', ['nome' => 'relatorios'])</span>
            <span>
                <span class="cartao-indicador__valor d-block">R$ {{ number_format($totais['custo_total'], 2, ',', '.') }}</span>
                <span class="cartao-indicador__rotulo">Custo total apurado</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--verde">@include('layouts.partials.icone', ['nome' => 'orcamentos'])</span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['pendentes'] }}</span>
                <span class="cartao-indicador__rotulo">Orçamentos pendentes</span>
            </span>
        </div>
    </div>

    <div class="cartao">
        <form method="GET" action="{{ route('orcamentos.index') }}" class="barra-ferramentas">
            <input type="search" name="busca" value="{{ $busca }}"
                   class="form-control barra-ferramentas__busca" placeholder="Buscar projeto...">
            <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
            @if ($busca)
                <a href="{{ route('orcamentos.index') }}" class="btn btn-link px-1">Limpar</a>
            @endif
        </form>

        <div class="table-responsive">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Projeto</th>
                        <th>Cliente</th>
                        <th>Situação</th>
                        <th>Valor aprovado</th>
                        <th>Custo total</th>
                        <th>Saldo</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($projetos as $projeto)
                        @php($saldo = $projeto->saldoOrcamento())
                        <tr>
                            <td>
                                <span class="tabela__material">
                                    <span class="icone-miniatura">@include('layouts.partials.icone', ['nome' => 'orcamentos'])</span>
                                    {{ $projeto->nome }}
                                </span>
                            </td>
                            <td>{{ $projeto->cliente->nome }}</td>
                            <td><span class="badge-situacao badge-situacao--baixo">{{ $projeto->rotuloStatus() }}</span></td>
                            <td>{{ $projeto->valor_orcamento ? 'R$ '.number_format($projeto->valor_orcamento, 2, ',', '.') : '-' }}</td>
                            <td>R$ {{ number_format($projeto->custoTotal(), 2, ',', '.') }}</td>
                            <td>
                                @if ($saldo === null)
                                    -
                                @else
                                    <span class="badge-situacao badge-situacao--{{ $saldo >= 0 ? 'disponivel' : 'sem_estoque' }}">
                                        R$ {{ number_format($saldo, 2, ',', '.') }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                <span class="tabela-acoes">
                                    <a href="{{ route('projetos.custos', $projeto) }}" class="btn btn-outline-primary btn-sm">Ver custos</a>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="tabela-vazia">Nenhum projeto cadastrado.</td></tr>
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
