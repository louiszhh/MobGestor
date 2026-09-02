@php($funcionario = $funcionario ?? null)

@if ($errors->any())
    <div class="alert alert-danger">Verifique os campos destacados abaixo.</div>
@endif

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="nome">Nome</label>
        <input type="text" id="nome" name="nome" value="{{ old('nome', $funcionario?->nome) }}"
               class="form-control @error('nome') is-invalid @enderror" required>
        @error('nome') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="funcao">Função</label>
        <input type="text" id="funcao" name="funcao" value="{{ old('funcao', $funcionario?->funcao) }}"
               class="form-control @error('funcao') is-invalid @enderror" placeholder="Marceneiro, Montador, Auxiliar...">
        @error('funcao') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-9">
        <label class="form-label" for="foto">Foto (URL, opcional)</label>
        <input type="url" id="foto" name="foto" value="{{ old('foto', $funcionario?->foto) }}"
               class="form-control @error('foto') is-invalid @enderror" placeholder="https://...">
        @error('foto') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-3 d-flex align-items-end">
        <div class="form-check">
            <input class="form-check-input" type="checkbox" id="ativo" name="ativo" value="1"
                   @checked(old('ativo', $funcionario?->ativo ?? true))>
            <label class="form-check-label" for="ativo">Ativo</label>
        </div>
    </div>
</div>

<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-primary">{{ $textoBotao }}</button>
    <a href="{{ route('funcionarios.index') }}" class="btn btn-outline-secondary">Cancelar</a>
</div>
