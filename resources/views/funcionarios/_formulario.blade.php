@use('App\Support\LimitesValidacao')
@php($funcionario = $funcionario ?? null)

@if ($errors->any())
    <div class="alert alert-danger">Verifique os campos destacados abaixo.</div>
@endif

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="nome">Nome</label>
        <input maxlength="{{ LimitesValidacao::TEXTO }}" type="text" id="nome" name="nome" value="{{ old('nome', $funcionario?->nome) }}"
               class="form-control @error('nome') is-invalid @enderror" required>
        @error('nome') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="funcao">Função</label>
        <input maxlength="{{ LimitesValidacao::TEXTO }}" type="text" id="funcao" name="funcao" value="{{ old('funcao', $funcionario?->funcao) }}"
               class="form-control @error('funcao') is-invalid @enderror" placeholder="Marceneiro, Montador, Auxiliar..." required>
        @error('funcao') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="foto_url">Foto (URL, opcional)</label>
        <input maxlength="{{ LimitesValidacao::TEXTO }}" type="url" id="foto_url" name="foto_url" value="{{ old('foto_url', $funcionario?->foto_url) }}"
               class="form-control @error('foto_url') is-invalid @enderror" placeholder="https://...">
        @error('foto_url') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label class="form-label" for="user_id">Usuário do sistema (opcional)</label>
        <select id="user_id" name="user_id" class="form-select @error('user_id') is-invalid @enderror">
            <option value="">Sem acesso ao sistema</option>
            @foreach ($usuarios as $usuario)
                <option value="{{ $usuario->id }}" @selected(old('user_id', $funcionario?->user_id) == $usuario->id)>
                    {{ $usuario->name }} ({{ $usuario->email }})
                </option>
            @endforeach
        </select>
        @error('user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
        <div class="form-text">Vincule a um usuário para o funcionário acessar seus projetos e o checklist.</div>
    </div>
</div>

<div class="d-flex gap-2 mt-4">
    <button type="submit" class="btn btn-primary">{{ $textoBotao }}</button>
    <a href="{{ route('funcionarios.index') }}" class="btn btn-outline-secondary">Cancelar</a>
</div>
