<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: cadastro, edicao e exclusao de clientes (RF18).
class ClientesCadastroTest extends TestCase
{
    use RefreshDatabase;

    private function dadosValidos(array $sobrescreve = []): array
    {
        return array_merge([
            'nome' => 'João Silva',
            'telefone' => '(11) 98000-1111',
            'email' => 'joao.silva@example.com',
            'tipo' => 'residencial',
            'cidade' => 'São Paulo - SP',
        ], $sobrescreve);
    }

    public function test_listagem_exige_autenticacao(): void
    {
        $this->get(route('clientes.index'))->assertRedirect(route('login'));
    }

    public function test_formulario_de_cadastro_exige_autenticacao(): void
    {
        $this->get(route('clientes.create'))->assertRedirect(route('login'));
    }

    public function test_listagem_mostra_os_clientes_cadastrados(): void
    {
        Cliente::factory()->create(['nome' => 'Maria Oliveira']);

        $this->actingAs(User::factory()->create())
            ->get(route('clientes.index'))
            ->assertOk()
            ->assertSee('Maria Oliveira');
    }

    public function test_filtro_por_tipo_retorna_apenas_o_tipo_escolhido(): void
    {
        Cliente::factory()->residencial()->create(['nome' => 'Cliente Residencial']);
        Cliente::factory()->comercial()->create(['nome' => 'Cliente Comercial']);

        $this->actingAs(User::factory()->create())
            ->get(route('clientes.index', ['tipo' => 'comercial']))
            ->assertOk()
            ->assertSee('Cliente Comercial')
            ->assertDontSee('Cliente Residencial');
    }

    public function test_busca_por_nome_filtra_a_lista(): void
    {
        Cliente::factory()->create(['nome' => 'Fernanda Lima']);
        Cliente::factory()->create(['nome' => 'Ricardo Souza']);

        $this->actingAs(User::factory()->create())
            ->get(route('clientes.index', ['busca' => 'Fernanda']))
            ->assertOk()
            ->assertSee('Fernanda Lima')
            ->assertDontSee('Ricardo Souza');
    }

    public function test_formularios_de_cadastro_e_edicao_renderizam(): void
    {
        $usuario = User::factory()->create();
        $cliente = Cliente::factory()->create(['nome' => 'Cliente para Editar']);

        $this->actingAs($usuario)->get(route('clientes.create'))
            ->assertOk()
            ->assertSee('Cadastrar cliente');

        $this->actingAs($usuario)->get(route('clientes.edit', $cliente))
            ->assertOk()
            ->assertSee('Cliente para Editar')
            ->assertSee('Salvar alterações');
    }

    public function test_cadastra_cliente_com_dados_validos(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('clientes.store'), $this->dadosValidos());

        $resposta->assertRedirect(route('clientes.index'));
        $resposta->assertSessionHas('status');

        $this->assertDatabaseHas('clientes', [
            'nome' => 'João Silva',
            'tipo' => 'residencial',
            'cidade' => 'São Paulo - SP',
        ]);
    }

    public function test_cadastro_valida_campos_obrigatorios(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('clientes.store'), []);

        $resposta->assertSessionHasErrors(['nome', 'tipo']);
        $this->assertDatabaseCount('clientes', 0);
    }

    public function test_cadastro_aceita_telefone_email_e_cidade_vazios(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('clientes.store'), $this->dadosValidos([
                'telefone' => null,
                'email' => null,
                'cidade' => null,
            ]));

        $resposta->assertRedirect(route('clientes.index'));
        $this->assertDatabaseHas('clientes', ['nome' => 'João Silva', 'telefone' => null]);
    }

    public function test_cadastro_rejeita_email_invalido(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('clientes.store'), $this->dadosValidos(['email' => 'nao-e-email']));

        $resposta->assertSessionHasErrors('email');
        $this->assertDatabaseCount('clientes', 0);
    }

    public function test_cadastro_rejeita_tipo_fora_da_lista(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('clientes.store'), $this->dadosValidos(['tipo' => 'industrial']));

        $resposta->assertSessionHasErrors('tipo');
        $this->assertDatabaseCount('clientes', 0);
    }

    public function test_atualiza_cliente_existente(): void
    {
        $cliente = Cliente::factory()->create(['nome' => 'Nome Antigo']);

        $resposta = $this->actingAs(User::factory()->create())
            ->put(route('clientes.update', $cliente), $this->dadosValidos(['nome' => 'Nome Novo']));

        $resposta->assertRedirect(route('clientes.index'));
        $this->assertDatabaseHas('clientes', ['id' => $cliente->id, 'nome' => 'Nome Novo']);
        $this->assertDatabaseMissing('clientes', ['id' => $cliente->id, 'nome' => 'Nome Antigo']);
    }

    public function test_exclui_cliente(): void
    {
        $cliente = Cliente::factory()->create();

        $resposta = $this->actingAs(User::factory()->create())
            ->delete(route('clientes.destroy', $cliente));

        $resposta->assertRedirect(route('clientes.index'));
        $this->assertDatabaseMissing('clientes', ['id' => $cliente->id]);
    }

    public function test_cards_de_indicador_contam_por_tipo(): void
    {
        Cliente::factory()->count(3)->residencial()->create();
        Cliente::factory()->count(2)->comercial()->create();

        $this->actingAs(User::factory()->create())
            ->get(route('clientes.index'))
            ->assertOk()
            ->assertViewHas('totais', fn ($totais) => $totais['total'] === 5
                && $totais['residenciais'] === 3
                && $totais['comerciais'] === 2
                && $totais['novos_mes'] === 5);
    }
}
