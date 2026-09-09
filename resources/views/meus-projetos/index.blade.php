@extends('layouts.painel')

@section('titulo', 'Meus projetos')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Meus projetos</h1>
            {{-- RF28 --}}
            <p>Projetos em produção ou montagem.</p>
        </div>
    </div>

    <div class="cartao">
        <div class="table-responsive">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Projeto</th>
                        <th>Cliente</th>
                        <th>Situação</th>
                        <th>Previsão de entrega</th>
                        <th>Checklist</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($projetos as $projeto)
                        @php($percentual = $projeto->itens_total > 0 ? (int) round($projeto->itens_concluidos / $projeto->itens_total * 100) : 0)
                        <tr>
                            <td>
                                <span class="tabela__material">
                                    <span class="icone-miniatura">@include('layouts.partials.icone', ['nome' => 'projetos'])</span>
                                    <a href="{{ route('meus-projetos.show', $projeto) }}">{{ $projeto->nome }}</a>
                                </span>
                            </td>
                            <td>{{ $projeto->cliente->nome }}</td>
                            <td>
                                <span class="badge-situacao badge-situacao--baixo">{{ $projeto->rotuloStatus() }}</span>
                            </td>
                            <td>{{ $projeto->previsao_entrega?->format('d/m/Y') ?: '-' }}</td>
                            <td style="min-width: 160px;">
                                <div class="barra-progresso"><span style="width: {{ $percentual }}%"></span></div>
                                <small class="text-muted">{{ $projeto->itens_concluidos }} / {{ $projeto->itens_total }}</small>
                            </td>
                            <td>
                                <span class="tabela-acoes">
                                    <a href="{{ route('producao.show', $projeto) }}" class="btn btn-outline-primary btn-sm">Checklist</a>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="tabela-vazia">Nenhum projeto em produção ou montagem no momento.</td>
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
