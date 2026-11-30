@use('App\Support\LimitesValidacao')
@extends('layouts.painel')

@section('titulo', 'Ambientes do projeto')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>{{ $projeto->nome }} &middot; Ambientes</h1>
            {{-- RF20 --}}
            <p>Adicione os ambientes que fazem parte deste projeto.</p>
        </div>
    </div>

    @include('projetos._passos', ['atual' => 2])

    @if (session('status'))
        <div class="alert alert-success mt-3">{{ session('status') }}</div>
    @endif

    <div class="cartao p-4 mt-3">
        <h2 class="h6 mb-3">Adicionar ambiente</h2>
        <form method="POST" action="{{ route('projetos.ambientes.store', $projeto) }}" class="row g-3">
            @csrf
            <div class="col-md-4">
                <label class="form-label" for="nome">Ambiente</label>
                <input maxlength="{{ LimitesValidacao::TEXTO }}" type="text" id="nome" name="nome" value="{{ old('nome') }}"
                       class="form-control @error('nome') is-invalid @enderror" placeholder="Ex.: Cozinha" required>
                @error('nome') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-6">
                <label class="form-label" for="descricao">Descrição (opcional)</label>
                <input maxlength="{{ LimitesValidacao::TEXTO }}" type="text" id="descricao" name="descricao" value="{{ old('descricao') }}"
                       class="form-control @error('descricao') is-invalid @enderror">
                @error('descricao') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-outline-primary w-100">Adicionar</button>
            </div>
        </form>
    </div>

    <div class="cartao mt-3">
        <div class="table-responsive">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Ambiente</th>
                        <th>Descrição</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($projeto->ambientes as $ambiente)
                        <tr>
                            <td>
                                <span class="tabela__material">
                                    <span class="icone-miniatura">@include('layouts.partials.icone', ['nome' => 'projetos'])</span>
                                    {{ $ambiente->nome }}
                                </span>
                            </td>
                            <td>{{ $ambiente->descricao ?: '-' }}</td>
                            <td>
                                <span class="tabela-acoes">
                                    <button type="button" data-bs-toggle="collapse" data-bs-target="#editar-ambiente-{{ $ambiente->id }}" aria-label="Editar ambiente">
                                        @include('layouts.partials.icone', ['nome' => 'lapis'])
                                    </button>
                                    <form method="POST" action="{{ route('projetos.ambientes.destroy', [$projeto, $ambiente]) }}"
                                          onsubmit="return confirm('Remover o ambiente {{ $ambiente->nome }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Remover ambiente">
                                            @include('layouts.partials.icone', ['nome' => 'lixeira'])
                                        </button>
                                    </form>
                                </span>
                            </td>
                        </tr>
                        <tr class="collapse" id="editar-ambiente-{{ $ambiente->id }}">
                            <td colspan="3">
                                <form method="POST" action="{{ route('projetos.ambientes.update', [$projeto, $ambiente]) }}" class="row g-2">
                                    @csrf
                                    @method('PUT')
                                    <div class="col-md-4">
                                        <input maxlength="{{ LimitesValidacao::TEXTO }}" type="text" name="nome" value="{{ $ambiente->nome }}" class="form-control" required>
                                    </div>
                                    <div class="col-md-6">
                                        <input maxlength="{{ LimitesValidacao::TEXTO }}" type="text" name="descricao" value="{{ $ambiente->descricao }}" class="form-control" placeholder="Descrição">
                                    </div>
                                    <div class="col-md-2">
                                        <button type="submit" class="btn btn-primary w-100">Salvar</button>
                                    </div>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="tabela-vazia">Nenhum ambiente adicionado ainda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex justify-content-between mt-4">
        <a href="{{ route('projetos.edit', $projeto) }}" class="btn btn-outline-secondary">Voltar</a>
        <a href="{{ route('projetos.show', $projeto) }}" class="btn btn-primary">Próximo: resumo</a>
    </div>
@endsection
