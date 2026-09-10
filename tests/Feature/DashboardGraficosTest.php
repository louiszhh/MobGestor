<?php

namespace Tests\Feature;

use App\Models\Configuracao;
use App\Models\Despesa;
use App\Models\HoraTrabalhada;
use App\Models\Material;
use App\Models\Projeto;
use App\Models\User;
use App\Support\GraficosDashboard;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: gráficos do dashboard (RF43) — faturamento por mês e
// distribuição de custos por categoria.
class DashboardGraficosTest extends TestCase
{
    use RefreshDatabase;

    public function test_faturamento_tem_seis_meses(): void
    {
        $grafico = GraficosDashboard::faturamentoUltimosMeses();

        $this->assertCount(6, $grafico['rotulos']);
        $this->assertCount(6, $grafico['valores']);
        // Rótulo em português (locale pt_BR), ex. "set/26".
        $this->assertSame(now()->translatedFormat('M/y'), end($grafico['rotulos']));
    }

    public function test_faturamento_soma_valor_orcamento_dos_projetos_concluidos_no_mes(): void
    {
        // Dois concluídos neste mês, um concluído há 3 meses, um não concluído.
        Projeto::factory()->comStatus('concluido')->create(['valor_orcamento' => 5000, 'concluido_em' => now()]);
        Projeto::factory()->comStatus('concluido')->create(['valor_orcamento' => 3000, 'concluido_em' => now()]);
        Projeto::factory()->comStatus('concluido')->create(['valor_orcamento' => 9000, 'concluido_em' => now()->subMonths(3)]);
        Projeto::factory()->comStatus('producao')->create(['valor_orcamento' => 7000]);

        $grafico = GraficosDashboard::faturamentoUltimosMeses();

        $this->assertSame(8000.0, end($grafico['valores']));            // mês atual
        $this->assertSame(9000.0, $grafico['valores'][2]);             // três meses atrás
        $this->assertSame(0.0, $grafico['valores'][1]);               // mês sem conclusão
    }

    public function test_distribuicao_de_custos_soma_todos_os_projetos(): void
    {
        Configuracao::definir('valor_hora', '50.00');

        $material = Material::factory()->create(['custo_unitario' => 100, 'unidade' => 'un', 'estoque_atual' => 100]);

        $a = Projeto::factory()->create();
        $a->materiais()->attach($material->id, ['quantidade_prevista' => 10, 'quantidade_reservada' => 10]); // 1000
        HoraTrabalhada::factory()->create(['projeto_id' => $a->id, 'quantidade_horas' => 6]); // 300
        Despesa::factory()->create(['projeto_id' => $a->id, 'valor' => 200]);

        $b = Projeto::factory()->create();
        HoraTrabalhada::factory()->create(['projeto_id' => $b->id, 'quantidade_horas' => 4]); // 200
        Despesa::factory()->create(['projeto_id' => $b->id, 'valor' => 50]);

        $grafico = GraficosDashboard::distribuicaoCustos();

        $this->assertSame(['Materiais', 'Mão de obra', 'Despesas'], $grafico['rotulos']);
        $this->assertSame([1000.0, 500.0, 250.0], $grafico['valores']);
    }

    public function test_dashboard_renderiza_os_canvas_e_carrega_o_script_dos_graficos(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertSee('grafico-faturamento', false)
            ->assertSee('grafico-custos', false)
            ->assertSee('dados-graficos', false)
            // @vite aponta para o bundle separado do Chart.js, não para o app.js.
            ->assertSee('assets/dashboard-', false);
    }

    public function test_view_do_dashboard_recebe_os_dados_dos_graficos(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertViewHas('graficoFaturamento', fn ($g) => count($g['rotulos']) === 6)
            ->assertViewHas('graficoCustos', fn ($g) => $g['rotulos'] === ['Materiais', 'Mão de obra', 'Despesas']);
    }
}
