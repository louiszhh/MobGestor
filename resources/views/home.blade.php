@extends('layouts.painel')

@section('titulo', 'Início')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Início</h1>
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
            <span class="cartao-indicador__icone cartao-indicador__icone--ambar">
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
            <span class="cartao-indicador__icone cartao-indicador__icone--verde">
                @include('layouts.partials.icone', ['nome' => 'orcamentos'])
            </span>
            <span>
                <span class="cartao-indicador__valor cartao-indicador__valor--moeda d-block">R$ {{ number_format($indicadores['custo_total_mes'], 2, ',', '.') }}</span>
                <span class="cartao-indicador__rotulo">Custo total do mês</span>
            </span>
        </div>
    </div>

    <div class="painel-detalhe painel-detalhe--graficos">
        <div class="cartao">
            <div class="cartao__cabecalho">
                <h2>Faturamento nos últimos 6 meses</h2>
                <span class="cartao__sub">
                    {{ head($graficoFaturamento['rotulos']) }} – {{ last($graficoFaturamento['rotulos']) }}
                </span>
            </div>
            <div class="grafico-linha">
                <canvas id="grafico-faturamento"></canvas>
            </div>
        </div>
        <div class="cartao">
            <div class="cartao__cabecalho">
                <h2>Distribuição dos custos</h2>
            </div>
            <div class="grafico-rosca">
                <div class="grafico-rosca__area">
                    <canvas id="grafico-custos"></canvas>
                    <div class="grafico-rosca__centro">
                        <span class="grafico-rosca__centro-rotulo">Total</span>
                        <span class="grafico-rosca__centro-valor" id="grafico-custos-total"></span>
                    </div>
                </div>
                <div class="legenda-grafico" id="grafico-custos-legenda"></div>
            </div>
        </div>
    </div>

    <div class="painel-detalhe mt-3">
        <div class="cartao">
            <div class="cartao__cabecalho">
                <h2>Alertas de estoque</h2>
                <a href="{{ route('materiais.index') }}" class="cartao__sub">Ver materiais</a>
            </div>
            <div class="lista-mini">
                @forelse ($alertasEstoque as $material)
                    <div class="lista-mini__item">
                        <span class="icone-miniatura">@include('layouts.partials.icone', ['nome' => 'materiais'])</span>
                        <div class="lista-mini__texto">
                            <div class="lista-mini__nome">{{ $material->nome }}</div>
                            <div class="lista-mini__sub">
                                {{ collect([$material->categoria, $material->localizacao])->filter()->join(' · ') }}
                            </div>
                        </div>
                        <span class="lista-mini__fim">
                            <span class="badge-situacao badge-situacao--{{ $material->situacaoEstoque() }}">
                                {{ $material->rotuloSituacaoEstoque() }}
                            </span>
                        </span>
                    </div>
                @empty
                    <div class="tabela-vazia">Nenhum material em alerta.</div>
                @endforelse
            </div>
        </div>

        <div class="cartao">
            <div class="cartao__cabecalho">
                <h2>Projetos recentes</h2>
                <a href="{{ route('projetos.index') }}" class="cartao__sub">Ver todos</a>
            </div>
            <div class="lista-mini">
                @forelse ($projetosRecentes as $projeto)
                    <div class="lista-mini__item">
                        <span class="icone-miniatura">@include('layouts.partials.icone', ['nome' => 'projetos'])</span>
                        <div class="lista-mini__texto">
                            <a href="{{ route('projetos.show', $projeto) }}" class="lista-mini__nome">{{ $projeto->nome }}</a>
                            <div class="lista-mini__sub">{{ $projeto->cliente->nome }}</div>
                        </div>
                        <span class="lista-mini__fim">
                            <span class="badge-situacao badge-situacao--{{ $projeto->status === 'concluido' ? 'disponivel' : ($projeto->status === 'pausado' ? 'sem_estoque' : 'baixo') }}">
                                {{ $projeto->rotuloStatus() }}
                            </span>
                        </span>
                    </div>
                @empty
                    <div class="tabela-vazia">Nenhum projeto cadastrado.</div>
                @endforelse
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
