@extends('layouts.painel')

@section('titulo', 'Relatórios')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Relatórios</h1>
            {{-- RF43 --}}
            <p>Faturamento, custos, projetos e materiais.</p>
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
            <h2 class="h6 mb-3">Status dos projetos</h2>
            <table class="tabela">
                <thead><tr><th>Situação</th><th>Projetos</th></tr></thead>
                <tbody>
                    @foreach ($statusProjetos as $linha)
                        <tr><td>{{ $linha['rotulo'] }}</td><td>{{ $linha['total'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div class="cartao p-4">
            <h2 class="h6 mb-3">Top 5 materiais mais utilizados</h2>
            <div class="table-responsive">
                <table class="tabela">
                    <thead><tr><th>Material</th><th>Categoria</th><th>Quantidade em saídas</th><th>Custo total</th></tr></thead>
                    <tbody>
                        @forelse ($topMateriais as $material)
                            <tr>
                                <td>{{ $material->nome }}</td>
                                <td>{{ $material->categoria }}</td>
                                <td>{{ $material->quantidade_saida + 0 }} {{ $material->unidade }}</td>
                                <td>R$ {{ number_format(($material->quantidade_saida + 0) * (float) $material->custo_unitario, 2, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="tabela-vazia">Nenhuma saída de estoque registrada ainda.</td></tr>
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
