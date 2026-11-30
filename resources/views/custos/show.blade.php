@use('App\Support\LimitesValidacao')
@extends('layouts.painel')

@section('titulo', 'Custos - '.$projeto->nome)

@php
    $total = $custos['total'];
    $pct = fn ($v) => $total > 0 ? round($v / $total * 100, 1) : 0;
    $saldo = $projeto->saldoOrcamento();
@endphp

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Custos do projeto</h1>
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
            <span class="cartao-indicador__icone cartao-indicador__icone--azul">@include('layouts.partials.icone', ['nome' => 'orcamentos'])</span>
            <span>
                <span class="cartao-indicador__valor d-block">R$ {{ number_format($custos['total'], 2, ',', '.') }}</span>
                <span class="cartao-indicador__rotulo">Custo total do projeto</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--verde">@include('layouts.partials.icone', ['nome' => 'materiais'])</span>
            <span>
                <span class="cartao-indicador__valor d-block">R$ {{ number_format($custos['materiais'], 2, ',', '.') }}</span>
                <span class="cartao-indicador__rotulo">Materiais &middot; {{ $pct($custos['materiais']) }}%</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--ambar">@include('layouts.partials.icone', ['nome' => 'funcionarios'])</span>
            <span>
                <span class="cartao-indicador__valor d-block">R$ {{ number_format($custos['mao_de_obra'], 2, ',', '.') }}</span>
                <span class="cartao-indicador__rotulo">Mão de obra &middot; {{ $pct($custos['mao_de_obra']) }}%</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--vermelho">@include('layouts.partials.icone', ['nome' => 'estoque'])</span>
            <span>
                <span class="cartao-indicador__valor d-block">R$ {{ number_format($custos['despesas'], 2, ',', '.') }}</span>
                <span class="cartao-indicador__rotulo">Despesas &middot; {{ $pct($custos['despesas']) }}%</span>
            </span>
        </div>
    </div>

    <div class="painel-detalhe">
        <div class="cartao p-4">
            <h2 class="h6 mb-3">Detalhamento dos custos</h2>
            <div class="table-responsive">
                <table class="tabela">
                    <thead>
                        <tr><th>Categoria</th><th>Valor</th><th>% do total</th></tr>
                    </thead>
                    <tbody>
                        <tr><td>Materiais</td><td>R$ {{ number_format($custos['materiais'], 2, ',', '.') }}</td><td>{{ $pct($custos['materiais']) }}%</td></tr>
                        <tr><td>Mão de obra</td><td>R$ {{ number_format($custos['mao_de_obra'], 2, ',', '.') }}</td><td>{{ $pct($custos['mao_de_obra']) }}%</td></tr>
                        <tr><td>Deslocamento (frete)</td><td>R$ {{ number_format($custos['deslocamento'], 2, ',', '.') }}</td><td>{{ $pct($custos['deslocamento']) }}%</td></tr>
                        <tr><td>Outras despesas</td><td>R$ {{ number_format($custos['despesas'] - $custos['deslocamento'], 2, ',', '.') }}</td><td>{{ $pct($custos['despesas'] - $custos['deslocamento']) }}%</td></tr>
                    </tbody>
                    <tfoot>
                        <tr><td class="fw-bold">Total geral</td><td class="fw-bold">R$ {{ number_format($custos['total'], 2, ',', '.') }}</td><td class="fw-bold">100%</td></tr>
                    </tfoot>
                </table>
            </div>
        </div>

        <div class="cartao p-4">
            <h2 class="h6 mb-3">Resumo do orçamento</h2>
            <dl class="lista-dados">
                <div><dt>Valor do orçamento aprovado</dt><dd>{{ $projeto->valor_orcamento !== null ? 'R$ '.number_format($projeto->valor_orcamento, 2, ',', '.') : 'Não informado' }}</dd></div>
                <div><dt>Custo total do projeto</dt><dd>R$ {{ number_format($custos['total'], 2, ',', '.') }}</dd></div>
                @if ($saldo !== null)
                    <div><dt>Saldo disponível</dt><dd>R$ {{ number_format($saldo, 2, ',', '.') }}</dd></div>
                @endif
            </dl>
            @if ($saldo !== null)
                <div class="alert {{ $saldo >= 0 ? 'alert-success' : 'alert-danger' }} mt-2 mb-0">
                    {{ $saldo >= 0 ? 'Dentro do orçamento aprovado.' : 'Custo acima do orçamento aprovado.' }}
                </div>
            @endif
        </div>
    </div>

    <div class="cartao p-4 mt-3">
        <h2 class="h6 mb-3">Mão de obra</h2>
        <form method="POST" action="{{ route('projetos.horas.store', $projeto) }}" class="row g-3">
            @csrf
            <div class="col-md-5">
                <label class="form-label" for="funcionario_id">Funcionário</label>
                <select id="funcionario_id" name="funcionario_id"
                        class="form-select @error('funcionario_id') is-invalid @enderror" required>
                    <option value="">Selecione o funcionário</option>
                    @foreach ($funcionarios as $funcionario)
                        <option value="{{ $funcionario->id }}" @selected(old('funcionario_id') == $funcionario->id)>{{ $funcionario->nome }}</option>
                    @endforeach
                </select>
                @error('funcionario_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label" for="data_hora">Data</label>
                <input min="{{ LimitesValidacao::DATA_MINIMA }}" max="{{ LimitesValidacao::DATA_MAXIMA }}" type="date" id="data_hora" name="data" value="{{ old('data', now()->format('Y-m-d')) }}"
                       class="form-control @error('data') is-invalid @enderror" required>
                @error('data') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2">
                <label class="form-label" for="quantidade_horas">Horas</label>
                <input inputmode="decimal" type="number" step="0.25" min="0.25" max="24" id="quantidade_horas" name="quantidade_horas"
                       value="{{ old('quantidade_horas') }}" class="form-control @error('quantidade_horas') is-invalid @enderror" required>
                @error('quantidade_horas') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-outline-primary w-100">Adicionar</button>
            </div>
        </form>

        <div class="table-responsive mt-3">
            <table class="tabela">
                <thead>
                    <tr><th>Funcionário</th><th>Data</th><th>Horas</th><th class="text-end">Ações</th></tr>
                </thead>
                <tbody>
                    @forelse ($projeto->horasTrabalhadas as $hora)
                        <tr>
                            <td>{{ $hora->funcionario->nome }}</td>
                            <td>{{ $hora->data->format('d/m/Y') }}</td>
                            <td>{{ $hora->quantidade_horas + 0 }} h</td>
                            <td>
                                <span class="tabela-acoes">
                                    <form method="POST" action="{{ route('projetos.horas.destroy', [$projeto, $hora]) }}"
                                          onsubmit="return confirm('Remover este registro de horas?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Remover horas">
                                            @include('layouts.partials.icone', ['nome' => 'lixeira'])
                                        </button>
                                    </form>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="tabela-vazia">Nenhuma hora trabalhada registrada.</td></tr>
                    @endforelse
                </tbody>
                @if ($projeto->horasTrabalhadas->isNotEmpty())
                    <tfoot>
                        <tr>
                            <td class="text-end fw-bold">{{ $projeto->horasTrabalhadas->sum('quantidade_horas') + 0 }} h</td>
                            <td colspan="3" class="fw-bold">Custo de mão de obra: R$ {{ number_format($custos['mao_de_obra'], 2, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>

    <div class="cartao p-4 mt-3">
        <h2 class="h6 mb-3">Despesas adicionais</h2>
        <form method="POST" action="{{ route('projetos.despesas.store', $projeto) }}" class="row g-3">
            @csrf
            <div class="col-md-2">
                <label class="form-label" for="tipo">Tipo</label>
                <select id="tipo" name="tipo" class="form-select @error('tipo') is-invalid @enderror" required>
                    @foreach ($tiposDespesa as $valor => $rotulo)
                        <option value="{{ $valor }}" @selected(old('tipo') === $valor)>{{ $rotulo }}</option>
                    @endforeach
                </select>
                @error('tipo') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-7">
                <label class="form-label" for="descricao">Descrição (opcional)</label>
                <input maxlength="{{ LimitesValidacao::TEXTO }}" type="text" id="descricao" name="descricao" value="{{ old('descricao') }}"
                       class="form-control @error('descricao') is-invalid @enderror" placeholder="Ex.: Transporte de materiais">
                @error('descricao') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2">
                <label class="form-label" for="valor">Valor (R$)</label>
                <input max="{{ LimitesValidacao::VALOR }}" inputmode="decimal" type="number" step="0.01" min="0" id="valor" name="valor" value="{{ old('valor') }}"
                       class="form-control @error('valor') is-invalid @enderror" required>
                @error('valor') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <button type="submit" class="btn btn-outline-primary w-100">Adicionar</button>
            </div>
        </form>

        <div class="table-responsive mt-3">
            <table class="tabela">
                <thead>
                    <tr><th>Tipo</th><th>Descrição</th><th>Valor</th><th class="text-end">Ações</th></tr>
                </thead>
                <tbody>
                    @forelse ($projeto->despesas as $despesa)
                        <tr>
                            <td>{{ $despesa->rotuloTipo() }}</td>
                            <td>{{ $despesa->descricao ?: '-' }}</td>
                            <td>R$ {{ number_format($despesa->valor, 2, ',', '.') }}</td>
                            <td>
                                <span class="tabela-acoes">
                                    <form method="POST" action="{{ route('projetos.despesas.destroy', [$projeto, $despesa]) }}"
                                          onsubmit="return confirm('Remover esta despesa?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Remover despesa">
                                            @include('layouts.partials.icone', ['nome' => 'lixeira'])
                                        </button>
                                    </form>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="tabela-vazia">Nenhuma despesa registrada.</td></tr>
                    @endforelse
                </tbody>
                @if ($projeto->despesas->isNotEmpty())
                    <tfoot>
                        <tr>
                            <td colspan="2" class="text-end fw-bold">Total de despesas</td>
                            <td colspan="2" class="fw-bold">R$ {{ number_format($custos['despesas'], 2, ',', '.') }}</td>
                        </tr>
                        <tr>
                            <td colspan="2" class="text-end text-muted">Sendo deslocamento (frete)</td>
                            <td colspan="2" class="text-muted">R$ {{ number_format($custos['deslocamento'], 2, ',', '.') }}</td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
@endsection
