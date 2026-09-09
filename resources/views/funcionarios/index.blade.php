@extends('layouts.painel')

@section('titulo', 'Funcionários')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Funcionários</h1>
            {{-- RF25 --}}
            <p>Equipe da marcenaria.</p>
        </div>
        <div class="d-flex gap-2">
            @if (\Illuminate\Support\Facades\Route::has('horas-extras.index'))
                <a href="{{ route('horas-extras.index') }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                    @include('layouts.partials.icone', ['nome' => 'relatorios']) Horas extras
                </a>
            @endif
            <a href="{{ route('funcionarios.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2">
                @include('layouts.partials.icone', ['nome' => 'mais']) Novo funcionário
            </a>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="cartoes-indicadores">
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--azul">
                @include('layouts.partials.icone', ['nome' => 'funcionarios'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['total'] }}</span>
                <span class="cartao-indicador__rotulo">Total</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--verde">
                @include('layouts.partials.icone', ['nome' => 'check'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['com_acesso'] }}</span>
                <span class="cartao-indicador__rotulo">Com acesso ao sistema</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--ambar">
                @include('layouts.partials.icone', ['nome' => 'x-circulo'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totais['sem_acesso'] }}</span>
                <span class="cartao-indicador__rotulo">Sem acesso</span>
            </span>
        </div>
    </div>

    <div class="cartao">
        <form method="GET" action="{{ route('funcionarios.index') }}" class="barra-ferramentas">
            <input type="search" name="busca" value="{{ $busca }}"
                   class="form-control barra-ferramentas__busca" placeholder="Buscar funcionário...">
            <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
            @if ($busca)
                <a href="{{ route('funcionarios.index') }}" class="btn btn-link px-1">Limpar</a>
            @endif
        </form>

        <div class="table-responsive">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Nome</th>
                        <th>Função</th>
                        <th>Acesso ao sistema</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($funcionarios as $funcionario)
                        <tr>
                            <td>
                                <span class="tabela__material">
                                    @if ($funcionario->foto_url)
                                        <img src="{{ $funcionario->foto_url }}" alt="" class="avatar avatar--img">
                                    @else
                                        <span class="avatar">{{ $funcionario->iniciais() }}</span>
                                    @endif
                                    {{ $funcionario->nome }}
                                </span>
                            </td>
                            <td>{{ $funcionario->funcao }}</td>
                            <td>
                                @if ($funcionario->temAcessoAoSistema())
                                    <span class="badge-situacao badge-situacao--disponivel">{{ $funcionario->user->name }}</span>
                                @else
                                    <span class="badge-situacao badge-situacao--baixo">Sem acesso</span>
                                @endif
                            </td>
                            <td>
                                <span class="tabela-acoes">
                                    <a href="{{ route('funcionarios.edit', $funcionario) }}" aria-label="Editar funcionário">
                                        @include('layouts.partials.icone', ['nome' => 'lapis'])
                                    </a>
                                    <form method="POST" action="{{ route('funcionarios.destroy', $funcionario) }}"
                                          onsubmit="return confirm('Excluir {{ $funcionario->nome }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Excluir funcionário">
                                            @include('layouts.partials.icone', ['nome' => 'lixeira'])
                                        </button>
                                    </form>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="tabela-vazia">Nenhum funcionário cadastrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="rodape-tabela">
            <span>Mostrando {{ $funcionarios->count() }} de {{ $funcionarios->total() }} funcionários</span>
            {{ $funcionarios->links() }}
        </div>
    </div>
@endsection
