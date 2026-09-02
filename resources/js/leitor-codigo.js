import { Html5Qrcode } from 'html5-qrcode';

// RF13: leitura de codigo de barras/QR. Qualquer botao com [data-leitor-codigo]
// abre a camera e escreve o resultado no campo apontado por [data-leitor-alvo]
// (um seletor CSS), disparando 'input' nele pra quem estiver ouvindo reagir.
function abrirLeitor(botao, input) {
    const modal = document.createElement('div');
    modal.className = 'leitor-codigo-modal';
    modal.innerHTML = `
        <div class="leitor-codigo-modal__conteudo">
            <div class="leitor-codigo-modal__cabecalho">
                <span>Aponte a câmera para o código</span>
                <button type="button" class="btn-close" aria-label="Fechar"></button>
            </div>
            <div id="leitor-codigo-camera"></div>
            <p class="leitor-codigo-modal__aviso" hidden>
                Não foi possível acessar a câmera. Digite o código manualmente no campo ao lado.
            </p>
        </div>
    `;
    document.body.appendChild(modal);

    const aviso = modal.querySelector('.leitor-codigo-modal__aviso');
    const leitor = new Html5Qrcode('leitor-codigo-camera');
    let encerrado = false;

    function fechar() {
        if (encerrado) {
            return;
        }
        encerrado = true;

        leitor.stop().catch(() => {}).finally(() => leitor.clear());
        modal.remove();
    }

    modal.querySelector('.btn-close').addEventListener('click', fechar);

    leitor.start(
        { facingMode: 'environment' },
        { fps: 10, qrbox: { width: 250, height: 250 } },
        (textoDecodificado) => {
            input.value = textoDecodificado;
            input.dispatchEvent(new Event('input', { bubbles: true }));
            fechar();
        },
        () => {
            // erro de decodificacao quadro a quadro, esperado enquanto mira, ignora
        },
    ).catch(() => {
        aviso.hidden = false;
    });
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-leitor-codigo]').forEach((botao) => {
        const input = document.querySelector(botao.dataset.leitorAlvo);

        if (!input) {
            return;
        }

        botao.addEventListener('click', () => abrirLeitor(botao, input));
    });
});
