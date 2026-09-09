<?php

namespace Tests\Feature;

use App\Models\Ambiente;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: ambientes dentro de um projeto (RF20), etapa 2 do fluxo.
class AmbientesTest extends TestCase
{
    use RefreshDatabase;

    public function test_etapa_de_ambientes_exige_autenticacao(): void
    {
        $projeto = Projeto::factory()->create();

        $this->get(route('projetos.ambientes', $projeto))->assertRedirect(route('login'));
    }

    public function test_etapa_de_ambientes_lista_os_ambientes_do_projeto(): void
    {
        $projeto = Projeto::factory()->create();
        Ambiente::factory()->create(['projeto_id' => $projeto->id, 'nome' => 'Lavanderia']);

        $this->actingAs(User::factory()->create())
            ->get(route('projetos.ambientes', $projeto))
            ->assertOk()
            ->assertSee('Lavanderia');
    }

    public function test_adiciona_ambiente_ao_projeto(): void
    {
        $projeto = Projeto::factory()->create();

        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('projetos.ambientes.store', $projeto), [
                'nome' => 'Cozinha',
                'descricao' => 'Cozinha com ilha central.',
            ]);

        $resposta->assertRedirect();
        $resposta->assertSessionHas('status');
        $this->assertDatabaseHas('ambientes', [
            'projeto_id' => $projeto->id,
            'nome' => 'Cozinha',
        ]);
    }

    public function test_adicionar_ambiente_valida_nome_obrigatorio(): void
    {
        $projeto = Projeto::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('projetos.ambientes.store', $projeto), ['nome' => ''])
            ->assertSessionHasErrors('nome');

        $this->assertDatabaseCount('ambientes', 0);
    }

    public function test_atualiza_ambiente_do_projeto(): void
    {
        $projeto = Projeto::factory()->create();
        $ambiente = Ambiente::factory()->create(['projeto_id' => $projeto->id, 'nome' => 'Nome Antigo']);

        $resposta = $this->actingAs(User::factory()->create())
            ->put(route('projetos.ambientes.update', [$projeto, $ambiente]), [
                'nome' => 'Nome Novo',
                'descricao' => 'Atualizado.',
            ]);

        $resposta->assertRedirect();
        $this->assertDatabaseHas('ambientes', ['id' => $ambiente->id, 'nome' => 'Nome Novo']);
    }

    public function test_remove_ambiente_do_projeto(): void
    {
        $projeto = Projeto::factory()->create();
        $ambiente = Ambiente::factory()->create(['projeto_id' => $projeto->id]);

        $resposta = $this->actingAs(User::factory()->create())
            ->delete(route('projetos.ambientes.destroy', [$projeto, $ambiente]));

        $resposta->assertRedirect();
        $this->assertDatabaseMissing('ambientes', ['id' => $ambiente->id]);
    }

    public function test_nao_permite_mexer_em_ambiente_de_outro_projeto(): void
    {
        $projeto = Projeto::factory()->create();
        $outroProjeto = Projeto::factory()->create();
        $ambiente = Ambiente::factory()->create(['projeto_id' => $outroProjeto->id]);

        $this->actingAs(User::factory()->create())
            ->delete(route('projetos.ambientes.destroy', [$projeto, $ambiente]))
            ->assertNotFound();

        $this->assertDatabaseHas('ambientes', ['id' => $ambiente->id]);
    }
}
