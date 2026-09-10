@extends('layouts.painel')

@section('titulo', 'Dashboard')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Dashboard</h1>
            {{-- RF42, RF43 --}}
            <p>Visão geral da marcenaria.</p>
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
                <span class="cartao-indicador__valor d-block">{{ $indicadores['projetos_andamento'] }}</span>
                <span class="cartao-indicador__rotulo">Projetos em andamento</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--verde">
                @include('layouts.partials.icone', ['nome' => 'orcamentos'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $indicadores['orcamentos_pendentes'] }}</span>
                <span class="cartao-indicador__rotulo">Orçamentos pendentes</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--ambar">
                @include('layouts.partials.icone', ['nome' => 'alerta'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $indicadores['materiais_estoque_baixo'] }}</span>
                <span class="cartao-indicador__rotulo">Materiais em estoque baixo</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--vermelho">
                @include('layouts.partials.icone', ['nome' => 'orcamentos'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">R$ {{ number_format($indicadores['custo_total_mes'], 2, ',', '.') }}</span>
                <span class="cartao-indicador__rotulo">Custo total do mês</span>
            </span>
        </div>
    </div>

    <div class="painel-detalhe">
        <div class="cartao p-4">
            <h2 class="h6 mb-3">Faturamento nos últimos 6 meses</h2>
            <canvas id="grafico-faturamento" height="200"></canvas>
        </div>
        <div class="cartao p-4">
            <h2 class="h6 mb-3">Distribuição dos custos</h2>
            <canvas id="grafico-custos" height="200"></canvas>
        </div>
    </div>

    <div class="painel-detalhe mt-3">
        <div class="cartao p-4">
            <div class="barra-ferramentas justify-content-between">
                <strong>Projetos recentes</strong>
                <a href="{{ route('projetos.index') }}" class="btn btn-link px-1">Ver todos</a>
            </div>
            <div class="table-responsive">
                <table class="tabela">
                    <thead><tr><th>Projeto</th><th>Cliente</th><th>Situação</th></tr></thead>
                    <tbody>
                        @forelse ($projetosRecentes as $projeto)
                            <tr>
                                <td><a href="{{ route('projetos.show', $projeto) }}">{{ $projeto->nome }}</a></td>
                                <td>{{ $projeto->cliente->nome }}</td>
                                <td><span class="badge-situacao badge-situacao--baixo">{{ $projeto->rotuloStatus() }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="tabela-vazia">Nenhum projeto cadastrado.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="cartao p-4">
            <div class="barra-ferramentas justify-content-between">
                <strong>Alertas de estoque</strong>
                <a href="{{ route('materiais.index') }}" class="btn btn-link px-1">Ver materiais</a>
            </div>
            <div class="table-responsive">
                <table class="tabela">
                    <thead><tr><th>Material</th><th>Estoque</th><th>Mínimo</th></tr></thead>
                    <tbody>
                        @forelse ($alertasEstoque as $material)
                            <tr>
                                <td>{{ $material->nome }}</td>
                                <td>{{ $material->estoque_atual + 0 }} {{ $material->unidade }}</td>
                                <td>{{ $material->estoque_minimo + 0 }} {{ $material->unidade }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="tabela-vazia">Nenhum material em alerta.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script type="application/json" id="dados-graficos">
        @json(['faturamento' => $graficoFaturamento, 'custos' => $graficoCustos])
    </script>
@endsection

@push('scripts')
    @vite('resources/js/dashboard.js')
@endpush
