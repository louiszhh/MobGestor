import {
    Chart,
    LineController,
    LineElement,
    PointElement,
    LinearScale,
    CategoryScale,
    DoughnutController,
    ArcElement,
    Tooltip,
    Legend,
    Filler,
} from 'chart.js';

// RF43: graficos do dashboard e dos relatorios (faturamento por mes e
// distribuicao de custos por categoria). Carregado so nessas telas.
Chart.register(
    LineController, LineElement, PointElement, LinearScale, CategoryScale,
    DoughnutController, ArcElement, Tooltip, Legend, Filler,
);

// Cores e fontes lidas dos tokens CSS (_tokens.scss), assim os graficos
// seguem o tema claro/escuro sem duplicar a paleta aqui.
function tema() {
    const estilo = getComputedStyle(document.documentElement);
    const token = (nome) => estilo.getPropertyValue(nome).trim();

    return {
        texto: token('--text'),
        fraco: token('--faint'),
        borda: token('--border'),
        superficie: token('--surface'),
        destaque: token('--accent'),
        custos: [token('--c-mat'), token('--c-mao'), token('--c-desp')],
        fonte: token('--ui'),
        fonteMono: token('--mono'),
    };
}

function comTransparencia(hex, alfa) {
    const valor = hex.replace('#', '');
    const [r, g, b] = [0, 2, 4].map((i) => parseInt(valor.slice(i, i + 2), 16));

    return `rgba(${r}, ${g}, ${b}, ${alfa})`;
}

function moeda(valor, casas = 2) {
    return 'R$ ' + Number(valor).toLocaleString('pt-BR', {
        minimumFractionDigits: casas,
        maximumFractionDigits: casas,
    });
}

// Eixo Y compacto: 25000 vira "25k".
function valorCompacto(valor) {
    return valor >= 1000 ? (valor / 1000).toLocaleString('pt-BR') + 'k' : String(valor);
}

// Escreve o valor do ultimo mes acima do ultimo ponto da linha.
const rotuloDoUltimoPonto = {
    id: 'rotuloDoUltimoPonto',
    afterDatasetsDraw(grafico, argumentos, opcoes) {
        const pontos = grafico.getDatasetMeta(0).data;
        const ultimo = pontos[pontos.length - 1];
        const valor = grafico.data.datasets[0].data[pontos.length - 1];

        if (!ultimo || valor === undefined) {
            return;
        }

        const { ctx } = grafico;
        ctx.save();
        ctx.font = `600 12px ${opcoes.fonte}`;
        ctx.fillStyle = opcoes.cor;
        ctx.textAlign = 'right';
        ctx.fillText(moeda(valor, 0), ultimo.x, ultimo.y - 12);
        ctx.restore();
    },
};

function graficoFaturamento(canvas, dados, cores) {
    const ultimoIndice = dados.valores.length - 1;

    return new Chart(canvas, {
        type: 'line',
        data: {
            labels: dados.rotulos,
            datasets: [{
                label: 'Faturamento',
                data: dados.valores,
                borderColor: cores.destaque,
                borderWidth: 2.2,
                backgroundColor: comTransparencia(cores.destaque, 0.12),
                fill: 'origin',
                tension: 0,
                // So o ultimo ponto aparece, como um anel.
                pointRadius: (contexto) => (contexto.dataIndex === ultimoIndice ? 5 : 0),
                pointHoverRadius: 5,
                pointBackgroundColor: cores.superficie,
                pointBorderColor: cores.destaque,
                pointBorderWidth: 2,
            }],
        },
        options: {
            aspectRatio: 620 / 230,
            layout: { padding: { top: 20 } },
            plugins: {
                legend: { display: false },
                tooltip: { callbacks: { label: (ctx) => moeda(ctx.parsed.y) } },
                rotuloDoUltimoPonto: { cor: cores.texto, fonte: cores.fonteMono },
            },
            scales: {
                x: {
                    grid: { display: false },
                    border: { display: false },
                    ticks: { color: cores.fraco, font: { size: 11 } },
                },
                y: {
                    beginAtZero: true,
                    grid: { color: cores.borda, drawTicks: false },
                    border: { display: false },
                    ticks: {
                        color: cores.fraco,
                        font: { family: cores.fonteMono, size: 11 },
                        maxTicksLimit: 3,
                        padding: 8,
                        callback: valorCompacto,
                    },
                },
            },
        },
        plugins: [rotuloDoUltimoPonto],
    });
}

// Legenda em HTML com valor e percentual de cada fatia.
function montarLegenda(container, rotulos, valores, cores) {
    const total = valores.reduce((soma, valor) => soma + valor, 0);

    container.replaceChildren(...rotulos.map((rotulo, i) => {
        const item = document.createElement('div');
        item.className = 'legenda-grafico__item';

        const partes = [
            ['legenda-grafico__cor', ''],
            ['legenda-grafico__nome', rotulo],
            ['legenda-grafico__valor', moeda(valores[i], 0)],
            ['legenda-grafico__percentual', (total > 0 ? Math.round((valores[i] / total) * 100) : 0) + '%'],
        ];

        partes.forEach(([classe, texto]) => {
            const parte = document.createElement('span');
            parte.className = classe;
            parte.textContent = texto;
            item.append(parte);
        });

        item.firstChild.style.background = cores.custos[i];

        return item;
    }));
}

function graficoCustos(canvas, dados, cores) {
    const legenda = document.getElementById('grafico-custos-legenda');
    const total = document.getElementById('grafico-custos-total');

    if (legenda) {
        montarLegenda(legenda, dados.rotulos, dados.valores, cores);
    }

    if (total) {
        total.textContent = moeda(dados.valores.reduce((soma, valor) => soma + valor, 0), 0);
    }

    return new Chart(canvas, {
        type: 'doughnut',
        data: {
            labels: dados.rotulos,
            datasets: [{
                data: dados.valores,
                backgroundColor: cores.custos,
                borderWidth: 0,
                hoverOffset: 0,
            }],
        },
        options: {
            cutout: '68%',
            // No dashboard o canvas ocupa o quadrado de 168px do container;
            // nos relatorios segue a proporcao padrao com a legenda nativa.
            maintainAspectRatio: !legenda,
            plugins: {
                legend: legenda
                    ? { display: false }
                    : { position: 'right', labels: { color: cores.texto, boxWidth: 9, boxHeight: 9 } },
                tooltip: { callbacks: { label: (ctx) => ctx.label + ': ' + moeda(ctx.parsed) } },
            },
        },
    });
}

let graficos = [];

// Desenha (ou redesenha) os graficos com as cores do tema atual.
function desenhar(dados) {
    graficos.forEach((grafico) => grafico.destroy());
    graficos = [];

    const cores = tema();
    Chart.defaults.font.family = cores.fonte;
    Chart.defaults.color = cores.fraco;

    const canvasFaturamento = document.getElementById('grafico-faturamento');
    if (canvasFaturamento && dados.faturamento) {
        graficos.push(graficoFaturamento(canvasFaturamento, dados.faturamento, cores));
    }

    const canvasCustos = document.getElementById('grafico-custos');
    if (canvasCustos && dados.custos) {
        graficos.push(graficoCustos(canvasCustos, dados.custos, cores));
    }
}

function iniciar() {
    const fonteDados = document.getElementById('dados-graficos');

    if (!fonteDados) {
        return;
    }

    let dados;
    try {
        dados = JSON.parse(fonteDados.textContent);
    } catch (erro) {
        return;
    }

    desenhar(dados);

    // O canvas nao acompanha o CSS sozinho: ao trocar o tema (resources/js/tema.js),
    // redesenha com as cores novas.
    document.addEventListener('mg:tema-alterado', () => desenhar(dados));
}

document.addEventListener('DOMContentLoaded', iniciar);
