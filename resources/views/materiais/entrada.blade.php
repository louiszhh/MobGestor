@extends('layouts.painel')

@section('titulo', 'Entrada de material')

@section('conteudo')
    <div class="pagina-cabecalho">
        <div>
            <h1>Entrada de material</h1>
            {{-- RF11, RF14 --}}
            <p>Soma a quantidade informada ao estoque de um material já cadastrado.</p>
        </div>
    </div>

    <div class="cartao p-4">
        @if ($errors->any())
            <div class="alert alert-danger">
                Verifique os campos destacados abaixo.
            </div>
        @endif

        <form method="POST" action="{{ route('materiais.entrada.store') }}" id="formulario-entrada">
            @csrf

            <div class="row g-3">
                @include('materiais.partials.busca-codigo')

                <div class="col-md-8">
                    <label class="form-label" for="material_id">Material</label>
                    <select id="material_id" name="material_id"
                            class="form-select @error('material_id') is-invalid @enderror" required>
                        <option value="">Selecione o material...</option>
                        @foreach ($materiais as $material)
                            <option value="{{ $material->id }}"
                                    data-unidade="{{ $material->unidade }}"
                                    data-estoque-atual="{{ $material->estoque_atual + 0 }}"
                                    data-codigo="{{ $material->codigo }}"
                                    @selected(old('material_id') == $material->id)>
                                {{ $material->nome }}{{ $material->especificacao ? ' - '.$material->especificacao : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('material_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="estoque_atual_exibicao">Estoque atual</label>
                    <input type="text" id="estoque_atual_exibicao" class="form-control" value="" readonly
                           placeholder="Selecione um material">
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="quantidade">Quantidade que está entrando</label>
                    <input inputmode="decimal" type="number" step="1" min="1" max="999999" id="quantidade" name="quantidade"
                           value="{{ old('quantidade') }}"
                           class="form-control @error('quantidade') is-invalid @enderror" required>
                    @error('quantidade') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    <div class="form-text" id="dica-unidade"></div>
                </div>
            </div>

            <div class="d-flex gap-2 mt-4">
                <button type="submit" class="btn btn-primary">Registrar entrada</button>
                <a href="{{ route('materiais.index') }}" class="btn btn-outline-secondary">Cancelar</a>
            </div>
        </form>
    </div>

    <script>
        // Mostra o estoque atual (somente leitura) e avisa se a unidade exige
        // quantidade inteira (so metro aceita fracao, ver RF11-RF14).
        document.getElementById('material_id').addEventListener('change', function () {
            const opcao = this.options[this.selectedIndex];
            const estoqueAtual = opcao.dataset.estoqueAtual ?? '';
            const unidade = opcao.dataset.unidade ?? '';

            document.getElementById('estoque_atual_exibicao').value = estoqueAtual !== '' ? estoqueAtual + ' ' + unidade : '';

            const campoQuantidade = document.getElementById('quantidade');
            const dica = document.getElementById('dica-unidade');

            if (unidade === 'm') {
                campoQuantidade.step = '0.001';
                campoQuantidade.min = '0.001';
                dica.textContent = 'Unidade em metro, aceita valor com fração.';
            } else if (unidade) {
                campoQuantidade.step = '1';
                campoQuantidade.min = '1';
                dica.textContent = 'Unidade ' + unidade + ', quantidade deve ser um número inteiro.';
            } else {
                dica.textContent = '';
            }
        });
    </script>
@endsection
