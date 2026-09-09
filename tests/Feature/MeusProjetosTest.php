<?php

namespace Tests\Feature;

use App\Models\Ambiente;
use App\Models\Material;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: visão do funcionário sobre projetos ativos (RF28) e os
// materiais vinculados em modo leitura (RF29).
class MeusProjetosTest extends TestCase
{
    use RefreshDatabase;

    public function test_exige_autenticacao(): void
    {
        $this->get(route('meus-projetos.index'))->assertRedirect(route('login'));
    }

    public function test_funcionario_acessa_a_tela(): void
    {
        $this->actingAs(User::factory()->create(['perfil' => 'funcionario']))
            ->get(route('meus-projetos.index'))
            ->assertOk();
    }

    public function test_administrador_tambem_acessa(): void
    {
        $this->actingAs(User::factory()->create(['perfil' => 'administrador']))
            ->get(route('meus-projetos.index'))
            ->assertOk();
    }

    public function test_projetista_recebe_403(): void
    {
        $this->actingAs(User::factory()->create(['perfil' => 'projetista']))
            ->get(route('meus-projetos.index'))
            ->assertForbidden();
    }

    public function test_lista_apenas_projetos_em_producao_ou_montagem(): void
    {
        Projeto::factory()->comStatus('producao')->create(['nome' => 'Projeto Produção']);
        Projeto::factory()->comStatus('montagem')->create(['nome' => 'Projeto Montagem']);
        Projeto::factory()->comStatus('orcamento')->create(['nome' => 'Projeto Orçamento']);
        Projeto::factory()->comStatus('concluido')->create(['nome' => 'Projeto Concluído']);
        Projeto::factory()->comStatus('pausado')->create(['nome' => 'Projeto Pausado']);

        $this->actingAs(User::factory()->create(['perfil' => 'funcionario']))
            ->get(route('meus-projetos.index'))
            ->assertOk()
            ->assertSee('Projeto Produção')
            ->assertSee('Projeto Montagem')
            ->assertDontSee('Projeto Orçamento')
            ->assertDontSee('Projeto Concluído')
            ->assertDontSee('Projeto Pausado');
    }

    public function test_detalhe_mostra_materiais_vinculados_em_modo_leitura(): void
    {
        $projeto = Projeto::factory()->comStatus('producao')->create();
        $material = Material::factory()->create(['nome' => 'Chapa Visível', 'unidade' => 'un']);
        $projeto->materiais()->attach($material->id, [
            'quantidade_prevista' => 8,
            'quantidade_reservada' => 8,
        ]);

        $resposta = $this->actingAs(User::factory()->create(['perfil' => 'funcionario']))
            ->get(route('meus-projetos.show', $projeto));

        $resposta->assertOk();
        $resposta->assertSee('Chapa Visível');
        $resposta->assertSee('Materiais do projeto');
        // Modo leitura: sem controles de desvincular.
        $resposta->assertDontSee('Desvincular material');
    }

    public function test_detalhe_mostra_ambientes(): void
    {
        $projeto = Projeto::factory()->comStatus('montagem')->create();
        Ambiente::factory()->create(['projeto_id' => $projeto->id, 'nome' => 'Cozinha Ampla']);

        $this->actingAs(User::factory()->create(['perfil' => 'funcionario']))
            ->get(route('meus-projetos.show', $projeto))
            ->assertOk()
            ->assertSee('Cozinha Ampla');
    }

    public function test_detalhe_de_projeto_inativo_retorna_404(): void
    {
        $projeto = Projeto::factory()->comStatus('orcamento')->create();

        $this->actingAs(User::factory()->create(['perfil' => 'funcionario']))
            ->get(route('meus-projetos.show', $projeto))
            ->assertNotFound();
    }
}
