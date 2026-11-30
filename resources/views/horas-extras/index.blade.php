@use('App\Support\LimitesValidacao')
@extends('layouts.painel')

@section('titulo', 'Horas extras')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Horas extras</h1>
            {{-- RF26, RF27 --}}
            <p>Registro mensal de horas extras, com valor calculado automaticamente.</p>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="cartoes-indicadores">
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--azul">
                @include('layouts.partials.icone', ['nome' => 'relatorios'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">R$ {{ number_format($valorHora, 2, ',', '.') }}</span>
                <span class="cartao-indicador__rotulo">Valor da hora</span>
            </span>
        </div>
        <div class="cartao cartao-indicador">
            <span class="cartao-indicador__icone cartao-indicador__icone--verde">
                @include('layouts.partials.icone', ['nome' => 'check'])
            </span>
            <span>
                <span class="cartao-indicador__valor d-block">R$ {{ number_format($totalMes, 2, ',', '.') }}</span>
                <span class="cartao-indicador__rotulo">Total do mês</span>
            </span>
        </div>
    </div>

    <div class="cartao p-4">
        <h2 class="h6 mb-3">Registrar horas extras</h2>
        <form method="POST" action="{{ route('horas-extras.store') }}" class="row g-3">
            @csrf
            <div class="col-md-5">
                <label class="form-label" for="funcionario_id">Funcionário</label>
                <select id="funcionario_id" name="funcionario_id"
                        class="form-select @error('funcionario_id') is-invalid @enderror" required>
                    <option value="">Selecione o funcionário</option>
                    @foreach ($funcionarios as $funcionario)
                        <option value="{{ $funcionario->id }}" @selected(old('funcionario_id') == $funcionario->id)>
                            {{ $funcionario->nome }}
                        </option>
                    @endforeach
                </select>
                @error('funcionario_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-3">
                <label class="form-label" for="data">Data / competência</label>
                <input min="{{ LimitesValidacao::DATA_MINIMA }}" max="{{ LimitesValidacao::DATA_MAXIMA }}" type="date" id="data" name="data" value="{{ old('data', now()->format('Y-m-d')) }}"
                       class="form-control @error('data') is-invalid @enderror" required>
                @error('data') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2">
                <label class="form-label" for="quantidade_horas">Horas</label>
                <input max="744" inputmode="decimal" type="number" step="0.25" min="0.25" id="quantidade_horas" name="quantidade_horas"
                       value="{{ old('quantidade_horas') }}"
                       class="form-control @error('quantidade_horas') is-invalid @enderror" required>
                @error('quantidade_horas') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-md-2 d-flex align-items-end">
                <button type="submit" class="btn btn-primary w-100">Registrar</button>
            </div>
        </form>
    </div>

    <div class="cartao mt-3">
        <form method="GET" action="{{ route('horas-extras.index') }}" class="barra-ferramentas">
            <select name="funcionario_id" class="form-select" style="max-width: 260px;" onchange="this.form.submit()">
                <option value="">Todos os funcionários</option>
                @foreach ($funcionarios as $funcionario)
                    <option value="{{ $funcionario->id }}" @selected($funcionarioSelecionado == $funcionario->id)>
                        {{ $funcionario->nome }}
                    </option>
                @endforeach
            </select>
            @if ($funcionarioSelecionado)
                <a href="{{ route('horas-extras.index') }}" class="btn btn-link px-1">Limpar</a>
            @endif
        </form>

        <div class="table-responsive">
            <table class="tabela">
                <thead>
                    <tr>
                        <th>Funcionário</th>
                        <th>Data / competência</th>
                        <th>Horas</th>
                        <th>Valor calculado</th>
                        <th class="text-end">Ações</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($horasExtras as $registro)
                        <tr>
                            <td>{{ $registro->funcionario->nome }}</td>
                            <td>{{ $registro->data->format('d/m/Y') }}</td>
                            <td>{{ $registro->quantidade_horas + 0 }} h</td>
                            <td>R$ {{ number_format($registro->valor_calculado, 2, ',', '.') }}</td>
                            <td>
                                <span class="tabela-acoes">
                                    <form method="POST" action="{{ route('horas-extras.destroy', $registro) }}"
                                          onsubmit="return confirm('Remover este registro de horas extras?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" aria-label="Remover registro">
                                            @include('layouts.partials.icone', ['nome' => 'lixeira'])
                                        </button>
                                    </form>
                                </span>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="tabela-vazia">Nenhum registro de horas extras.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="rodape-tabela">
            <span>Mostrando {{ $horasExtras->count() }} de {{ $horasExtras->total() }} registros</span>
            {{ $horasExtras->links() }}
        </div>
    </div>
@endsection
