@extends('layouts.painel')

@section('titulo', 'Relatórios')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Relatórios</h1>
            <p>Desempenho da marcenaria: faturamento, custos, projetos e materiais (RF43).</p>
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
            <table class="tabela">
                <thead><tr><th>Material</th><th>Categoria</th><th>Quantidade prevista</th></tr></thead>
                <tbody>
                    @forelse ($topMateriais as $material)
                        <tr>
                            <td>{{ $material->nome }}</td>
                            <td>{{ $material->categoria }}</td>
                            <td>{{ $material->quantidade_usada + 0 }} {{ $material->unidade }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="tabela-vazia">Sem dados de uso de materiais.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script type="application/json" id="dados-dashboard">
        @json(['faturamento' => $graficoFaturamento, 'custos' => $graficoCustos])
    </script>
@endsection
