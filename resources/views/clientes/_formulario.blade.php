@use('App\Support\LimitesValidacao')
@php($cliente = $cliente ?? null)

@if ($errors->any())
    <div class="alert alert-danger">Verifique os campos destacados abaixo.</div>
@endif

<div class="row g-3">
    <div class="col-md-8">
        <label class="form-label" for="nome">Nome</label>
        <input maxlength="{{ LimitesValidacao::TEXTO }}" type="text" id="nome" name="nome" value="{{ old('nome', $cliente?->nome) }}"
               class="form-control @error('nome') is-invalid @enderror" required>
        @error('nome') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="tipo">Tipo</label>
        <select id="tipo" name="tipo" class="form-select @error('tipo') is-invalid @enderror" required>
            @foreach ($tipos as $valor => $rotulo)
                <option value="{{ $valor }}" @selected(old('tipo', $cliente?->tipo) === $valor)>{{ $rotulo }}</option>
            @endforeach
        </select>
        @error('tipo') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="telefone">Telefone</label>
        <input maxlength="{{ LimitesValidacao::TELEFONE }}" inputmode="tel" type="text" id="telefone" name="telefone" value="{{ old('telefone', $cliente?->telefone) }}"
               class="form-control @error('telefone') is-invalid @enderror" placeholder="(11) 90000-0000">
        @error('telefone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="email">E-mail</label>
        <input maxlength="{{ LimitesValidacao::TEXTO }}" type="email" id="email" name="email" value="{{ old('email', $cliente?->email) }}"
               class="form-control @error('email') is-invalid @enderror">
        @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label" for="cidade">Cidade</label>
        <input maxlength="{{ LimitesValidacao::TEXTO }}" type="text" id="cidade" name="cidade" value="{{ old('cidade', $cliente?->cidade) }}"
               class="form-control @error('cidade') is-invalid @enderror" placeholder="São Paulo - SP">
        @error('cidade') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-primary">{{ $textoBotao }}</button>
    <a href="{{ route('clientes.index') }}" class="btn btn-outline-secondary">Cancelar</a>
</div>
