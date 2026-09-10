<?php

namespace Tests\Feature;

use App\Models\Configuracao;
use App\Models\Despesa;
use App\Models\HoraTrabalhada;
use App\Models\Material;
use App\Models\MovimentacaoEstoque;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: os quatro indicadores do dashboard (RF42).
class DashboardIndicadoresTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_exige_autenticacao(): void
    {
        $this->get(route('home'))->assertRedirect(route('login'));
    }

    public function test_projetos_em_andamento_conta_producao_e_montagem(): void
    {
        Projeto::factory()->comStatus('producao')->count(2)->create();
        Projeto::factory()->comStatus('montagem')->create();
        Projeto::factory()->comStatus('orcamento')->create();
        Projeto::factory()->comStatus('concluido')->create();

        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertViewHas('indicadores', fn ($i) => $i['projetos_andamento'] === 3);
    }

    public function test_orcamentos_pendentes_conta_status_orcamento(): void
    {
        Projeto::factory()->comStatus('orcamento')->count(4)->create();
        Projeto::factory()->comStatus('producao')->create();

        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertViewHas('indicadores', fn ($i) => $i['orcamentos_pendentes'] === 4);
    }

    public function test_materiais_em_estoque_baixo_conta_os_nao_disponiveis(): void
    {
        Material::factory()->create(['estoque_atual' => 100, 'estoque_minimo' => 10]); // disponível
        Material::factory()->create(['estoque_atual' => 5, 'estoque_minimo' => 10]);   // baixo
        Material::factory()->create(['estoque_atual' => 0, 'estoque_minimo' => 3]);    // sem estoque
        Material::factory()->create(['estoque_atual' => 10, 'estoque_minimo' => 10]);  // no limite = baixo

        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertViewHas('indicadores', fn ($i) => $i['materiais_estoque_baixo'] === 3);
    }

    public function test_custo_total_do_mes_soma_despesas_mao_de_obra_e_entradas(): void
    {
        Configuracao::definir('valor_hora', '50.00');
        $projeto = Projeto::factory()->create();
        $material = Material::factory()->create(['custo_unitario' => 20]);
        $usuario = User::factory()->create();

        // Do mês atual.
        Despesa::factory()->create(['projeto_id' => $projeto->id, 'valor' => 300]);
        HoraTrabalhada::factory()->create(['projeto_id' => $projeto->id, 'data' => now(), 'quantidade_horas' => 10]); // 500
        MovimentacaoEstoque::create([
            'material_id' => $material->id,
            'tipo' => MovimentacaoEstoque::TIPO_ENTRADA,
            'quantidade' => 15, // 15 x 20 = 300
            'usuario_id' => $usuario->id,
        ]);

        // Fora do mês: não deve entrar.
        HoraTrabalhada::factory()->create(['projeto_id' => $projeto->id, 'data' => now()->subMonths(2), 'quantidade_horas' => 40]);
        $antiga = Despesa::factory()->create(['projeto_id' => $projeto->id, 'valor' => 999]);
        $antiga->forceFill(['created_at' => now()->subMonths(2)])->save();

        $this->actingAs($usuario)
            ->get(route('home'))
            ->assertViewHas('indicadores', fn ($i) => $i['custo_total_mes'] === 1100.0);
    }

    public function test_dashboard_renderiza_os_cards(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertSee('Projetos em andamento')
            ->assertSee('Orçamentos pendentes')
            ->assertSee('Materiais em estoque baixo')
            ->assertSee('Custo total do mês');
    }
}
