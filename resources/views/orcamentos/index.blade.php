@extends('layouts.painel')

@section('titulo', 'Orçamentos')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Orçamentos</h1>
            {{-- RF40, RF41 --}}
            <p>Valor aprovado e custo total de cada projeto.</p>
        </div>
    </div>

    <div class="cartao">
        <div class="table-responsive">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Projeto</th>
                        <th>Cliente</th>
                        <th>Orçamento aprovado</th>
                        <th>Custo total</th>
                        <th>Saldo</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($projetos as $projeto)
                        @php($custoTotal = $projeto->custoTotal())
                        @php($saldo = $projeto->saldoOrcamento())
                        <tr>
                            <td>
                                <span class="tabela__material">
                                    <span class="icone-miniatura">@include('layouts.partials.icone', ['nome' => 'orcamentos'])</span>
                                    <a href="{{ route('projetos.custos.show', $projeto) }}">{{ $projeto->nome }}</a>
                                </span>
                            </td>
                            <td>{{ $projeto->cliente->nome }}</td>
                            <td>{{ $projeto->valor_orcamento !== null ? 'R$ '.number_format($projeto->valor_orcamento, 2, ',', '.') : '-' }}</td>
                            <td>R$ {{ number_format($custoTotal, 2, ',', '.') }}</td>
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
                                    <a href="{{ route('projetos.custos.show', $projeto) }}" class="btn btn-outline-primary btn-sm">Abrir custos</a>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="tabela-vazia">Nenhum projeto cadastrado.</td>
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
