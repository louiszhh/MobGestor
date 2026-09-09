@extends('layouts.painel')

@section('titulo', 'Movimentações de estoque')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Movimentações de estoque</h1>
            {{-- RF16 --}}
            <p>Histórico de entradas e saídas registradas, mais recente primeiro.</p>
        </div>
    </div>

    <div class="cartao">
        <form method="GET" action="{{ route('materiais.movimentacoes.index') }}" class="barra-ferramentas">
            <select name="material_id" class="form-select" style="max-width: 320px;" onchange="this.form.submit()">
                <option value="">Todos os materiais</option>
                @foreach ($materiais as $material)
                    <option value="{{ $material->id }}" @selected($materialSelecionado == $material->id)>
                        {{ $material->nome }}{{ $material->especificacao ? ' - '.$material->especificacao : '' }}
                    </option>
                @endforeach
            </select>

            @if ($materialSelecionado)
                <a href="{{ route('materiais.movimentacoes.index') }}" class="btn btn-link px-1">Limpar</a>
            @endif
        </form>

        <div class="table-responsive">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Material</th>
                        <th>Tipo</th>
                        <th>Quantidade</th>
                        <th>Usuário</th>
                        <th>Data/hora</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($movimentacoes as $movimentacao)
                        <tr>
                            <td>{{ $movimentacao->material->nome }}</td>
                            <td>
                                <span class="badge-situacao badge-situacao--{{ $movimentacao->tipo === 'entrada' ? 'disponivel' : 'baixo' }}">
                                    {{ $movimentacao->tipo === 'entrada' ? 'Entrada' : 'Saída' }}
                                </span>
                            </td>
                            <td>{{ $movimentacao->quantidade + 0 }} {{ $movimentacao->material->unidade }}</td>
                            <td>{{ $movimentacao->usuario->name }}</td>
                            <td>{{ $movimentacao->created_at->format('d/m/Y H:i') }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="tabela-vazia">Nenhuma movimentação registrada.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="rodape-tabela">
            <span>Mostrando {{ $movimentacoes->count() }} de {{ $movimentacoes->total() }} movimentações</span>
            {{ $movimentacoes->links() }}
        </div>
    </div>
@endsection
