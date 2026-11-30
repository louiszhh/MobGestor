@use('App\Support\LimitesValidacao')
@extends('layouts.painel')

@section('titulo', 'Checklist - '.$projeto->nome)

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Produção / Checklist</h1>
            <p>{{ $projeto->nome }} &middot; {{ $projeto->cliente->nome }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('projetos.show', $projeto) }}" class="btn btn-outline-secondary">Ver projeto</a>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <div class="cartoes-indicadores">
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--azul">
                @include('layouts.partials.icone', ['nome' => 'producao'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $resumo['percentual'] }}%</span>
                <span class="cartao-indicador__rotulo">Progresso geral</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--verde">
                @include('layouts.partials.icone', ['nome' => 'check'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $resumo['concluidos'] }}</span>
                <span class="cartao-indicador__rotulo">Concluídos</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--ambar">
                @include('layouts.partials.icone', ['nome' => 'alerta'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $resumo['em_andamento'] }}</span>
                <span class="cartao-indicador__rotulo">Em andamento</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--vermelho">
                @include('layouts.partials.icone', ['nome' => 'x-circulo'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $resumo['pendentes'] }}</span>
                <span class="cartao-indicador__rotulo">Pendentes</span>
            </span>
        </div>
    </div>

    <div class="cartao p-4">
        <h2 class="h6 mb-3">Adicionar item ao checklist</h2>
        <form method="POST" action="{{ route('producao.itens.store', $projeto) }}" class="row g-3">
            @csrf
            <div class="col-md-4">
                <label class="form-label" for="descricao">Descrição</label>
                <input maxlength="{{ LimitesValidacao::TEXTO }}" type="text" id="descricao" name="descricao" value="{{ old('descricao') }}"
                       class="form-control @error('descricao') is-invalid @enderror" placeholder="Ex.: Corte das chapas" required>
                @error('descricao') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label" for="ambiente_id">Ambiente</label>
                <select id="ambiente_id" name="ambiente_id" class="form-select @error('ambiente_id') is-invalid @enderror">
                    <option value="">-</option>
                    @foreach ($projeto->ambientes as $ambiente)
                        <option value="{{ $ambiente->id }}" @selected(old('ambiente_id') == $ambiente->id)>{{ $ambiente->nome }}</option>
                    @endforeach
                </select>
                @error('ambiente_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label" for="material_id">Material (baixa automática)</label>
                <select id="material_id" name="material_id" class="form-select @error('material_id') is-invalid @enderror">
                    <option value="">-</option>
                    @foreach ($materiaisDisponiveis as $material)
                        <option value="{{ $material->id }}" @selected(old('material_id') == $material->id)>
                            {{ $material->nome }}{{ $material->especificacao ? ' - '.$material->especificacao : '' }}
                        </option>
                    @endforeach
                </select>
                @error('material_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2">
                <label class="form-label" for="quantidade_total">Quantidade</label>
                <input max="{{ LimitesValidacao::QUANTIDADE }}" inputmode="decimal" type="number" step="0.001" min="0.001" id="quantidade_total" name="quantidade_total"
                       value="{{ old('quantidade_total') }}" class="form-control @error('quantidade_total') is-invalid @enderror"
                       placeholder="opcional">
                @error('quantidade_total') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-outline-primary">Adicionar item</button>
            </div>
        </form>
    </div>

    <div class="cartao mt-3">
        <div class="table-responsive">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Item</th>
                        <th>Ambiente</th>
                        <th>Material</th>
                        <th>Progresso</th>
                        <th>Status</th>
                        <th>Responsável</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($projeto->itensChecklist as $item)
                        <tr>
                            <td>{{ $item->descricao }}</td>
                            <td>{{ $item->ambiente?->nome ?: '-' }}</td>
                            <td>{{ $item->material?->nome ?: '-' }}</td>
                            <td style="min-width: 200px;">
                                <div class="barra-progresso"><span style="width: {{ $item->percentualConcluido() }}%"></span></div>
                                <small class="text-muted">
                                    @if ($item->temQuantidade())
                                        {{ $item->quantidade_concluida + 0 }} / {{ $item->quantidade_total + 0 }}
                                    @else
                                        {{ $item->percentualConcluido() }}%
                                    @endif
                                </small>
                            </td>
                            <td>
                                <span class="badge-situacao badge-situacao--{{ $item->status === 'concluido' ? 'disponivel' : ($item->status === 'em_andamento' ? 'baixo' : 'sem_estoque') }}">
                                    {{ $item->rotuloStatus() }}
                                </span>
                            </td>
                            <td>
                                @if ($item->responsavel_id)
                                    {{ $item->responsavel?->nome }}<br>
                                    <small class="text-muted">{{ $item->confirmado_em?->format('d/m/Y H:i') }}</small>
                                @else
                                    -
                                @endif
                            </td>
                            <td>
                                <div class="d-flex gap-2 justify-content-end align-items-center">
                                    @if ($item->status !== 'concluido')
                                        <form method="POST" action="{{ route('producao.itens.marcar', [$projeto, $item]) }}" class="d-flex gap-1">
                                            @csrf
                                            @method('PATCH')
                                            @if ($item->temQuantidade())
                                                <input inputmode="decimal" type="number" name="quantidade_concluida" step="0.001"
                                                       min="{{ $item->quantidade_concluida + 0 }}" max="{{ $item->quantidade_total + 0 }}"
                                                       value="{{ $item->quantidade_total + 0 }}"
                                                       class="form-control form-control-sm" style="width: 90px;">
                                            @endif
                                            <button type="submit" class="btn btn-primary btn-sm">Marcar</button>
                                        </form>
                                    @else
                                        <form method="POST" action="{{ route('producao.itens.marcar', [$projeto, $item]) }}">
                                            @csrf
                                            @method('PATCH')
                                            @if (! $item->temQuantidade())
                                                <input type="hidden" name="concluido" value="0">
                                                <button type="submit" class="btn btn-outline-secondary btn-sm">Reabrir</button>
                                            @endif
                                        </form>
                                    @endif
                                    <form method="POST" action="{{ route('producao.itens.destroy', [$projeto, $item]) }}"
                                          onsubmit="return confirm('Remover este item?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="tabela-acoes" style="border:0;background:none;" aria-label="Remover item">
                                            @include('layouts.partials.icone', ['nome' => 'lixeira'])
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="tabela-vazia">Nenhum item no checklist ainda.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
