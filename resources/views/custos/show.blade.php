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
            <h1>Custos do Projeto</h1>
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
                <span class="cartao-indicador__rotulo">Custo total do projeto (RF41)</span>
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
            <span class="cartao-indicador__icone cartao-indicador__icone--vermelho">@include('layouts.partials.icone', ['nome' => 'orcamentos'])</span>
            <span>
                <span class="cartao-indicador__valor d-block">R$ {{ number_format($custos['despesas'], 2, ',', '.') }}</span>
                <span class="cartao-indicador__rotulo">Despesas &middot; {{ $pct($custos['despesas']) }}%</span>
            </span>
        </div>
    </div>

    <div class="painel-detalhe">
        <div class="cartao p-4">
            <h2 class="h6 mb-3">Detalhamento dos custos</h2>
            <table class="tabela">
                <thead><tr><th>Categoria</th><th>Valor</th><th>% do total</th></tr></thead>
                <tbody>
                    <tr><td>Materiais utilizados no projeto</td><td>R$ {{ number_format($custos['materiais'], 2, ',', '.') }}</td><td>{{ $pct($custos['materiais']) }}%</td></tr>
                    <tr><td>Mão de obra (serviços de marcenaria)</td><td>R$ {{ number_format($custos['mao_de_obra'], 2, ',', '.') }}</td><td>{{ $pct($custos['mao_de_obra']) }}%</td></tr>
                    <tr><td>Deslocamento (frete, combustível, viagem)</td><td>R$ {{ number_format($custos['deslocamento'], 2, ',', '.') }}</td><td>{{ $pct($custos['deslocamento']) }}%</td></tr>
                    <tr><td>Outras despesas</td><td>R$ {{ number_format($custos['despesas'] - $custos['deslocamento'], 2, ',', '.') }}</td><td>{{ $pct($custos['despesas'] - $custos['deslocamento']) }}%</td></tr>
                </tbody>
                <tfoot>
                    <tr><td class="fw-bold">Total geral</td><td class="fw-bold">R$ {{ number_format($custos['total'], 2, ',', '.') }}</td><td class="fw-bold">100%</td></tr>
                </tfoot>
            </table>
        </div>

        <div class="cartao p-4">
            <h2 class="h6 mb-3">Resumo do orçamento (RF40)</h2>
            <dl class="lista-dados">
                <div><dt>Valor do orçamento aprovado</dt><dd>{{ $projeto->valor_orcamento ? 'R$ '.number_format($projeto->valor_orcamento, 2, ',', '.') : 'Não informado' }}</dd></div>
                <div><dt>Custo total do projeto</dt><dd>R$ {{ number_format($custos['total'], 2, ',', '.') }}</dd></div>
                @if ($saldo !== null)
                    <div><dt>Saldo disponível</dt><dd>R$ {{ number_format($saldo, 2, ',', '.') }}</dd></div>
                @endif
            </dl>
            @if ($saldo !== null)
                <div class="alert {{ $saldo >= 0 ? 'alert-success' : 'alert-danger' }} mt-3 mb-0">
                    {{ $saldo >= 0 ? 'Dentro do orçamento.' : 'Custo acima do orçamento aprovado.' }}
                </div>
            @endif
        </div>
    </div>

    <div class="cartao p-4 mt-3">
        <h2 class="h6 mb-3">Despesas adicionais (RF36, RF37)</h2>
        <form method="POST" action="{{ route('projetos.despesas.store', $projeto) }}" class="row g-3">
            @csrf
            <div class="col-md-2">
                <label class="form-label" for="tipo">Tipo</label>
                <select id="tipo" name="tipo" class="form-select" required>
                    @foreach ($tiposDespesa as $valor => $rotulo)
                        <option value="{{ $valor }}">{{ $rotulo }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label" for="descricao">Descrição</label>
                <input type="text" id="descricao" name="descricao" value="{{ old('descricao') }}" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="valor">Valor (R$)</label>
                <input type="number" step="0.01" min="0" id="valor" name="valor" value="{{ old('valor') }}" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="data">Data</label>
                <input type="date" id="data" name="data" value="{{ old('data') }}" class="form-control">
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <button type="submit" class="btn btn-outline-primary w-100">+</button>
            </div>
        </form>

        <div class="table-responsive mt-3">
            <table class="tabela">
                <thead><tr><th>Data</th><th>Tipo</th><th>Descrição</th><th>Valor</th><th class="text-end">Ações</th></tr></thead>
                <tbody>
                    @forelse ($projeto->despesas as $despesa)
                        <tr>
                            <td>{{ $despesa->data?->format('d/m/Y') ?: '-' }}</td>
                            <td>{{ $despesa->rotuloTipo() }}</td>
                            <td>{{ $despesa->descricao }}</td>
                            <td>R$ {{ number_format($despesa->valor, 2, ',', '.') }}</td>
                            <td>
                                <span class="tabela-acoes">
                                    <form method="POST" action="{{ route('projetos.despesas.destroy', [$projeto, $despesa]) }}"
                                          onsubmit="return confirm('Remover esta despesa?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" aria-label="Remover despesa">@include('layouts.partials.icone', ['nome' => 'lixeira'])</button>
                                    </form>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="tabela-vazia">Nenhuma despesa registrada.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="cartao p-4 mt-3">
        <h2 class="h6 mb-3">Cálculo de fita de borda (RF38, RF39)</h2>
        <form method="POST" action="{{ route('projetos.fita.store', $projeto) }}" class="row g-3">
            @csrf
            <div class="col-md-3">
                <label class="form-label" for="descricao_fita">Peça (opcional)</label>
                <input type="text" id="descricao_fita" name="descricao" value="{{ old('descricao') }}" class="form-control" placeholder="Ex.: Prateleiras">
            </div>
            <div class="col-md-2">
                <label class="form-label" for="comprimento_mm">Comprimento (mm)</label>
                <input type="number" min="1" id="comprimento_mm" name="comprimento_mm" value="{{ old('comprimento_mm') }}" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="largura_mm">Largura (mm)</label>
                <input type="number" min="1" id="largura_mm" name="largura_mm" value="{{ old('largura_mm') }}" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="quantidade_pecas">Peças</label>
                <input type="number" min="1" id="quantidade_pecas" name="quantidade_pecas" value="{{ old('quantidade_pecas', 1) }}" class="form-control" required>
            </div>
            <div class="col-md-2">
                <label class="form-label" for="lados_com_fita">Lados com fita</label>
                <select id="lados_com_fita" name="lados_com_fita" class="form-select" required>
                    @for ($i = 1; $i <= 4; $i++)
                        <option value="{{ $i }}" @selected(old('lados_com_fita', 4) == $i)>{{ $i }}</option>
                    @endfor
                </select>
            </div>
            <div class="col-md-1 d-flex align-items-end">
                <button type="submit" class="btn btn-outline-primary w-100">=</button>
            </div>
        </form>

        <div class="table-responsive mt-3">
            <table class="tabela">
                <thead><tr><th>Peça</th><th>Dimensões</th><th>Peças</th><th>Lados</th><th>Metragem necessária</th><th class="text-end">Ações</th></tr></thead>
                <tbody>
                    @forelse ($projeto->calculosFita as $calculo)
                        <tr>
                            <td>{{ $calculo->descricao ?: '-' }}</td>
                            <td>{{ $calculo->comprimento_mm }} x {{ $calculo->largura_mm }} mm</td>
                            <td>{{ $calculo->quantidade_pecas }}</td>
                            <td>{{ $calculo->lados_com_fita }}</td>
                            <td>{{ $calculo->metragem_calculada + 0 }} m</td>
                            <td>
                                <span class="tabela-acoes">
                                    <form method="POST" action="{{ route('projetos.fita.destroy', [$projeto, $calculo]) }}"
                                          onsubmit="return confirm('Remover este cálculo?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" aria-label="Remover cálculo">@include('layouts.partials.icone', ['nome' => 'lixeira'])</button>
                                    </form>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="tabela-vazia">Nenhum cálculo de fita salvo.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
