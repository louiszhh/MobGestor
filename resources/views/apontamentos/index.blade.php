@extends('layouts.painel')

@section('titulo', 'Apontamento de horas')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Apontamento de horas</h1>
            <p>Horas extras (RF26-RF27) e horas trabalhadas por projeto (RF34-RF35).</p>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="cartoes-indicadores" style="grid-template-columns: repeat(2, 1fr);">
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--azul">
                @include('layouts.partials.icone', ['nome' => 'configuracoes'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">R$ {{ number_format($valorHora, 2, ',', '.') }}</span>
                <span class="cartao-indicador__rotulo">Valor da hora (Configurações)</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--verde">
                @include('layouts.partials.icone', ['nome' => 'relatorios'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">{{ $totalHorasMes + 0 }} h</span>
                <span class="cartao-indicador__rotulo">Horas apontadas no mês</span>
            </span>
        </div>
    </div>

    <div class="cartao p-4">
        <h2 class="h6 mb-3">Registrar apontamento</h2>
        <form method="POST" action="{{ route('apontamentos.store') }}" class="row g-3">
            @csrf
            <div class="col-md-3">
                <label class="form-label" for="funcionario_id">Funcionário</label>
                <select id="funcionario_id" name="funcionario_id" class="form-select @error('funcionario_id') is-invalid @enderror" required>
                    <option value="">Selecione</option>
                    @foreach ($funcionarios as $funcionario)
                        <option value="{{ $funcionario->id }}" @selected(old('funcionario_id') == $funcionario->id)>{{ $funcionario->nome }}</option>
                    @endforeach
                </select>
                @error('funcionario_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2">
                <label class="form-label" for="tipo">Tipo</label>
                <select id="tipo" name="tipo" class="form-select" required>
                    <option value="projeto" @selected(old('tipo') === 'projeto')>Projeto</option>
                    <option value="extra" @selected(old('tipo', 'extra') === 'extra')>Hora extra</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="projeto_id">Projeto</label>
                <select id="projeto_id" name="projeto_id" class="form-select @error('projeto_id') is-invalid @enderror">
                    <option value="">Nenhum (hora extra)</option>
                    @foreach ($projetos as $projeto)
                        <option value="{{ $projeto->id }}" @selected(old('projeto_id') == $projeto->id)>{{ $projeto->nome }}</option>
                    @endforeach
                </select>
                @error('projeto_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2">
                <label class="form-label" for="data">Data</label>
                <input type="date" id="data" name="data" value="{{ old('data', now()->format('Y-m-d')) }}"
                       class="form-control @error('data') is-invalid @enderror" required>
                @error('data') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2">
                <label class="form-label" for="quantidade_horas">Horas</label>
                <input type="number" step="0.25" min="0.25" max="24" id="quantidade_horas" name="quantidade_horas"
                       value="{{ old('quantidade_horas') }}" class="form-control @error('quantidade_horas') is-invalid @enderror" required>
                @error('quantidade_horas') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-10">
                <label class="form-label" for="observacao">Observação (opcional)</label>
                <input type="text" id="observacao" name="observacao" value="{{ old('observacao') }}" class="form-control">
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-outline-primary w-100">Registrar</button>
            </div>
        </form>
    </div>

    <div class="cartao mt-3">
        <form method="GET" action="{{ route('apontamentos.index') }}" class="barra-ferramentas">
            <select name="funcionario_id" class="form-select" style="max-width: 240px;" onchange="this.form.submit()">
                <option value="">Todos os funcionários</option>
                @foreach ($funcionarios as $funcionario)
                    <option value="{{ $funcionario->id }}" @selected($funcionarioSelecionado == $funcionario->id)>{{ $funcionario->nome }}</option>
                @endforeach
            </select>
            <select name="tipo" class="form-select" style="max-width: 180px;" onchange="this.form.submit()">
                <option value="">Todos os tipos</option>
                <option value="projeto" @selected($tipoSelecionado === 'projeto')>Projeto</option>
                <option value="extra" @selected($tipoSelecionado === 'extra')>Hora extra</option>
            </select>
            @if ($funcionarioSelecionado || $tipoSelecionado)
                <a href="{{ route('apontamentos.index') }}" class="btn btn-link px-1">Limpar</a>
            @endif
        </form>

        <div class="table-responsive">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Data</th>
                        <th>Funcionário</th>
                        <th>Tipo</th>
                        <th>Projeto</th>
                        <th>Horas</th>
                        <th>Valor</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($apontamentos as $apontamento)
                        <tr>
                            <td>{{ $apontamento->data->format('d/m/Y') }}</td>
                            <td>{{ $apontamento->funcionario->nome }}</td>
                            <td>
                                <span class="badge-situacao badge-situacao--{{ $apontamento->tipo === 'extra' ? 'baixo' : 'disponivel' }}">
                                    {{ $apontamento->tipo === 'extra' ? 'Hora extra' : 'Projeto' }}
                                </span>
                            </td>
                            <td>{{ $apontamento->projeto?->nome ?: '-' }}</td>
                            <td>{{ $apontamento->quantidade_horas + 0 }} h</td>
                            <td>R$ {{ number_format($apontamento->valor(), 2, ',', '.') }}</td>
                            <td>
                                <span class="tabela-acoes">
                                    <form method="POST" action="{{ route('apontamentos.destroy', $apontamento) }}"
                                          onsubmit="return confirm('Remover este apontamento?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Remover apontamento">
                                            @include('layouts.partials.icone', ['nome' => 'lixeira'])
                                        </button>
                                    </form>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="tabela-vazia">Nenhum apontamento registrado.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="rodape-tabela">
            <span>Mostrando {{ $apontamentos->count() }} de {{ $apontamentos->total() }} apontamentos</span>
            {{ $apontamentos->links() }}
        </div>
    </div>
@endsection
