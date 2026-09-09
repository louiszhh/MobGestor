@extends('layouts.painel')

@section('titulo', 'Clientes')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Clientes</h1>
            {{-- RF18 --}}
            <p>Gerencie seus clientes cadastrados.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('clientes.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
                @include('layouts.partials.icone', ['nome' => 'mais']) Novo cliente
            </a>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="cartoes-indicadores">
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--azul">
                @include('layouts.partials.icone', ['nome' => 'clientes'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['total'] }}</span>
                <span class="cartao-indicador__rotulo">Total de clientes</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--verde">
                @include('layouts.partials.icone', ['nome' => 'estoque'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['residenciais'] }}</span>
                <span class="cartao-indicador__rotulo">Residenciais</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--ambar">
                @include('layouts.partials.icone', ['nome' => 'projetos'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['comerciais'] }}</span>
                <span class="cartao-indicador__rotulo">Comerciais</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--vermelho">
                @include('layouts.partials.icone', ['nome' => 'mais'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['novos_mes'] }}</span>
                <span class="cartao-indicador__rotulo">Novos este mês</span>
            </span>
        </div>
    </div>

    <div class="cartao">
        <form method="GET" action="{{ route('clientes.index') }}" class="barra-ferramentas">
            <input type="search" name="busca" value="{{ $busca }}"
                   class="form-control barra-ferramentas__busca" placeholder="Buscar cliente...">

            <select name="tipo" class="form-select" style="max-width: 220px;" onchange="this.form.submit()">
                <option value="">Todos os tipos</option>
                @foreach ($tipos as $valor => $rotulo)
                    <option value="{{ $valor }}" @selected($tipoSelecionado === $valor)>{{ $rotulo }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-outline-secondary">Filtrar</button>

            @if ($busca || $tipoSelecionado)
                <a href="{{ route('clientes.index') }}" class="btn btn-link px-1">Limpar</a>
            @endif
        </form>

        <div class="table-responsive">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Telefone</th>
                        <th>E-mail</th>
                        <th>Tipo</th>
                        <th>Cidade</th>
                        <th>Cadastro</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($clientes as $cliente)
                        <tr>
                            <td>
                                <span class="tabela__material">
                                    <span class="icone-miniatura">@include('layouts.partials.icone', ['nome' => 'clientes'])</span>
                                    {{ $cliente->nome }}
                                </span>
                            </td>
                            <td>{{ $cliente->telefone ?: '-' }}</td>
                            <td>{{ $cliente->email ?: '-' }}</td>
                            <td>
                                <span class="badge-situacao badge-situacao--{{ $cliente->tipo === 'comercial' ? 'disponivel' : 'baixo' }}">
                                    {{ $cliente->rotuloTipo() }}
                                </span>
                            </td>
                            <td>{{ $cliente->cidade ?: '-' }}</td>
                            <td>{{ $cliente->created_at->format('d/m/Y') }}</td>
                            <td>
                                <span class="tabela-acoes">
                                    <a href="{{ route('clientes.edit', $cliente) }}" aria-label="Editar cliente">
                                        @include('layouts.partials.icone', ['nome' => 'lapis'])
                                    </a>
                                    <form method="POST" action="{{ route('clientes.destroy', $cliente) }}"
                                          onsubmit="return confirm('Excluir o cliente {{ $cliente->nome }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Excluir cliente">
                                            @include('layouts.partials.icone', ['nome' => 'lixeira'])
                                        </button>
                                    </form>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="tabela-vazia">Nenhum cliente encontrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="rodape-tabela">
            <span>Mostrando {{ $clientes->count() }} de {{ $clientes->total() }} clientes</span>
            {{ $clientes->links() }}
        </div>
    </div>
@endsection
