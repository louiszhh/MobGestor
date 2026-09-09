<?php

namespace Tests\Feature;

use App\Models\Funcionario;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: cadastro, edicao e exclusao de funcionarios (RF25).
class FuncionariosCadastroTest extends TestCase
{
    use RefreshDatabase;

    private function dadosValidos(array $sobrescreve = []): array
    {
        return array_merge([
            'nome' => 'João Silva',
            'funcao' => 'Marceneiro',
            'foto_url' => null,
            'user_id' => null,
        ], $sobrescreve);
    }

    public function test_listagem_exige_autenticacao(): void
    {
        $this->get(route('funcionarios.index'))->assertRedirect(route('login'));
    }

    public function test_listagem_mostra_os_funcionarios(): void
    {
        Funcionario::factory()->create(['nome' => 'Maria Oliveira']);

        $this->actingAs(User::factory()->create())
            ->get(route('funcionarios.index'))
            ->assertOk()
            ->assertSee('Maria Oliveira');
    }

    public function test_busca_por_nome_filtra_a_lista(): void
    {
        Funcionario::factory()->create(['nome' => 'Carlos Pereira']);
        Funcionario::factory()->create(['nome' => 'Fernanda Lima']);

        $this->actingAs(User::factory()->create())
            ->get(route('funcionarios.index', ['busca' => 'Carlos']))
            ->assertOk()
            ->assertSee('Carlos Pereira')
            ->assertDontSee('Fernanda Lima');
    }

    public function test_formularios_de_cadastro_e_edicao_renderizam(): void
    {
        $usuario = User::factory()->create();
        $funcionario = Funcionario::factory()->create(['nome' => 'Funcionário para Editar']);

        $this->actingAs($usuario)->get(route('funcionarios.create'))
            ->assertOk()
            ->assertSee('Cadastrar funcionário');

        $this->actingAs($usuario)->get(route('funcionarios.edit', $funcionario))
            ->assertOk()
            ->assertSee('Funcionário para Editar')
            ->assertSee('Salvar alterações');
    }

    public function test_cadastra_funcionario_com_dados_validos(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('funcionarios.store'), $this->dadosValidos());

        $resposta->assertRedirect(route('funcionarios.index'));
        $resposta->assertSessionHas('status');
        $this->assertDatabaseHas('funcionarios', ['nome' => 'João Silva', 'funcao' => 'Marceneiro']);
    }

    public function test_cadastro_valida_campos_obrigatorios(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('funcionarios.store'), []);

        $resposta->assertSessionHasErrors(['nome', 'funcao']);
        $this->assertDatabaseCount('funcionarios', 0);
    }

    public function test_cadastro_rejeita_foto_url_invalida(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('funcionarios.store'), $this->dadosValidos(['foto_url' => 'nao-e-url']));

        $resposta->assertSessionHasErrors('foto_url');
        $this->assertDatabaseCount('funcionarios', 0);
    }

    public function test_vincula_funcionario_a_um_usuario_do_sistema(): void
    {
        $usuario = User::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('funcionarios.store'), $this->dadosValidos(['user_id' => $usuario->id]))
            ->assertRedirect(route('funcionarios.index'));

        $this->assertDatabaseHas('funcionarios', ['nome' => 'João Silva', 'user_id' => $usuario->id]);
    }

    public function test_um_usuario_nao_pode_estar_em_dois_funcionarios(): void
    {
        $usuario = User::factory()->create();
        Funcionario::factory()->comAcesso($usuario)->create();

        $this->actingAs(User::factory()->create())
            ->post(route('funcionarios.store'), $this->dadosValidos(['user_id' => $usuario->id]))
            ->assertSessionHasErrors('user_id');

        $this->assertDatabaseCount('funcionarios', 1);
    }

    public function test_editar_funcionario_mantendo_o_proprio_usuario_nao_e_bloqueado(): void
    {
        $usuario = User::factory()->create();
        $funcionario = Funcionario::factory()->comAcesso($usuario)->create();

        $this->actingAs(User::factory()->create())
            ->put(route('funcionarios.update', $funcionario), $this->dadosValidos([
                'nome' => 'Nome Novo',
                'user_id' => $usuario->id,
            ]))
            ->assertRedirect(route('funcionarios.index'));

        $this->assertDatabaseHas('funcionarios', ['id' => $funcionario->id, 'nome' => 'Nome Novo', 'user_id' => $usuario->id]);
    }

    public function test_exclui_funcionario(): void
    {
        $funcionario = Funcionario::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('funcionarios.destroy', $funcionario))
            ->assertRedirect(route('funcionarios.index'));

        $this->assertDatabaseMissing('funcionarios', ['id' => $funcionario->id]);
    }

    public function test_cards_de_indicador_contam_acesso_ao_sistema(): void
    {
        Funcionario::factory()->count(2)->comAcesso()->create();
        Funcionario::factory()->count(3)->create();

        $this->actingAs(User::factory()->create())
            ->get(route('funcionarios.index'))
            ->assertOk()
            ->assertViewHas('totais', fn ($totais) => $totais['total'] === 5
                && $totais['com_acesso'] === 2
                && $totais['sem_acesso'] === 3);
    }
}
