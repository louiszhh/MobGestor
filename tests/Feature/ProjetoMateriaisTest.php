<?php

namespace Tests\Feature;

use App\Models\Ambiente;
use App\Models\Material;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: vínculo de materiais a um projeto (RF22), verificação de
// disponibilidade de estoque (RF23) e reserva automática (RF24).
class ProjetoMateriaisTest extends TestCase
{
    use RefreshDatabase;

    private function material(array $sobrescreve = []): Material
    {
        return Material::factory()->create(array_merge([
            'nome' => 'Chapa MDF 18mm',
            'unidade' => 'un',
            'estoque_atual' => 100,
            'estoque_minimo' => 10,
            'custo_unitario' => 200,
        ], $sobrescreve));
    }

    public function test_vinculo_exige_autenticacao(): void
    {
        $projeto = Projeto::factory()->create();

        $this->post(route('projetos.materiais.store', $projeto), [])
            ->assertRedirect(route('login'));
    }

    public function test_vincula_material_com_quantidade_prevista(): void
    {
        $projeto = Projeto::factory()->comStatus('orcamento')->create();
        $material = $this->material();

        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $material->id,
                'quantidade_prevista' => 30,
            ]);

        $resposta->assertRedirect();
        $resposta->assertSessionHas('status');
        $this->assertDatabaseHas('projeto_material', [
            'projeto_id' => $projeto->id,
            'material_id' => $material->id,
            'quantidade_prevista' => 30,
        ]);
    }

    public function test_reserva_a_quantidade_prevista_quando_ha_estoque(): void
    {
        $projeto = Projeto::factory()->create();
        $material = $this->material(['estoque_atual' => 50]);

        $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $material->id,
                'quantidade_prevista' => 40,
            ]);

        // RF24: passou na verificação, reserva o total previsto.
        $this->assertDatabaseHas('projeto_material', [
            'projeto_id' => $projeto->id,
            'material_id' => $material->id,
            'quantidade_reservada' => 40,
        ]);
    }

    public function test_nao_altera_o_estoque_fisico_do_material(): void
    {
        $projeto = Projeto::factory()->create();
        $material = $this->material(['estoque_atual' => 50]);

        $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $material->id,
                'quantidade_prevista' => 40,
            ]);

        // RF24: a reserva é lógica, o estoque_atual não muda.
        $this->assertDatabaseHas('materiais', ['id' => $material->id, 'estoque_atual' => 50]);
    }

    public function test_bloqueia_vinculo_quando_previsto_passa_do_disponivel(): void
    {
        $projeto = Projeto::factory()->create();
        $material = $this->material(['estoque_atual' => 20]);

        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $material->id,
                'quantidade_prevista' => 21,
            ]);

        // RF23: bloqueio real, não é só aviso.
        $resposta->assertSessionHasErrors('quantidade_prevista');
        $this->assertDatabaseCount('projeto_material', 0);
    }

    public function test_disponivel_desconta_reservas_de_outros_projetos_ativos(): void
    {
        $material = $this->material(['estoque_atual' => 100]);

        $projetoA = Projeto::factory()->comStatus('producao')->create();
        $projetoA->materiais()->attach($material->id, [
            'quantidade_prevista' => 70,
            'quantidade_reservada' => 70,
        ]);

        $projetoB = Projeto::factory()->create();

        // Só sobram 30 disponíveis; pedir 31 tem que falhar.
        $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projetoB), [
                'material_id' => $material->id,
                'quantidade_prevista' => 31,
            ])
            ->assertSessionHasErrors('quantidade_prevista');

        // Pedir 30 tem que passar.
        $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projetoB), [
                'material_id' => $material->id,
                'quantidade_prevista' => 30,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('projeto_material', [
            'projeto_id' => $projetoB->id,
            'material_id' => $material->id,
            'quantidade_reservada' => 30,
        ]);
    }

    public function test_disponivel_ignora_reservas_de_projetos_concluidos_ou_pausados(): void
    {
        $material = $this->material(['estoque_atual' => 100]);

        foreach (['concluido', 'pausado'] as $status) {
            $projetoInativo = Projeto::factory()->comStatus($status)->create();
            $projetoInativo->materiais()->attach($material->id, [
                'quantidade_prevista' => 45,
                'quantidade_reservada' => 45,
            ]);
        }

        $projeto = Projeto::factory()->create();

        // As 90 unidades reservadas em projetos inativos não contam: 100 disponíveis.
        $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $material->id,
                'quantidade_prevista' => 100,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('projeto_material', [
            'projeto_id' => $projeto->id,
            'material_id' => $material->id,
            'quantidade_reservada' => 100,
        ]);
    }

    public function test_rejeita_material_ja_vinculado_ao_projeto(): void
    {
        $projeto = Projeto::factory()->create();
        $material = $this->material();
        $projeto->materiais()->attach($material->id, [
            'quantidade_prevista' => 10,
            'quantidade_reservada' => 10,
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $material->id,
                'quantidade_prevista' => 5,
            ])
            ->assertSessionHasErrors('material_id');

        $this->assertDatabaseCount('projeto_material', 1);
    }

    public function test_vinculo_valida_material_obrigatorio(): void
    {
        $projeto = Projeto::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projeto), [])
            ->assertSessionHasErrors('material_id');
    }

    public function test_vinculo_sem_quantidade_prevista_e_rejeitado(): void
    {
        $projeto = Projeto::factory()->create();
        $material = $this->material();

        $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projeto), ['material_id' => $material->id])
            ->assertSessionHasErrors('quantidade_prevista');

        $this->assertDatabaseCount('projeto_material', 0);
    }

    // Material comum (unidade diferente de 'm'): a calculadora de fita não age,
    // então a quantidade prevista é obrigatória mesmo com a validação nullable.
    public function test_material_comum_sem_calculadora_exige_quantidade_manual(): void
    {
        $projeto = Projeto::factory()->create();
        $chapa = $this->material(['nome' => 'Chapa MDF Branco', 'unidade' => 'un', 'estoque_atual' => 50]);

        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $chapa->id,
                // sem quantidade_prevista e sem nenhum campo fita_*
            ]);

        $resposta->assertSessionHasErrors('quantidade_prevista');
        $this->assertDatabaseCount('projeto_material', 0);

        // Com a quantidade informada, o vínculo passa normalmente.
        $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $chapa->id,
                'quantidade_prevista' => 12,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('projeto_material', [
            'projeto_id' => $projeto->id,
            'material_id' => $chapa->id,
            'quantidade_prevista' => 12,
        ]);
    }

    public function test_desvincula_material_e_libera_a_reserva(): void
    {
        $projeto = Projeto::factory()->create();
        $material = $this->material(['estoque_atual' => 100]);
        $projeto->materiais()->attach($material->id, [
            'quantidade_prevista' => 40,
            'quantidade_reservada' => 40,
        ]);

        $vinculo = $projeto->materiais()->first()->pivot->id;

        $resposta = $this->actingAs(User::factory()->create())
            ->delete(route('projetos.materiais.destroy', [$projeto, $vinculo]));

        $resposta->assertRedirect();
        $this->assertDatabaseMissing('projeto_material', [
            'projeto_id' => $projeto->id,
            'material_id' => $material->id,
        ]);

        // Reserva liberada: material volta a ter 100 disponíveis.
        $this->assertSame(100.0, $material->fresh()->quantidadeDisponivelParaReserva());
    }

    public function test_desvincular_vinculo_inexistente_retorna_404(): void
    {
        $projeto = Projeto::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('projetos.materiais.destroy', [$projeto, 999]))
            ->assertNotFound();
    }

    public function test_aba_materiais_mostra_vinculo_e_custo_previsto(): void
    {
        $projeto = Projeto::factory()->create();
        $material = $this->material(['nome' => 'Chapa Visível', 'custo_unitario' => 100]);
        $projeto->materiais()->attach($material->id, [
            'quantidade_prevista' => 5,
            'quantidade_reservada' => 5,
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('projetos.show', ['projeto' => $projeto, 'aba' => 'materiais']))
            ->assertOk()
            ->assertSee('Chapa Visível')
            ->assertSee('R$ 500,00');
    }

    // O mesmo material pode ocupar mais de uma linha do projeto (uma por
    // ambiente). A disponibilidade tem que somar todas elas.
    public function test_disponivel_soma_todas_as_linhas_do_mesmo_material_no_projeto(): void
    {
        $material = $this->material(['estoque_atual' => 100]);
        $projeto = Projeto::factory()->comStatus('producao')->create();

        $projeto->materiais()->attach($material->id, [
            'quantidade_prevista' => 40,
            'quantidade_reservada' => 40,
        ]);
        $projeto->materiais()->attach($material->id, [
            'quantidade_prevista' => 25,
            'quantidade_reservada' => 25,
        ]);

        $this->assertSame(35.0, $material->fresh()->quantidadeDisponivelParaReserva());
    }
    public function test_vincula_o_mesmo_material_a_dois_ambientes_do_projeto(): void
    {
        $projeto = Projeto::factory()->comStatus('producao')->create();
        $cozinha = Ambiente::factory()->create(['projeto_id' => $projeto->id, 'nome' => 'Cozinha']);
        $lavanderia = Ambiente::factory()->create(['projeto_id' => $projeto->id, 'nome' => 'Lavanderia']);
        $material = $this->material(['estoque_atual' => 100]);
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $material->id,
                'ambiente_id' => $cozinha->id,
                'quantidade_prevista' => 12,
            ])
            ->assertSessionHasNoErrors();

        $this->actingAs($usuario)
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $material->id,
                'ambiente_id' => $lavanderia->id,
                'quantidade_prevista' => 7,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('projeto_material', [
            'projeto_id' => $projeto->id,
            'material_id' => $material->id,
            'ambiente_id' => $cozinha->id,
            'quantidade_prevista' => 12,
        ]);
        $this->assertDatabaseHas('projeto_material', [
            'projeto_id' => $projeto->id,
            'material_id' => $material->id,
            'ambiente_id' => $lavanderia->id,
            'quantidade_prevista' => 7,
        ]);
    }

    public function test_vinculo_sem_ambiente_fica_como_material_geral(): void
    {
        $projeto = Projeto::factory()->create();
        $material = $this->material(['estoque_atual' => 100]);

        $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $material->id,
                'ambiente_id' => '',
                'quantidade_prevista' => 4,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('projeto_material', [
            'projeto_id' => $projeto->id,
            'material_id' => $material->id,
            'ambiente_id' => null,
        ]);
    }

    public function test_rejeita_o_mesmo_material_duas_vezes_no_mesmo_ambiente(): void
    {
        $projeto = Projeto::factory()->comStatus('producao')->create();
        $cozinha = Ambiente::factory()->create(['projeto_id' => $projeto->id]);
        $material = $this->material(['estoque_atual' => 100]);
        $projeto->materiais()->attach($material->id, [
            'ambiente_id' => $cozinha->id,
            'quantidade_prevista' => 10,
            'quantidade_reservada' => 10,
        ]);

        $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $material->id,
                'ambiente_id' => $cozinha->id,
                'quantidade_prevista' => 5,
            ])
            ->assertSessionHasErrors('material_id');

        $this->assertDatabaseCount('projeto_material', 1);
    }

    public function test_rejeita_ambiente_de_outro_projeto(): void
    {
        $projeto = Projeto::factory()->create();
        $ambienteDeOutro = Ambiente::factory()->create();
        $material = $this->material(['estoque_atual' => 100]);

        $this->actingAs(User::factory()->create())
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $material->id,
                'ambiente_id' => $ambienteDeOutro->id,
                'quantidade_prevista' => 5,
            ])
            ->assertSessionHasErrors('ambiente_id');

        $this->assertDatabaseCount('projeto_material', 0);
    }

    // RF23 continua valendo por material, nao por ambiente: o que ja foi
    // reservado num ambiente reduz o disponivel para os outros.
    public function test_vinculo_em_outro_ambiente_desconta_a_reserva_do_primeiro(): void
    {
        $projeto = Projeto::factory()->comStatus('producao')->create();
        $cozinha = Ambiente::factory()->create(['projeto_id' => $projeto->id]);
        $lavanderia = Ambiente::factory()->create(['projeto_id' => $projeto->id]);
        $material = $this->material(['estoque_atual' => 100]);
        $usuario = User::factory()->create();

        $this->actingAs($usuario)
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $material->id,
                'ambiente_id' => $cozinha->id,
                'quantidade_prevista' => 60,
            ])
            ->assertSessionHasNoErrors();

        // Sobram 40: pedir 41 no outro ambiente tem que falhar.
        $this->actingAs($usuario)
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $material->id,
                'ambiente_id' => $lavanderia->id,
                'quantidade_prevista' => 41,
            ])
            ->assertSessionHasErrors('quantidade_prevista');

        $this->actingAs($usuario)
            ->post(route('projetos.materiais.store', $projeto), [
                'material_id' => $material->id,
                'ambiente_id' => $lavanderia->id,
                'quantidade_prevista' => 40,
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseCount('projeto_material', 2);
        $this->assertSame(0.0, $material->fresh()->quantidadeDisponivelParaReserva());
    }

    public function test_desvincular_uma_linha_mantem_o_mesmo_material_no_outro_ambiente(): void
    {
        $projeto = Projeto::factory()->comStatus('producao')->create();
        $cozinha = Ambiente::factory()->create(['projeto_id' => $projeto->id]);
        $lavanderia = Ambiente::factory()->create(['projeto_id' => $projeto->id]);
        $material = $this->material(['estoque_atual' => 100]);
        $projeto->materiais()->attach($material->id, [
            'ambiente_id' => $cozinha->id,
            'quantidade_prevista' => 30,
            'quantidade_reservada' => 30,
        ]);
        $projeto->materiais()->attach($material->id, [
            'ambiente_id' => $lavanderia->id,
            'quantidade_prevista' => 20,
            'quantidade_reservada' => 20,
        ]);

        $vinculoDaCozinha = $projeto->materiais()->wherePivot('ambiente_id', $cozinha->id)->first()->pivot->id;

        $this->actingAs(User::factory()->create())
            ->delete(route('projetos.materiais.destroy', [$projeto, $vinculoDaCozinha]))
            ->assertRedirect();

        $this->assertDatabaseMissing('projeto_material', ['id' => $vinculoDaCozinha]);
        $this->assertDatabaseHas('projeto_material', [
            'material_id' => $material->id,
            'ambiente_id' => $lavanderia->id,
            'quantidade_reservada' => 20,
        ]);
        // So a reserva da linha removida foi liberada.
        $this->assertSame(80.0, $material->fresh()->quantidadeDisponivelParaReserva());
    }
    public function test_listagem_agrupa_os_materiais_por_ambiente(): void
    {
        $projeto = Projeto::factory()->comStatus('producao')->create(['nome' => 'Projeto Teste']);
        $cozinha = Ambiente::factory()->create(['projeto_id' => $projeto->id, 'nome' => 'Cozinha']);
        $lavanderia = Ambiente::factory()->create(['projeto_id' => $projeto->id, 'nome' => 'Lavanderia']);

        $projeto->materiais()->attach($this->material(['nome' => 'Chapa Branca'])->id, [
            'ambiente_id' => $cozinha->id,
            'quantidade_prevista' => 5,
            'quantidade_reservada' => 5,
        ]);
        $projeto->materiais()->attach($this->material(['nome' => 'Fita Bege'])->id, [
            'ambiente_id' => $lavanderia->id,
            'quantidade_prevista' => 3,
            'quantidade_reservada' => 3,
        ]);
        // Sem ambiente: cai no bloco "Geral", no fim da lista.
        $projeto->materiais()->attach($this->material(['nome' => 'Cola Rapida'])->id, [
            'ambiente_id' => null,
            'quantidade_prevista' => 2,
            'quantidade_reservada' => 2,
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('projetos.show', ['projeto' => $projeto, 'aba' => 'materiais']))
            ->assertOk()
            ->assertSeeInOrder(['Cozinha', 'Chapa Branca', 'Lavanderia', 'Fita Bege', 'Geral', 'Cola Rapida']);
    }

    public function test_listagem_mostra_o_mesmo_material_no_bloco_de_cada_ambiente(): void
    {
        $projeto = Projeto::factory()->comStatus('producao')->create(['nome' => 'Projeto Teste']);
        $cozinha = Ambiente::factory()->create(['projeto_id' => $projeto->id, 'nome' => 'Cozinha']);
        $lavanderia = Ambiente::factory()->create(['projeto_id' => $projeto->id, 'nome' => 'Lavanderia']);
        $material = $this->material(['nome' => 'Chapa Branca', 'estoque_atual' => 100, 'custo_unitario' => 10]);

        $projeto->materiais()->attach($material->id, [
            'ambiente_id' => $cozinha->id,
            'quantidade_prevista' => 5,
            'quantidade_reservada' => 5,
        ]);
        $projeto->materiais()->attach($material->id, [
            'ambiente_id' => $lavanderia->id,
            'quantidade_prevista' => 3,
            'quantidade_reservada' => 3,
        ]);

        $this->actingAs(User::factory()->create())
            ->get(route('projetos.show', ['projeto' => $projeto, 'aba' => 'materiais']))
            ->assertOk()
            // Mesmo material, uma linha em cada bloco, com a quantidade e o
            // custo daquele ambiente.
            ->assertSeeInOrder(['Cozinha', 'Chapa Branca', 'R$ 50,00', 'Lavanderia', 'Chapa Branca', 'R$ 30,00'])
            // Total do projeto continua somando as duas linhas.
            ->assertSee('R$ 80,00');
    }
}
