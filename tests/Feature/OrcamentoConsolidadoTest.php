<?php

namespace Tests\Feature;

use App\Models\Configuracao;
use App\Models\Despesa;
use App\Models\HoraTrabalhada;
use App\Models\Material;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: tela de orçamento consolidando materiais, mão de obra e
// despesas (RF40) e custo total do projeto (RF41).
class OrcamentoConsolidadoTest extends TestCase
{
    use RefreshDatabase;

    private function projetoComCustos(): Projeto
    {
        Configuracao::definir('valor_hora', '50.00');

        $projeto = Projeto::factory()->create(['valor_orcamento' => 10000]);

        $material = Material::factory()->create(['custo_unitario' => 100, 'unidade' => 'un', 'estoque_atual' => 100]);
        $projeto->materiais()->attach($material->id, ['quantidade_prevista' => 20, 'quantidade_reservada' => 20]); // 2000

        HoraTrabalhada::factory()->create(['projeto_id' => $projeto->id, 'quantidade_horas' => 30]); // 30 x 50 = 1500

        Despesa::factory()->create(['projeto_id' => $projeto->id, 'tipo' => 'frete', 'valor' => 180]);
        Despesa::factory()->create(['projeto_id' => $projeto->id, 'tipo' => 'outros', 'valor' => 120]); // despesas = 300

        return $projeto->fresh()->load(['materiais', 'horasTrabalhadas', 'despesas']);
    }

    public function test_custo_total_soma_materiais_mao_de_obra_e_despesas(): void
    {
        $projeto = $this->projetoComCustos();

        // 2000 + 1500 + 300 = 3800 (RF41).
        $this->assertSame(2000.0, $projeto->custoMateriais());
        $this->assertSame(1500.0, $projeto->custoMaoDeObra());
        $this->assertSame(300.0, $projeto->custoDespesas());
        $this->assertSame(3800.0, $projeto->custoTotal());
    }

    public function test_tela_de_custos_consolida_os_totais(): void
    {
        $projeto = $this->projetoComCustos();

        $this->actingAs(User::factory()->create())
            ->get(route('projetos.custos.show', $projeto))
            ->assertOk()
            ->assertViewHas('custos', function ($custos) {
                return $custos['materiais'] === 2000.0
                    && $custos['mao_de_obra'] === 1500.0
                    && $custos['despesas'] === 300.0
                    && $custos['deslocamento'] === 180.0
                    && $custos['total'] === 3800.0;
            })
            ->assertSee('Detalhamento dos custos')
            ->assertSee('Dentro do orçamento aprovado.');
    }

    public function test_lista_de_orcamentos_exige_autenticacao(): void
    {
        $this->get(route('orcamentos.index'))->assertRedirect(route('login'));
    }

    public function test_lista_de_orcamentos_mostra_valor_aprovado_e_custo_total(): void
    {
        $projeto = $this->projetoComCustos();

        $this->actingAs(User::factory()->create())
            ->get(route('orcamentos.index'))
            ->assertOk()
            ->assertSee($projeto->nome)
            ->assertSee('R$ 10.000,00')  // orçamento aprovado
            ->assertSee('R$ 3.800,00');  // custo total
    }
}
