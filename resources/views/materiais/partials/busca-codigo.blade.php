{{-- RF13 + RF15: busca de material por codigo de barras/QR, escaneado ou digitado.
     Precisa de um <select id="material_id"> com <option data-codigo="..."> na mesma pagina. --}}
<div class="col-md-8">
    <label class="form-label" for="codigo_busca">Código de barras/QR</label>
    <div class="input-group">
        <input type="text" id="codigo_busca" class="form-control" placeholder="Digite ou leia o código">
        <button type="button" class="btn btn-outline-secondary" data-leitor-codigo data-leitor-alvo="#codigo_busca">
            @include('layouts.partials.icone', ['nome' => 'scanner']) Ler código
        </button>
    </div>
    <div class="form-text" id="mensagem-busca-codigo"></div>
</div>

<script>
    (function () {
        const urlNovoMaterial = @json(route('materiais.create'));
        const campoCodigo = document.getElementById('codigo_busca');
        const selectMaterial = document.getElementById('material_id');
        const mensagem = document.getElementById('mensagem-busca-codigo');

        // Mensagem montada com textContent, nunca innerHTML: o nome do material
        // e o codigo lido vem do usuario e nao podem ser interpretados como HTML.
        campoCodigo.addEventListener('input', function () {
            const valor = this.value.trim();
            mensagem.replaceChildren();

            if (!valor) {
                return;
            }

            const opcao = Array.from(selectMaterial.options).find((o) => o.dataset.codigo === valor);

            if (opcao) {
                selectMaterial.value = opcao.value;
                selectMaterial.dispatchEvent(new Event('change'));

                const confirmacao = document.createElement('span');
                confirmacao.className = 'text-success';
                confirmacao.textContent = 'Material selecionado: ' + opcao.textContent.trim();
                mensagem.append(confirmacao);
            } else {
                const link = document.createElement('a');
                link.href = urlNovoMaterial + '?codigo=' + encodeURIComponent(valor);
                link.textContent = 'Cadastrar novo material com esse código';
                mensagem.append('Nenhum material com esse código. ', link, '.');
            }
        });
    })();
</script>
