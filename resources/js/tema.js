// Alternancia entre tema claro e escuro (atributo data-bs-theme no <html>).
// O tema inicial e aplicado por um script inline no <head> do layout, para nao
// piscar; aqui ficam o botao, a persistencia e o acompanhamento do sistema.
const CHAVE = 'mg-tema';
const raiz = document.documentElement;
const preferenciaEscura = window.matchMedia ? window.matchMedia('(prefers-color-scheme: dark)') : null;

// localStorage pode lancar erro (modo privado, armazenamento bloqueado).
function escolhaSalva() {
    try {
        const tema = localStorage.getItem(CHAVE);
        return tema === 'light' || tema === 'dark' ? tema : null;
    } catch (erro) {
        return null;
    }
}

function salvarEscolha(tema) {
    try {
        localStorage.setItem(CHAVE, tema);
    } catch (erro) {
        // Sem armazenamento a escolha vale so ate recarregar a pagina.
    }
}

function temaDoSistema() {
    return preferenciaEscura?.matches ? 'dark' : 'light';
}

function aplicarTema(tema) {
    raiz.setAttribute('data-bs-theme', tema);
    document.getElementById('alterna-tema').setAttribute('aria-pressed', String(tema === 'dark'));

    // Avisa quem desenha com cores do tema em canvas (graficos do dashboard).
    document.dispatchEvent(new CustomEvent('mg:tema-alterado', { detail: { tema } }));
}

// So age no painel autenticado, que tem o botao. As telas de login usam outro
// layout, que fica sempre no tema claro.
document.addEventListener('DOMContentLoaded', () => {
    const botao = document.getElementById('alterna-tema');

    if (!botao) {
        return;
    }

    botao.setAttribute('aria-pressed', String(raiz.getAttribute('data-bs-theme') === 'dark'));

    botao.addEventListener('click', () => {
        const proximo = raiz.getAttribute('data-bs-theme') === 'dark' ? 'light' : 'dark';
        salvarEscolha(proximo);
        aplicarTema(proximo);
    });

    // Sem escolha salva, acompanha a mudanca de tema do sistema operacional.
    preferenciaEscura?.addEventListener('change', () => {
        if (escolhaSalva() === null) {
            aplicarTema(temaDoSistema());
        }
    });
});
