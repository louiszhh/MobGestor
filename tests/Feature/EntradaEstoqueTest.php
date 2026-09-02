<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: entrada de estoque para material ja cadastrado (RF11 e RF14).
class EntradaEstoqueTest extends TestCase
{
    use RefreshDatabase;

    public function test_formulario_de_entrada_exige_autenticacao(): void
    {
        $this->get(route('materiais.entrada.create'))->assertRedirect(route('login'));
    }

    public function test_formulario_de_entrada_lista_materiais_cadastrados(): void
    {
        $material = Material::factory()->create(['nome' => 'Chapa MDF 18mm Branco']);

        $this->actingAs(User::factory()->create())
            ->get(route('materiais.entrada.create'))
            ->assertOk()
            ->assertSee('Chapa MDF 18mm Branco');
    }

    public function test_formulario_de_entrada_exibe_busca_por_codigo(): void
    {
        $material = Material::factory()->create(['codigo' => '7891000100103']);

        $resposta = $this->actingAs(User::factory()->create())
            ->get(route('materiais.entrada.create'));

        $resposta->assertOk();
        $resposta->assertSee('data-leitor-codigo', false);
        $resposta->assertSee('data-codigo="7891000100103"', false);
    }

    public function test_entrada_soma_quantidade_ao_estoque_existente(): void
    {
        $material = Material::factory()->create(['unidade' => 'un', 'estoque_atual' => 20]);
        $usuario = User::factory()->create();

        $resposta = $this->actingAs($usuario)
            ->post(route('materiais.entrada.store'), [
                'material_id' => $material->id,
                'quantidade' => 15,
            ]);

        $resposta->assertRedirect(route('materiais.index'));
        $this->assertDatabaseHas('materiais', ['id' => $material->id, 'estoque_atual' => 35]);
    }

    public function test_entrada_registra_movimentacao_de_estoque(): void
    {
        $material = Material::factory()->create(['unidade' => 'un', 'estoque_atual' => 20]);
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->post(route('materiais.entrada.store'), [
                'material_id' => $material->id,
                'quantidade' => 15,
            ]);

        $this->assertDatabaseHas('movimentacoes_estoque', [
            'material_id' => $material->id,
            'tipo' => 'entrada',
            'quantidade' => 15,
            'usuario_id' => $usuario->id,
        ]);
    }

    public function test_entrada_rejeita_quantidade_fracionada_para_unidade_diferente_de_metro(): void
    {
        $material = Material::factory()->create(['unidade' => 'un', 'estoque_atual' => 20]);

        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('materiais.entrada.store'), [
                'material_id' => $material->id,
                'quantidade' => 2.5,
            ]);

        $resposta->assertSessionHasErrors('quantidade');
        $this->assertDatabaseHas('materiais', ['id' => $material->id, 'estoque_atual' => 20]);
    }

    public function test_entrada_aceita_quantidade_fracionada_para_unidade_metro(): void
    {
        $material = Material::factory()->create(['unidade' => 'm', 'estoque_atual' => 10]);

        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('materiais.entrada.store'), [
                'material_id' => $material->id,
                'quantidade' => 12.5,
            ]);

        $resposta->assertRedirect(route('materiais.index'));
        $this->assertDatabaseHas('materiais', ['id' => $material->id, 'estoque_atual' => 22.5]);
    }

    public function test_entrada_rejeita_material_inexistente(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('materiais.entrada.store'), [
                'material_id' => 9999,
                'quantidade' => 10,
            ]);

        $resposta->assertSessionHasErrors('material_id');
    }

    public function test_entrada_rejeita_soma_acima_do_limite_maximo(): void
    {
        $material = Material::factory()->create(['unidade' => 'un', 'estoque_atual' => 999990]);

        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('materiais.entrada.store'), [
                'material_id' => $material->id,
                'quantidade' => 20,
            ]);

        $resposta->assertSessionHasErrors('quantidade');
        $this->assertDatabaseHas('materiais', ['id' => $material->id, 'estoque_atual' => 999990]);
    }
}
