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

const paleta = ['#2563eb', '#f59e0b', '#16a34a', '#a855f7'];

function moeda(valor) {
    return 'R$ ' + Number(valor).toLocaleString('pt-BR', { minimumFractionDigits: 2 });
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

    const canvasFaturamento = document.getElementById('grafico-faturamento');
    if (canvasFaturamento && dados.faturamento) {
        new Chart(canvasFaturamento, {
            type: 'line',
            data: {
                labels: dados.faturamento.rotulos,
                datasets: [{
                    label: 'Faturamento',
                    data: dados.faturamento.valores,
                    borderColor: paleta[0],
                    backgroundColor: 'rgba(37, 99, 235, 0.1)',
                    fill: true,
                    tension: 0.3,
                }],
            },
            options: {
                plugins: {
                    legend: { display: false },
                    tooltip: { callbacks: { label: (ctx) => moeda(ctx.parsed.y) } },
                },
                scales: {
                    y: { ticks: { callback: (v) => moeda(v) } },
                },
            },
        });
    }

    const canvasCustos = document.getElementById('grafico-custos');
    if (canvasCustos && dados.custos) {
        new Chart(canvasCustos, {
            type: 'doughnut',
            data: {
                labels: dados.custos.rotulos,
                datasets: [{
                    data: dados.custos.valores,
                    backgroundColor: paleta,
                }],
            },
            options: {
                plugins: {
                    legend: { position: 'right' },
                    tooltip: { callbacks: { label: (ctx) => ctx.label + ': ' + moeda(ctx.parsed) } },
                },
            },
        });
    }
}

document.addEventListener('DOMContentLoaded', iniciar);
