<?php

namespace Tests\Feature;

use App\Models\Material;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: cadastro, edicao e exclusao de materiais (RF01 a RF10).
class MateriaisCadastroTest extends TestCase
{
    use RefreshDatabase;

    private function dadosValidos(array $sobrescreve = []): array
    {
        return array_merge([
            'nome' => 'Chapa MDF 18mm Branco',
            'categoria' => 'Chapas',
            'especificacao' => '2750x1850',
            'unidade' => 'un',
            'estoque_atual' => 40,
            'estoque_minimo' => 10,
            'custo_unitario' => 189.90,
            'localizacao' => 'Depósito A',
        ], $sobrescreve);
    }

    public function test_formulario_de_cadastro_exige_autenticacao(): void
    {
        $this->get(route('materiais.create'))->assertRedirect(route('login'));
    }

    public function test_formularios_de_cadastro_e_edicao_renderizam(): void
    {
        $usuario = User::factory()->create();
        $material = Material::factory()->create(['nome' => 'Chapa para Editar']);

        $this->actingAs($usuario)->get(route('materiais.create'))
            ->assertOk()
            ->assertSee('Cadastrar material');

        $this->actingAs($usuario)->get(route('materiais.edit', $material))
            ->assertOk()
            ->assertSee('Chapa para Editar')
            ->assertSee('Salvar alterações');
    }

    public function test_cadastra_material_com_dados_validos(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('materiais.store'), $this->dadosValidos());

        $resposta->assertRedirect(route('materiais.index'));
        $resposta->assertSessionHas('status');

        $this->assertDatabaseHas('materiais', [
            'nome' => 'Chapa MDF 18mm Branco',
            'categoria' => 'Chapas',
            'unidade' => 'un',
        ]);
    }

    public function test_cadastro_valida_campos_obrigatorios(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('materiais.store'), []);

        $resposta->assertSessionHasErrors(['nome', 'categoria', 'unidade', 'estoque_atual', 'estoque_minimo', 'custo_unitario']);
        $this->assertDatabaseCount('materiais', 0);
    }

    public function test_cadastro_rejeita_categoria_fora_da_lista(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('materiais.store'), $this->dadosValidos(['categoria' => 'Categoria Inexistente']));

        $resposta->assertSessionHasErrors('categoria');
        $this->assertDatabaseCount('materiais', 0);
    }

    public function test_cadastro_rejeita_unidade_fora_da_lista(): void
    {
        $usuario = User::factory()->create();

        // 'M' maiusculo e 'metro' quebravam a deteccao da calculadora de fita
        // quando a unidade era texto livre, agora nem entram.
        foreach (['M', 'metro', 'mt', 'caixa'] as $unidadeInvalida) {
            $this->actingAs($usuario)
                ->post(route('materiais.store'), $this->dadosValidos(['unidade' => $unidadeInvalida]))
                ->assertSessionHasErrors('unidade');
        }

        $this->assertDatabaseCount('materiais', 0);
    }

    public function test_cadastro_aceita_as_tres_unidades_da_lista(): void
    {
        $usuario = User::factory()->create();

        foreach (['un', 'm', 'par'] as $indice => $unidade) {
            $this->actingAs($usuario)
                ->post(route('materiais.store'), $this->dadosValidos([
                    'nome' => 'Material '.$indice,
                    'unidade' => $unidade,
                ]))
                ->assertSessionHasNoErrors();

            $this->assertDatabaseHas('materiais', ['nome' => 'Material '.$indice, 'unidade' => $unidade]);
        }
    }

    public function test_formulario_oferece_unidade_como_selecao_e_nao_texto_livre(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->get(route('materiais.create'));

        $resposta->assertOk()
            ->assertSee('<select id="unidade" name="unidade"', false)
            ->assertDontSee('<input type="text" id="unidade"', false);

        foreach (Material::UNIDADES as $unidade) {
            $resposta->assertSee('<option value="'.$unidade.'"', false);
        }
    }

    public function test_atualiza_material_existente(): void
    {
        $material = Material::factory()->create(['nome' => 'Nome Antigo']);

        $resposta = $this->actingAs(User::factory()->create())
            ->put(route('materiais.update', $material), $this->dadosValidos(['nome' => 'Nome Novo']));

        $resposta->assertRedirect(route('materiais.index'));
        $this->assertDatabaseHas('materiais', ['id' => $material->id, 'nome' => 'Nome Novo']);
        $this->assertDatabaseMissing('materiais', ['id' => $material->id, 'nome' => 'Nome Antigo']);
    }

    public function test_exclui_material(): void
    {
        $material = Material::factory()->create();

        $resposta = $this->actingAs(User::factory()->create())
            ->delete(route('materiais.destroy', $material));

        $resposta->assertRedirect(route('materiais.index'));
        $this->assertDatabaseMissing('materiais', ['id' => $material->id]);
    }

    public function test_cadastro_rejeita_nome_e_especificacao_ja_existentes(): void
    {
        Material::factory()->create(['nome' => 'Chapa MDF 18mm Branco', 'especificacao' => '2750x1850']);

        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('materiais.store'), $this->dadosValidos());

        $resposta->assertSessionHasErrors('nome');
        $this->assertDatabaseCount('materiais', 1);
    }

    public function test_cadastro_permite_mesmo_nome_com_especificacao_diferente(): void
    {
        Material::factory()->create(['nome' => 'Chapa MDF 18mm Branco', 'especificacao' => 'Outra especificacao']);

        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('materiais.store'), $this->dadosValidos());

        $resposta->assertRedirect(route('materiais.index'));
        $this->assertDatabaseCount('materiais', 2);
    }

    public function test_atualizar_material_para_si_mesmo_nao_e_bloqueado_como_duplicado(): void
    {
        $material = Material::factory()->create(['nome' => 'Chapa MDF 18mm Branco', 'especificacao' => '2750x1850']);

        $resposta = $this->actingAs(User::factory()->create())
            ->put(route('materiais.update', $material), $this->dadosValidos(['localizacao' => 'Depósito B']));

        $resposta->assertRedirect(route('materiais.index'));
        $this->assertDatabaseHas('materiais', ['id' => $material->id, 'localizacao' => 'Depósito B']);
    }

    public function test_cadastro_rejeita_quantidade_fracionada_para_unidade_diferente_de_metro(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('materiais.store'), $this->dadosValidos(['unidade' => 'un', 'estoque_atual' => 10.5]));

        $resposta->assertSessionHasErrors('estoque_atual');
        $this->assertDatabaseCount('materiais', 0);
    }

    public function test_cadastro_aceita_quantidade_fracionada_para_unidade_metro(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('materiais.store'), $this->dadosValidos(['unidade' => 'm', 'estoque_atual' => 22.5]));

        $resposta->assertRedirect(route('materiais.index'));
        $this->assertDatabaseHas('materiais', ['unidade' => 'm', 'estoque_atual' => 22.5]);
    }

    public function test_cadastro_rejeita_estoque_acima_do_limite_maximo(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('materiais.store'), $this->dadosValidos(['estoque_atual' => 100000000]));

        $resposta->assertSessionHasErrors('estoque_atual');
        $this->assertDatabaseCount('materiais', 0);
    }

    public function test_cadastra_material_com_codigo(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('materiais.store'), $this->dadosValidos(['codigo' => '7891000100103']));

        $resposta->assertRedirect(route('materiais.index'));
        $this->assertDatabaseHas('materiais', ['codigo' => '7891000100103']);
    }

    public function test_cadastro_rejeita_codigo_ja_usado_por_outro_material(): void
    {
        Material::factory()->create(['codigo' => '7891000100103']);

        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('materiais.store'), $this->dadosValidos([
                'nome' => 'Outro material',
                'especificacao' => 'Outra especificacao',
                'codigo' => '7891000100103',
            ]));

        $resposta->assertSessionHasErrors('codigo');
        $this->assertDatabaseCount('materiais', 1);
    }

    public function test_atualizar_material_mantendo_o_proprio_codigo_nao_e_bloqueado(): void
    {
        $material = Material::factory()->create(['codigo' => '7891000100103']);

        $resposta = $this->actingAs(User::factory()->create())
            ->put(route('materiais.update', $material), $this->dadosValidos([
                'codigo' => '7891000100103',
                'localizacao' => 'Depósito B',
            ]));

        $resposta->assertRedirect(route('materiais.index'));
        $this->assertDatabaseHas('materiais', ['id' => $material->id, 'localizacao' => 'Depósito B']);
    }

    public function test_formulario_de_cadastro_preenche_codigo_a_partir_da_query_string(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->get(route('materiais.create', ['codigo' => '7891000100103']));

        $resposta->assertOk();
        $resposta->assertSee('value="7891000100103"', false);
    }
}
