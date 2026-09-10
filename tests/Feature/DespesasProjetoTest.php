<?php

namespace Tests\Feature;

use App\Models\Despesa;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: despesas adicionais do projeto (RF36) e custo de
// deslocamento (RF37).
class DespesasProjetoTest extends TestCase
{
    use RefreshDatabase;

    public function test_tela_de_custos_exige_autenticacao(): void
    {
        $projeto = Projeto::factory()->create();

        $this->get(route('projetos.custos.show', $projeto))->assertRedirect(route('login'));
    }

    public function test_tela_de_custos_lista_as_despesas(): void
    {
        $projeto = Projeto::factory()->create();
        Despesa::factory()->create(['projeto_id' => $projeto->id, 'descricao' => 'Transporte visível']);

        $this->actingAs(User::factory()->create())
            ->get(route('projetos.custos.show', $projeto))
            ->assertOk()
            ->assertSee('Transporte visível');
    }

    public function test_registra_despesa_no_projeto(): void
    {
        $projeto = Projeto::factory()->create();

        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('projetos.despesas.store', $projeto), [
                'tipo' => 'frete',
                'descricao' => 'Transporte de materiais',
                'valor' => 180,
            ]);

        $resposta->assertRedirect();
        $resposta->assertSessionHas('status');
        $this->assertDatabaseHas('despesas', [
            'projeto_id' => $projeto->id,
            'tipo' => 'frete',
            'valor' => 180,
        ]);
    }

    public function test_despesa_valida_tipo_e_valor(): void
    {
        $projeto = Projeto::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('projetos.despesas.store', $projeto), ['tipo' => 'aluguel'])
            ->assertSessionHasErrors(['tipo', 'valor']);

        $this->assertDatabaseCount('despesas', 0);
    }

    public function test_descricao_da_despesa_e_opcional(): void
    {
        $projeto = Projeto::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('projetos.despesas.store', $projeto), [
                'tipo' => 'outros',
                'valor' => 50,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('despesas', ['projeto_id' => $projeto->id, 'tipo' => 'outros', 'descricao' => null]);
    }

    public function test_custo_de_despesas_soma_todas_as_despesas(): void
    {
        $projeto = Projeto::factory()->create();
        Despesa::factory()->create(['projeto_id' => $projeto->id, 'tipo' => 'frete', 'valor' => 100]);
        Despesa::factory()->create(['projeto_id' => $projeto->id, 'tipo' => 'combustivel', 'valor' => 60]);
        Despesa::factory()->create(['projeto_id' => $projeto->id, 'tipo' => 'outros', 'valor' => 40]);

        $this->assertSame(200.0, $projeto->fresh()->load('despesas')->custoDespesas());
    }

    public function test_custo_de_deslocamento_soma_apenas_frete(): void
    {
        $projeto = Projeto::factory()->create();
        Despesa::factory()->create(['projeto_id' => $projeto->id, 'tipo' => 'frete', 'valor' => 100]);
        Despesa::factory()->create(['projeto_id' => $projeto->id, 'tipo' => 'frete', 'valor' => 80]);
        Despesa::factory()->create(['projeto_id' => $projeto->id, 'tipo' => 'combustivel', 'valor' => 60]);
        Despesa::factory()->create(['projeto_id' => $projeto->id, 'tipo' => 'outros', 'valor' => 40]);

        $projeto = $projeto->fresh()->load('despesas');
        $this->assertSame(180.0, $projeto->custoDeslocamento());
        $this->assertSame(280.0, $projeto->custoDespesas());
    }

    public function test_remove_despesa_do_projeto(): void
    {
        $projeto = Projeto::factory()->create();
        $despesa = Despesa::factory()->create(['projeto_id' => $projeto->id]);

        $this->actingAs(User::factory()->create())
            ->delete(route('projetos.despesas.destroy', [$projeto, $despesa]))
            ->assertRedirect();

        $this->assertDatabaseMissing('despesas', ['id' => $despesa->id]);
    }

    public function test_nao_remove_despesa_de_outro_projeto(): void
    {
        $projeto = Projeto::factory()->create();
        $despesa = Despesa::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('projetos.despesas.destroy', [$projeto, $despesa]))
            ->assertNotFound();

        $this->assertDatabaseHas('despesas', ['id' => $despesa->id]);
    }
}
