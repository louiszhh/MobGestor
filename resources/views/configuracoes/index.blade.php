@use('App\Support\LimitesValidacao')
@extends('layouts.painel')

@section('titulo', 'Configurações')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Configurações</h1>
            <p>Parâmetros gerais do sistema.</p>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    <div class="cartao p-4" style="max-width: 480px;">
        <form method="POST" action="{{ route('configuracoes.update') }}">
            @csrf
            @method('PUT')

            <label class="form-label" for="valor_hora">Valor da hora de trabalho (R$)</label>
            <input max="{{ LimitesValidacao::VALOR_HORA }}" inputmode="decimal" type="number" step="0.01" min="0" id="valor_hora" name="valor_hora"
                   value="{{ old('valor_hora', number_format($valorHora, 2, '.', '')) }}"
                   class="form-control @error('valor_hora') is-invalid @enderror" required>
            @error('valor_hora') <div class="invalid-feedback">{{ $message }}</div> @enderror
            <p class="text-muted small mt-2">Usado para calcular o valor das horas extras dos funcionários.</p>

            <button type="submit" class="btn btn-primary mt-2">Salvar</button>
        </form>
    </div>
@endsection
