<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Limite de requisicoes: forca bruta no login e abuso nas rotas internas.
class LimiteRequisicoesTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_bloqueia_apos_cinco_tentativas_erradas_no_mesmo_email(): void
    {
        $usuario = User::factory()->create();

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login'), ['email' => $usuario->email, 'password' => 'errada']);
        }

        // Mesmo com a senha certa, a sexta tentativa fica bloqueada.
        $this->post(route('login'), ['email' => $usuario->email, 'password' => 'password'])
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }

    public function test_login_bloqueia_ip_que_testa_muitos_emails(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->post(route('login'), ['email' => "pessoa{$i}@exemplo.com", 'password' => 'errada']);
        }

        $this->post(route('login'), ['email' => 'outra@exemplo.com', 'password' => 'errada'])
            ->assertStatus(429);
    }

    public function test_cadastro_de_usuario_tem_limite_por_ip(): void
    {
        for ($i = 0; $i < 20; $i++) {
            $this->post(route('register'), ['name' => 'x']);
        }

        $this->post(route('register'), ['name' => 'x'])->assertStatus(429);
    }

    public function test_rotas_internas_tem_limite_por_usuario(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('home'))
            ->assertOk()
            ->assertHeader('X-RateLimit-Limit', 300);
    }
}
