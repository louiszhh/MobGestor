@use('App\Support\LimitesValidacao')
@php($projeto = $projeto ?? null)

@if ($errors->any())
    <div class="alert alert-danger">Verifique os campos destacados abaixo.</div>
@endif

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="cliente_id">Cliente</label>
        <select id="cliente_id" name="cliente_id" class="form-select @error('cliente_id') is-invalid @enderror" required>
            <option value="">Selecione um cliente</option>
            @foreach ($clientes as $cliente)
                <option value="{{ $cliente->id }}" @selected(old('cliente_id', $projeto?->cliente_id) == $cliente->id)>
                    {{ $cliente->nome }}
                </option>
            @endforeach
        </select>
        @error('cliente_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <a href="{{ route('clientes.create') }}" class="small d-inline-block mt-1">+ Novo cliente</a>
    </div>

    <div class="col-md-6">
        <label class="form-label" for="nome">Nome do projeto</label>
        <input maxlength="{{ LimitesValidacao::TEXTO }}" type="text" id="nome" name="nome" value="{{ old('nome', $projeto?->nome) }}"
               class="form-control @error('nome') is-invalid @enderror" placeholder="Ex.: Cozinha Planejada" required>
        @error('nome') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="tipo_imovel">Tipo de imóvel</label>
        <select id="tipo_imovel" name="tipo_imovel" class="form-select @error('tipo_imovel') is-invalid @enderror" required>
            <option value="">Selecione o tipo</option>
            @foreach ($tiposImovel as $tipo)
                <option value="{{ $tipo }}" @selected(old('tipo_imovel', $projeto?->tipo_imovel) === $tipo)>{{ $tipo }}</option>
            @endforeach
        </select>
        @error('tipo_imovel') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="status">Situação</label>
        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
            @foreach ($situacoes as $valor => $rotulo)
                <option value="{{ $valor }}" @selected(old('status', $projeto?->status ?? 'orcamento') === $valor)>{{ $rotulo }}</option>
            @endforeach
        </select>
        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4"></div>

    <div class="col-md-4">
        <label class="form-label" for="data_inicio">Data de início</label>
        <input min="{{ LimitesValidacao::DATA_MINIMA }}" max="{{ LimitesValidacao::DATA_MAXIMA }}" type="date" id="data_inicio" name="data_inicio"
               value="{{ old('data_inicio', $projeto?->data_inicio?->format('Y-m-d')) }}"
               class="form-control @error('data_inicio') is-invalid @enderror">
        @error('data_inicio') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="previsao_entrega">Previsão de entrega</label>
        <input min="{{ LimitesValidacao::DATA_MINIMA }}" max="{{ LimitesValidacao::DATA_MAXIMA }}" type="date" id="previsao_entrega" name="previsao_entrega"
               value="{{ old('previsao_entrega', $projeto?->previsao_entrega?->format('Y-m-d')) }}"
               class="form-control @error('previsao_entrega') is-invalid @enderror">
        @error('previsao_entrega') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="valor_orcamento">Valor do orçamento aprovado (R$)</label>
        <input max="{{ LimitesValidacao::VALOR_ORCAMENTO }}" inputmode="decimal" type="number" step="0.01" min="0" id="valor_orcamento" name="valor_orcamento"
               value="{{ old('valor_orcamento', $projeto?->valor_orcamento) }}"
               class="form-control @error('valor_orcamento') is-invalid @enderror" placeholder="Opcional">
        @error('valor_orcamento') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label class="form-label" for="descricao">Descrição (opcional)</label>
        <textarea maxlength="{{ LimitesValidacao::TEXTO_LONGO }}" id="descricao" name="descricao" rows="3"
                  class="form-control @error('descricao') is-invalid @enderror"
                  placeholder="Detalhes importantes, observações, etc.">{{ old('descricao', $projeto?->descricao) }}</textarea>
        @error('descricao') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-primary">{{ $textoBotao }}</button>
    <a href="{{ $urlCancelar ?? route('projetos.index') }}" class="btn btn-outline-secondary">Cancelar</a>
</div>
