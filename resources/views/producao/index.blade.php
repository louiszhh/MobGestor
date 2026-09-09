@extends('layouts.painel')

@section('titulo', 'Produção / Checklist')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Produção / Checklist</h1>
            {{-- RF30 --}}
            <p>Acompanhe o andamento da produção de cada projeto.</p>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="cartao">
        <div class="table-responsive">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Projeto</th>
                        <th>Cliente</th>
                        <th>Itens</th>
                        <th>Progresso</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($projetos as $projeto)
                        @php($total = $projeto->itensChecklist->count())
                        @php($concluidos = $projeto->itensChecklist->where('status', 'concluido')->count())
                        @php($percentual = $projeto->progressoChecklist())
                        <tr>
                            <td>
                                <span class="tabela__material">
                                    <span class="icone-miniatura">@include('layouts.partials.icone', ['nome' => 'producao'])</span>
                                    {{ $projeto->nome }}
                                </span>
                            </td>
                            <td>{{ $projeto->cliente->nome }}</td>
                            <td>{{ $concluidos }} / {{ $total }}</td>
                            <td style="min-width: 180px;">
                                <div class="barra-progresso"><span style="width: {{ $percentual }}%"></span></div>
                                <small class="text-muted">{{ $percentual }}%</small>
                            </td>
                            <td>
                                <span class="tabela-acoes">
                                    <a href="{{ route('producao.show', $projeto) }}" class="btn btn-outline-primary btn-sm">Abrir checklist</a>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="tabela-vazia">Nenhum projeto cadastrado.</td>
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
