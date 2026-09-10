<?php

namespace Tests\Feature;

use App\Models\Configuracao;
use App\Models\Despesa;
use App\Models\HoraTrabalhada;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: valor do orçamento aprovado do projeto e saldo (RF40).
class ValorOrcamentoProjetoTest extends TestCase
{
    use RefreshDatabase;

    private function dadosValidos(array $sobrescreve = []): array
    {
        return array_merge([
            'cliente_id' => \App\Models\Cliente::factory()->create()->id,
            'nome' => 'Cozinha Planejada',
            'tipo_imovel' => 'Apartamento',
            'status' => 'orcamento',
        ], $sobrescreve);
    }

    public function test_cadastra_projeto_com_valor_de_orcamento(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('projetos.store'), $this->dadosValidos(['valor_orcamento' => 8500]))
            ->assertRedirect();

        $this->assertDatabaseHas('projetos', ['nome' => 'Cozinha Planejada', 'valor_orcamento' => 8500]);
    }

    public function test_valor_de_orcamento_e_opcional(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('projetos.store'), $this->dadosValidos(['valor_orcamento' => null]))
            ->assertRedirect();

        $this->assertDatabaseHas('projetos', ['nome' => 'Cozinha Planejada', 'valor_orcamento' => null]);
    }

    public function test_valor_de_orcamento_rejeita_negativo(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('projetos.store'), $this->dadosValidos(['valor_orcamento' => -100]))
            ->assertSessionHasErrors('valor_orcamento');
    }

    public function test_saldo_e_nulo_sem_orcamento_aprovado(): void
    {
        $projeto = Projeto::factory()->create(['valor_orcamento' => null]);

        $this->assertNull($projeto->fresh()->load(['materiais', 'horasTrabalhadas', 'despesas'])->saldoOrcamento());
    }

    public function test_saldo_e_valor_aprovado_menos_custo_total(): void
    {
        Configuracao::definir('valor_hora', '50.00');
        $projeto = Projeto::factory()->create(['valor_orcamento' => 10000]);
        HoraTrabalhada::factory()->create(['projeto_id' => $projeto->id, 'quantidade_horas' => 20]); // 20 x 50 = 1000
        Despesa::factory()->create(['projeto_id' => $projeto->id, 'valor' => 300]);

        $projeto = $projeto->fresh()->load(['materiais', 'horasTrabalhadas', 'despesas']);

        $this->assertSame(1300.0, $projeto->custoTotal());
        $this->assertSame(8700.0, $projeto->saldoOrcamento());
    }

    public function test_tela_de_custos_mostra_saldo_e_situacao(): void
    {
        Configuracao::definir('valor_hora', '50.00');
        $projeto = Projeto::factory()->create(['valor_orcamento' => 1000]);
        Despesa::factory()->create(['projeto_id' => $projeto->id, 'valor' => 1500]); // acima do orçamento

        $this->actingAs(User::factory()->create())
            ->get(route('projetos.custos.show', $projeto))
            ->assertOk()
            ->assertSee('Custo acima do orçamento aprovado.');
    }
}
