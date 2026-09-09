<?php

namespace Tests\Feature;

use App\Models\Configuracao;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: tela de configuração do valor da hora (pré-requisito do RF27).
class ConfiguracaoValorHoraTest extends TestCase
{
    use RefreshDatabase;

    public function test_tela_exige_autenticacao(): void
    {
        $this->get(route('configuracoes.index'))->assertRedirect(route('login'));
    }

    public function test_tela_mostra_o_valor_da_hora_atual(): void
    {
        Configuracao::definir('valor_hora', '73.00');

        $this->actingAs(User::factory()->create())
            ->get(route('configuracoes.index'))
            ->assertOk()
            ->assertSee('value="73.00"', false);
    }

    public function test_valor_da_hora_tem_um_padrao_quando_nao_configurado(): void
    {
        Configuracao::query()->where('chave', 'valor_hora')->delete();

        $this->assertSame(50.0, Configuracao::valorHora());
    }

    public function test_atualiza_o_valor_da_hora(): void
    {
        $resposta = $this->actingAs(User::factory()->create())
            ->put(route('configuracoes.update'), ['valor_hora' => 68.9]);

        $resposta->assertRedirect(route('configuracoes.index'));
        $resposta->assertSessionHas('status');
        $this->assertDatabaseHas('configuracoes', ['chave' => 'valor_hora', 'valor' => '68.90']);
        $this->assertSame(68.9, Configuracao::valorHora());
    }

    public function test_update_valida_valor_numerico_nao_negativo(): void
    {
        $this->actingAs(User::factory()->create())
            ->put(route('configuracoes.update'), ['valor_hora' => -5])
            ->assertSessionHasErrors('valor_hora');
    }
}
