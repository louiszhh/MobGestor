@use('App\Support\LimitesValidacao')
@extends('layouts.painel')

@section('titulo', $projeto->nome)

@php
    $abas = [
        'resumo' => 'Resumo',
        'ambientes' => 'Ambientes',
        'materiais' => 'Materiais',
    ];
@endphp

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>{{ $projeto->nome }}</h1>
            <p>{{ $projeto->cliente->nome }} &middot; {{ $projeto->tipo_imovel }}</p>
        </div>
        <div class="d-flex gap-2">
            {{-- O relatório mostra custo e margem, então o botão só aparece para
                 quem a rota deixa entrar. --}}
            @if (auth()->user()->isAdministrador() || auth()->user()->isProjetista())
                <a href="{{ route('projetos.relatorio', $projeto) }}" target="_blank"
                   class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                    @include('layouts.partials.icone', ['nome' => 'relatorios']) Imprimir relatório
                </a>
            @endif
            <a href="{{ route('projetos.custos.show', $projeto) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                @include('layouts.partials.icone', ['nome' => 'orcamentos']) Custos
            </a>
            <a href="{{ route('producao.show', $projeto) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                @include('layouts.partials.icone', ['nome' => 'producao']) Produção / Checklist
            </a>
            <a href="{{ route('projetos.edit', $projeto) }}" class="btn btn-outline-secondary d-inline-flex align-items-center gap-2">
                @include('layouts.partials.icone', ['nome' => 'lapis']) Editar
            </a>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <nav class="abas">
        @foreach ($abas as $chave => $rotulo)
            <a href="{{ route('projetos.show', ['projeto' => $projeto, 'aba' => $chave]) }}"
               @class(['abas__item', 'abas__item--ativo' => $aba === $chave])>{{ $rotulo }}</a>
        @endforeach
    </nav>

    @if ($aba === 'ambientes')
        <div class="cartao mt-3">
            <div class="barra-ferramentas justify-content-between">
                <strong>{{ $projeto->ambientes->count() }} ambiente(s)</strong>
                <a href="{{ route('projetos.ambientes', $projeto) }}" class="btn btn-outline-primary btn-sm">Gerenciar ambientes</a>
            </div>
            <div class="table-responsive">
                <table class="tabela">
                    <thead><tr><th>Ambiente</th><th>Descrição</th></tr></thead>
                    <tbody>
                        @forelse ($projeto->ambientes as $ambiente)
                            <tr><td>{{ $ambiente->nome }}</td><td>{{ $ambiente->descricao ?: '-' }}</td></tr>
                        @empty
                            <tr><td colspan="2" class="tabela-vazia">Nenhum ambiente cadastrado.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

    @elseif ($aba === 'materiais')
        <div class="cartao p-4 mt-3">
            <h2 class="h6 mb-3">Vincular material ao projeto</h2>
            <form method="POST" action="{{ route('projetos.materiais.store', $projeto) }}" class="row g-3" id="formulario-vincular-material">
                @csrf
                <div class="col-md-5">
                    <label class="form-label" for="material_id">Material</label>
                    <select id="material_id" name="material_id"
                            class="form-select @error('material_id') is-invalid @enderror" required>
                        <option value="">Selecione um material</option>
                        @foreach ($materiaisDisponiveis as $material)
                            <option value="{{ $material->id }}" data-unidade="{{ $material->unidade }}"
                                    @selected(old('material_id') == $material->id)>
                                {{ $material->nome }}{{ $material->especificacao ? ' - '.$material->especificacao : '' }}
                                (disponível {{ $material->quantidadeDisponivelParaReserva() + 0 }} {{ $material->unidade }})
                            </option>
                        @endforeach
                    </select>
                    @error('material_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="ambiente_id">Ambiente</label>
                    <select id="ambiente_id" name="ambiente_id"
                            class="form-select @error('ambiente_id') is-invalid @enderror">
                        <option value="">Sem ambiente (geral do projeto)</option>
                        @foreach ($projeto->ambientes as $ambiente)
                            <option value="{{ $ambiente->id }}" @selected(old('ambiente_id') == $ambiente->id)>
                                {{ $ambiente->nome }}
                            </option>
                        @endforeach
                    </select>
                    @error('ambiente_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="quantidade_prevista">Quantidade prevista</label>
                    <input max="{{ LimitesValidacao::QUANTIDADE }}" inputmode="decimal" type="number" step="0.001" min="0.001" id="quantidade_prevista" name="quantidade_prevista"
                           value="{{ old('quantidade_prevista') }}"
                           class="form-control @error('quantidade_prevista') is-invalid @enderror">
                    @error('quantidade_prevista') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-outline-primary w-100">Adicionar e reservar</button>
                </div>

                {{-- RF38, RF39: aparece só quando o material é em metro (fita de borda).
                     A metragem calculada preenche a quantidade prevista, que segue editável. --}}
                <fieldset class="col-12 border rounded p-3" id="calculadora-fita" hidden>
                    <legend class="h6 float-none">Calculadora de fita de borda</legend>
                    <div class="row g-3">
                        <div class="col-md-2">
                            <label class="form-label" for="fita_comprimento">Comprimento da peça (m)</label>
                            <input max="{{ LimitesValidacao::DIMENSAO_PECA }}" inputmode="decimal" type="number" step="0.001" min="0" id="fita_comprimento" name="fita_comprimento"
                                   value="{{ old('fita_comprimento') }}" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="fita_largura">Largura da peça (m)</label>
                            <input max="{{ LimitesValidacao::DIMENSAO_PECA }}" inputmode="decimal" type="number" step="0.001" min="0" id="fita_largura" name="fita_largura"
                                   value="{{ old('fita_largura') }}" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="fita_lados_compridos">Lados compridos com fita</label>
                            <select id="fita_lados_compridos" name="fita_lados_compridos" class="form-select">
                                @for ($i = 0; $i <= 2; $i++)
                                    <option value="{{ $i }}" @selected(old('fita_lados_compridos', 2) == $i)>{{ $i }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="fita_lados_curtos">Lados curtos com fita</label>
                            <select id="fita_lados_curtos" name="fita_lados_curtos" class="form-select">
                                @for ($i = 0; $i <= 2; $i++)
                                    <option value="{{ $i }}" @selected(old('fita_lados_curtos', 2) == $i)>{{ $i }}</option>
                                @endfor
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="fita_pecas">Peças iguais</label>
                            <input max="{{ LimitesValidacao::PECAS_IGUAIS }}" inputmode="numeric" type="number" step="1" min="1" id="fita_pecas" name="fita_pecas"
                                   value="{{ old('fita_pecas', 1) }}" class="form-control">
                        </div>
                        <div class="col-md-2 d-flex align-items-end">
                            <span class="form-text">Metragem sugerida: <strong id="fita-metragem">0</strong> m</span>
                        </div>
                    </div>
                </fieldset>
            </form>
        </div>

        <script>
            (function () {
                const selectMaterial = document.getElementById('material_id');
                const calculadora = document.getElementById('calculadora-fita');
                const campoQuantidade = document.getElementById('quantidade_prevista');
                const saidaMetragem = document.getElementById('fita-metragem');
                const campos = ['fita_comprimento', 'fita_largura', 'fita_lados_compridos', 'fita_lados_curtos', 'fita_pecas']
                    .map((id) => document.getElementById(id));

                function unidadeSelecionada() {
                    return selectMaterial.options[selectMaterial.selectedIndex]?.dataset.unidade ?? '';
                }

                function calcular() {
                    const [comprimento, largura, ladosCompridos, ladosCurtos, pecas] = campos.map((c) => parseFloat(c.value) || 0);
                    const metragem = Math.round((ladosCompridos * comprimento + ladosCurtos * largura) * Math.max(1, pecas) * 1000) / 1000;
                    saidaMetragem.textContent = metragem;
                    if (metragem > 0) {
                        campoQuantidade.value = metragem;
                    }
                }

                function alternarCalculadora() {
                    calculadora.hidden = unidadeSelecionada() !== 'm';
                    if (!calculadora.hidden) {
                        calcular();
                    }
                }

                selectMaterial.addEventListener('change', alternarCalculadora);
                campos.forEach((c) => c.addEventListener('input', calcular));
                alternarCalculadora();
            })();
        </script>

        @include('projetos.partials.materiais-lista', ['editavel' => true])

    @else
        <div class="painel-detalhe mt-3">
            <div class="cartao p-4">
                <h2 class="h6 mb-3">Dados do projeto</h2>
                <dl class="lista-dados">
                    <div><dt>Cliente</dt><dd>{{ $projeto->cliente->nome }}</dd></div>
                    <div><dt>Tipo de imóvel</dt><dd>{{ $projeto->tipo_imovel }}</dd></div>
                    <div><dt>Situação</dt><dd>{{ $projeto->rotuloStatus() }}</dd></div>
                    <div><dt>Data de início</dt><dd>{{ $projeto->data_inicio?->format('d/m/Y') ?: '-' }}</dd></div>
                    <div><dt>Previsão de entrega</dt><dd>{{ $projeto->previsao_entrega?->format('d/m/Y') ?: '-' }}</dd></div>
                </dl>
                @if ($projeto->descricao)
                    <p class="mt-3 mb-0 text-muted">{{ $projeto->descricao }}</p>
                @endif
            </div>

            <div class="cartao p-4">
                <h2 class="h6 mb-3">Números do projeto</h2>
                <dl class="lista-dados">
                    <div><dt>Ambientes</dt><dd>{{ $projeto->ambientes->count() }}</dd></div>
                    <div><dt>Materiais vinculados</dt><dd>{{ $projeto->materiais->count() }}</dd></div>
                    <div><dt>Custo previsto de materiais</dt><dd>R$ {{ number_format($projeto->custoMateriais(), 2, ',', '.') }}</dd></div>
                </dl>
                <a href="{{ route('projetos.ambientes', $projeto) }}" class="btn btn-outline-primary btn-sm mt-2">Gerenciar ambientes</a>
            </div>
        </div>
    @endif
@endsection
