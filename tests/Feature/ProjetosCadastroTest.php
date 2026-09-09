<?php

namespace Tests\Feature;

use App\Models\Ambiente;
use App\Models\Cliente;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: cadastro, edicao e exclusao de projetos vinculados a cliente
// (RF19), classificacao de tipo de imovel (RF21) e fluxo em etapas.
class ProjetosCadastroTest extends TestCase
{
    use RefreshDatabase;

    private function dadosValidos(array $sobrescreve = []): array
    {
        return array_merge([
            'cliente_id' => Cliente::factory()->create()->id,
            'nome' => 'Cozinha Planejada',
            'tipo_imovel' => 'Apartamento',
            'status' => 'orcamento',
            'data_inicio' => '2026-09-01',
            'previsao_entrega' => '2026-10-15',
            'descricao' => 'Cozinha integrada com ilha central.',
        ], $sobrescreve);
    }

    public function test_listagem_exige_autenticacao(): void
    {
        $this->get(route('projetos.index'))->assertRedirect(route('login'));
    }

    public function test_listagem_mostra_projetos_com_o_nome_do_cliente(): void
    {
        $cliente = Cliente::factory()->create(['nome' => 'Maria Oliveira']);
        Projeto::factory()->doCliente($cliente)->create(['nome' => 'Projeto Visível']);

        $this->actingAs(User::factory()->create())
            ->get(route('projetos.index'))
            ->assertOk()
            ->assertSee('Projeto Visível')
            ->assertSee('Maria Oliveira');
    }

    public function test_filtro_por_status_retorna_apenas_o_status_escolhido(): void
    {
        Projeto::factory()->comStatus('concluido')->create(['nome' => 'Projeto Concluído']);
        Projeto::factory()->comStatus('orcamento')->create(['nome' => 'Projeto Orçamento']);

        $this->actingAs(User::factory()->create())
            ->get(route('projetos.index', ['status' => 'concluido']))
            ->assertOk()
            ->assertSee('Projeto Concluído')
            ->assertDontSee('Projeto Orçamento');
    }

    public function test_formularios_de_cadastro_e_edicao_renderizam(): void
    {
        $usuario = User::factory()->create();
        $projeto = Projeto::factory()->create(['nome' => 'Projeto para Editar']);

        $this->actingAs($usuario)->get(route('projetos.create'))
            ->assertOk()
            ->assertSee('Próximo: ambientes');

        $this->actingAs($usuario)->get(route('projetos.edit', $projeto))
            ->assertOk()
            ->assertSee('Projeto para Editar')
            ->assertSee('Salvar alterações');
    }

    public function test_cria_projeto_e_redireciona_para_a_etapa_de_ambientes(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('projetos.store'), $this->dadosValidos());

        $projeto = Projeto::firstWhere('nome', 'Cozinha Planejada');

        $this->assertNotNull($projeto);
        $resposta->assertRedirect(route('projetos.ambientes', $projeto));
        $resposta->assertSessionHas('status');
        $this->assertDatabaseHas('projetos', [
            'nome' => 'Cozinha Planejada',
            'tipo_imovel' => 'Apartamento',
            'status' => 'orcamento',
        ]);
    }

    public function test_cadastro_valida_campos_obrigatorios(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('projetos.store'), []);

        $resposta->assertSessionHasErrors(['cliente_id', 'nome', 'tipo_imovel', 'status']);
        $this->assertDatabaseCount('projetos', 0);
    }

    public function test_cadastro_rejeita_cliente_inexistente(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('projetos.store'), $this->dadosValidos(['cliente_id' => 999]));

        $resposta->assertSessionHasErrors('cliente_id');
        $this->assertDatabaseCount('projetos', 0);
    }

    public function test_cadastro_rejeita_tipo_de_imovel_fora_da_lista(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('projetos.store'), $this->dadosValidos(['tipo_imovel' => 'Galpão']));

        $resposta->assertSessionHasErrors('tipo_imovel');
        $this->assertDatabaseCount('projetos', 0);
    }

    public function test_cadastro_rejeita_status_fora_da_lista(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('projetos.store'), $this->dadosValidos(['status' => 'entregue']));

        $resposta->assertSessionHasErrors('status');
        $this->assertDatabaseCount('projetos', 0);
    }

    public function test_cadastro_rejeita_previsao_de_entrega_antes_do_inicio(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('projetos.store'), $this->dadosValidos([
                'data_inicio' => '2026-09-10',
                'previsao_entrega' => '2026-09-01',
            ]));

        $resposta->assertSessionHasErrors('previsao_entrega');
        $this->assertDatabaseCount('projetos', 0);
    }

    public function test_cadastro_aceita_datas_e_descricao_vazias(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('projetos.store'), $this->dadosValidos([
                'data_inicio' => null,
                'previsao_entrega' => null,
                'descricao' => null,
            ]));

        $projeto = Projeto::firstWhere('nome', 'Cozinha Planejada');
        $resposta->assertRedirect(route('projetos.ambientes', $projeto));
    }

    public function test_atualiza_projeto_e_redireciona_para_o_detalhe(): void
    {
        $projeto = Projeto::factory()->create(['nome' => 'Nome Antigo']);

        $resposta = $this->actingAs(User::factory()->create())
            ->put(route('projetos.update', $projeto), $this->dadosValidos([
                'cliente_id' => $projeto->cliente_id,
                'nome' => 'Nome Novo',
                'status' => 'producao',
            ]));

        $resposta->assertRedirect(route('projetos.show', $projeto));
        $this->assertDatabaseHas('projetos', ['id' => $projeto->id, 'nome' => 'Nome Novo', 'status' => 'producao']);
    }

    public function test_exclui_projeto_e_seus_ambientes(): void
    {
        $projeto = Projeto::factory()->create();
        Ambiente::factory()->count(2)->create(['projeto_id' => $projeto->id]);

        $resposta = $this->actingAs(User::factory()->create())
            ->delete(route('projetos.destroy', $projeto));

        $resposta->assertRedirect(route('projetos.index'));
        $this->assertDatabaseMissing('projetos', ['id' => $projeto->id]);
        $this->assertDatabaseMissing('ambientes', ['projeto_id' => $projeto->id]);
    }

    public function test_detalhe_do_projeto_mostra_abas_de_resumo_e_ambientes(): void
    {
        $projeto = Projeto::factory()->create();
        Ambiente::factory()->create(['projeto_id' => $projeto->id, 'nome' => 'Cozinha Ampla']);

        $this->actingAs(User::factory()->create())
            ->get(route('projetos.show', ['projeto' => $projeto, 'aba' => 'ambientes']))
            ->assertOk()
            ->assertSee('Cozinha Ampla');
    }

    public function test_cards_de_indicador_contam_por_status(): void
    {
        Projeto::factory()->comStatus('orcamento')->count(2)->create();
        Projeto::factory()->comStatus('producao')->create();
        Projeto::factory()->comStatus('montagem')->create();
        Projeto::factory()->comStatus('concluido')->count(3)->create();

        $this->actingAs(User::factory()->create())
            ->get(route('projetos.index'))
            ->assertOk()
            ->assertViewHas('totais', fn ($totais) => $totais['total'] === 7
                && $totais['orcamento'] === 2
                && $totais['em_producao'] === 2
                && $totais['concluidos'] === 3);
    }
}
