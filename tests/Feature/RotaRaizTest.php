<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: a raiz do sistema não tem página própria, só encaminha para
// o login ou para a tela inicial.
class RotaRaizTest extends TestCase
{
    use RefreshDatabase;

    public function test_visitante_e_encaminhado_para_o_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
    }

    public function test_usuario_autenticado_e_encaminhado_para_a_tela_inicial(): void
    {
        $this->actingAs(User::factory()->create())
            ->get('/')
            ->assertRedirect(route('home'));
    }
}
