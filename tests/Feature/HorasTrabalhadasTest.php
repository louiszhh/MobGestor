<?php

namespace Tests\Feature;

use App\Models\Configuracao;
use App\Models\Funcionario;
use App\Models\HoraTrabalhada;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: horas trabalhadas por funcionário em cada projeto (RF34) e
// cálculo do custo de mão de obra (RF35).
class HorasTrabalhadasTest extends TestCase
{
    use RefreshDatabase;
    
    public function test_registra_horas_trabalhadas_no_projeto(): void
    {
        $projeto = Projeto::factory()->create();
        $funcionario = Funcionario::factory()->create();

        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('projetos.horas.store', $projeto), [
                'funcionario_id' => $funcionario->id,
                'data' => '2026-09-20',
                'quantidade_horas' => 6,
            ]);

        $resposta->assertRedirect();
        $resposta->assertSessionHas('status');
        $this->assertDatabaseHas('horas_trabalhadas', [
            'projeto_id' => $projeto->id,
            'funcionario_id' => $funcionario->id,
            'quantidade_horas' => 6,
        ]);
    }

    public function test_registro_valida_campos_obrigatorios(): void
    {
        $projeto = Projeto::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('projetos.horas.store', $projeto), [])
            ->assertSessionHasErrors(['funcionario_id', 'data', 'quantidade_horas']);

        $this->assertDatabaseCount('horas_trabalhadas', 0);
    }

    public function test_custo_de_mao_de_obra_e_horas_vezes_valor_da_hora(): void
    {
        Configuracao::definir('valor_hora', '55.00');
        $projeto = Projeto::factory()->create();
        HoraTrabalhada::factory()->create(['projeto_id' => $projeto->id, 'quantidade_horas' => 8]);
        HoraTrabalhada::factory()->create(['projeto_id' => $projeto->id, 'quantidade_horas' => 4]);

        // RF35: (8 + 4) h x R$ 55 = R$ 660.
        $this->assertSame(660.0, $projeto->fresh()->load('horasTrabalhadas')->custoMaoDeObra());
    }

    public function test_custo_de_mao_de_obra_usa_o_mesmo_valor_da_hora_das_horas_extras(): void
    {
        Configuracao::definir('valor_hora', '40.00');
        $projeto = Projeto::factory()->create();
        HoraTrabalhada::factory()->create(['projeto_id' => $projeto->id, 'quantidade_horas' => 10]);

        $this->assertSame(400.0, $projeto->fresh()->load('horasTrabalhadas')->custoMaoDeObra());

        // Reajustar o valor da hora reflete no cálculo (não é persistido).
        Configuracao::definir('valor_hora', '60.00');
        $this->assertSame(600.0, $projeto->fresh()->load('horasTrabalhadas')->custoMaoDeObra());
    }

    public function test_tela_de_custos_mostra_o_custo_de_mao_de_obra(): void
    {
        Configuracao::definir('valor_hora', '50.00');
        $projeto = Projeto::factory()->create();
        HoraTrabalhada::factory()->create(['projeto_id' => $projeto->id, 'quantidade_horas' => 3]);

        $this->actingAs(User::factory()->create())
            ->get(route('projetos.custos.show', $projeto))
            ->assertOk()
            ->assertViewHas('custos', fn ($custos) => $custos['mao_de_obra'] === 150.0);
    }

    public function test_remove_registro_de_horas(): void
    {
        $projeto = Projeto::factory()->create();
        $hora = HoraTrabalhada::factory()->create(['projeto_id' => $projeto->id]);

        $this->actingAs(User::factory()->create())
            ->delete(route('projetos.horas.destroy', [$projeto, $hora]))
            ->assertRedirect();

        $this->assertDatabaseMissing('horas_trabalhadas', ['id' => $hora->id]);
    }

    public function test_nao_remove_horas_de_outro_projeto(): void
    {
        $projeto = Projeto::factory()->create();
        $hora = HoraTrabalhada::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('projetos.horas.destroy', [$projeto, $hora]))
            ->assertNotFound();

        $this->assertDatabaseHas('horas_trabalhadas', ['id' => $hora->id]);
    }
}
