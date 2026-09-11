<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: calculadora de fita de borda no fluxo de vincular material
// ao projeto (RF38, RF39). A metragem calculada preenche a quantidade prevista.
class FitaBordaVinculoTest extends TestCase
{
    use RefreshDatabase;

    private function fita(array $sobrescreve = []): Material
    {
        return Material::factory()->create(array_merge([
            'nome' => 'Fita de Borda Carvalho',
            'unidade' => 'm',
            'estoque_atual' => 100,
            'custo_unitario' => 2.8,
        ], $sobrescreve));
    }

    public function test_metragem_calculada_preenche_a_quantidade_prevista(): void
    {
        $projeto = Projeto::factory()->create();
        $fita = $this->fita();

        $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $fita->id,
                // sem quantidade_prevista: vem da calculadora
                'fita_comprimento' => 2.75,
                'fita_largura' => 0.6,
                'fita_lados_compridos' => 2,
                'fita_lados_curtos' => 1,
                'fita_pecas' => 4,
            ])
            ->assertRedirect();

        // Por peça: 2*2,75 + 1*0,6 = 6,1. Vezes 4 = 24,4.
        $this->assertDatabaseHas('projeto_material', [
            'projeto_id' => $projeto->id,
            'material_id' => $fita->id,
            'quantidade_prevista' => 24.4,
            'quantidade_reservada' => 24.4,
        ]);
    }

    public function test_quantidade_informada_manualmente_tem_prioridade_sobre_a_calculadora(): void
    {
        $projeto = Projeto::factory()->create();
        $fita = $this->fita();

        $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $fita->id,
                'quantidade_prevista' => 30,
                'fita_comprimento' => 2.75,
                'fita_largura' => 0.6,
                'fita_lados_compridos' => 2,
                'fita_lados_curtos' => 1,
                'fita_pecas' => 4,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('projeto_material', [
            'projeto_id' => $projeto->id,
            'material_id' => $fita->id,
            'quantidade_prevista' => 30,
        ]);
    }

    public function test_sem_quantidade_e_sem_calculadora_e_rejeitado(): void
    {
        $projeto = Projeto::factory()->create();
        $fita = $this->fita();

        $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projeto), ['material_id' => $fita->id])
            ->assertSessionHasErrors('quantidade_prevista');

        $this->assertDatabaseCount('projeto_material', 0);
    }

    public function test_metragem_calculada_ainda_passa_pela_verificacao_de_estoque(): void
    {
        $projeto = Projeto::factory()->create();
        $fita = $this->fita(['estoque_atual' => 10]);

        // Calculadora sugere 24,4 m, mas só há 10 disponíveis.
        $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $fita->id,
                'fita_comprimento' => 2.75,
                'fita_largura' => 0.6,
                'fita_lados_compridos' => 2,
                'fita_lados_curtos' => 1,
                'fita_pecas' => 4,
            ])
            ->assertSessionHasErrors('quantidade_prevista');

        $this->assertDatabaseCount('projeto_material', 0);
    }

    public function test_lados_de_fita_fora_de_0_a_2_sao_rejeitados(): void
    {
        $projeto = Projeto::factory()->create();
        $fita = $this->fita();

        $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $fita->id,
                'fita_comprimento' => 2,
                'fita_largura' => 1,
                'fita_lados_compridos' => 3,
            ])
            ->assertSessionHasErrors('fita_lados_compridos');
    }

    public function test_formulario_de_materiais_mostra_a_calculadora_de_fita(): void
    {
        $projeto = Projeto::factory()->create();
        $this->fita();

        $this->actingAs(User::factory()->create())
            ->get(route('projetos.show', ['projeto' => $projeto, 'aba' => 'materiais']))
            ->assertOk()
            ->assertSee('Calculadora de fita de borda')
            ->assertSee('data-unidade="m"', false);
    }

    // Fecha o ciclo: material cadastrado pelo formulário de materiais, com a
    // unidade vinda da lista fixa, chega ao vínculo de projeto com a grafia que
    // a calculadora reconhece.
    public function test_material_cadastrado_com_unidade_m_ativa_a_calculadora(): void
    {
        $usuario = User::factory()->create();
        $projeto = Projeto::factory()->create();

        $this->actingAs($usuario)->post(route('materiais.store'), [
            'nome' => 'Fita de Borda Nogueira',
            'categoria' => 'Fita de Borda',
            'especificacao' => '22mm',
            'unidade' => 'm',
            'estoque_atual' => 50,
            'estoque_minimo' => 10,
            'custo_unitario' => 2.8,
        ])->assertSessionHasNoErrors();

        $this->assertSame('m', Material::where('nome', 'Fita de Borda Nogueira')->value('unidade'));

        $this->actingAs($usuario)
            ->get(route('projetos.show', ['projeto' => $projeto, 'aba' => 'materiais']))
            ->assertOk()
            ->assertSee('Calculadora de fita de borda')
            ->assertSee('data-unidade="m"', false);
    }
}
