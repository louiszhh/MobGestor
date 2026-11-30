@use('App\Support\LimitesValidacao')
@php($material = $material ?? null)
@php($codigoInicial = $codigoInicial ?? null)

@if ($errors->any())
    <div class="alert alert-danger">
        Verifique os campos destacados abaixo.
    </div>
@endif

<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label" for="nome">Nome</label>
        <input maxlength="{{ LimitesValidacao::TEXTO }}" type="text" id="nome" name="nome" value="{{ old('nome', $material?->nome) }}"
               class="form-control @error('nome') is-invalid @enderror" required>
        @error('nome') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="categoria">Categoria</label>
        <select id="categoria" name="categoria" class="form-select @error('categoria') is-invalid @enderror" required>
            <option value="">Selecione...</option>
            @foreach ($categorias as $categoria)
                <option value="{{ $categoria }}" @selected(old('categoria', $material?->categoria) === $categoria)>
                    {{ $categoria }}
                </option>
            @endforeach
        </select>
        @error('categoria') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="especificacao">Especificação</label>
        <input maxlength="{{ LimitesValidacao::TEXTO }}" type="text" id="especificacao" name="especificacao"
               value="{{ old('especificacao', $material?->especificacao) }}"
               class="form-control @error('especificacao') is-invalid @enderror"
               placeholder="ex. 2750x1850, 22mm, 3,5x16mm">
        @error('especificacao') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="codigo">Código de barras/QR</label>
        <div class="input-group">
            <input maxlength="{{ LimitesValidacao::TEXTO }}" type="text" id="codigo" name="codigo"
                   value="{{ old('codigo', $material?->codigo ?? $codigoInicial) }}"
                   class="form-control @error('codigo') is-invalid @enderror" placeholder="Opcional">
            <button type="button" class="btn btn-outline-secondary" data-leitor-codigo data-leitor-alvo="#codigo">
                @include('layouts.partials.icone', ['nome' => 'scanner']) Ler código
            </button>
        </div>
        @error('codigo') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="unidade">Unidade</label>
        <select id="unidade" name="unidade" class="form-select @error('unidade') is-invalid @enderror" required>
            <option value="">Selecione...</option>
            @foreach ($unidades as $unidade)
                <option value="{{ $unidade }}" @selected(old('unidade', $material?->unidade) === $unidade)>
                    {{ $unidade }}
                </option>
            @endforeach
        </select>
        @error('unidade') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="estoque_atual">Estoque atual</label>
        <input type="number" step="1" min="0" max="999999" id="estoque_atual" name="estoque_atual"
               value="{{ old('estoque_atual', $material?->estoque_atual ?? 0) }}"
               class="form-control @error('estoque_atual') is-invalid @enderror" required>
        @error('estoque_atual') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="estoque_minimo">Estoque mínimo</label>
        <input type="number" step="1" min="0" max="999999" id="estoque_minimo" name="estoque_minimo"
               value="{{ old('estoque_minimo', $material?->estoque_minimo ?? 0) }}"
               class="form-control @error('estoque_minimo') is-invalid @enderror" required>
        @error('estoque_minimo') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="custo_unitario">Custo unitário (R$)</label>
        <input max="{{ LimitesValidacao::VALOR }}" inputmode="decimal" type="number" step="0.01" min="0" id="custo_unitario" name="custo_unitario"
               value="{{ old('custo_unitario', $material?->custo_unitario ?? 0) }}"
               class="form-control @error('custo_unitario') is-invalid @enderror" required>
        @error('custo_unitario') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="localizacao">Localização</label>
        <input maxlength="{{ LimitesValidacao::TEXTO }}" type="text" id="localizacao" name="localizacao"
               value="{{ old('localizacao', $material?->localizacao) }}"
               class="form-control @error('localizacao') is-invalid @enderror" placeholder="ex. Depósito A">
        @error('localizacao') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-primary">{{ $textoBotao }}</button>
    <a href="{{ route('materiais.index') }}" class="btn btn-outline-secondary">Cancelar</a>
</div>

<script>
    // So metro aceita quantidade fracionada, entao o step dos campos de
    // quantidade acompanha a unidade escolhida (ver RF11-RF14).
    (function () {
        const campoUnidade = document.getElementById('unidade');
        const camposQuantidade = [document.getElementById('estoque_atual'), document.getElementById('estoque_minimo')];

        function ajustarStep() {
            const step = campoUnidade.value === 'm' ? '0.001' : '1';
            camposQuantidade.forEach((campo) => { campo.step = step; });
        }

        campoUnidade.addEventListener('change', ajustarStep);
        ajustarStep();
    })();
</script>
