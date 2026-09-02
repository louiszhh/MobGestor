<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Telas de login e cadastro usando a identidade visual do painel (Modulo 1 da branch de demo).
class AcessoVisualTest extends TestCase
{
    use RefreshDatabase;

    public function test_tela_de_login_usa_o_layout_de_acesso(): void
    {
        $resposta = $this->get(route('login'));

        $resposta->assertOk();
        $resposta->assertSee('acesso__cartao', false);
        $resposta->assertSee('MobGestor');
        $resposta->assertSee('Entrar');
        $resposta->assertDontSee('painel__sidebar', false);
    }

    public function test_tela_de_cadastro_usa_o_layout_de_acesso(): void
    {
        $resposta = $this->get(route('register'));

        $resposta->assertOk();
        $resposta->assertSee('acesso__cartao', false);
        $resposta->assertSee('Criar conta');
    }

    public function test_login_continua_funcionando_apos_o_redesign(): void
    {
        $usuario = User::factory()->create(['password' => bcrypt('senha-secreta')]);

        $resposta = $this->post(route('login'), [
            'email' => $usuario->email,
            'password' => 'senha-secreta',
        ]);

        $resposta->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($usuario);
    }
}
