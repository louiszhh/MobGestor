<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

// Teste funcional: exercita o middleware 'perfil' via requisicao HTTP real,
// com usuario autenticado e rota protegida.
class VerificaPerfilTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Rota de apoio, protegida pelo middleware de perfil (RNF03).
        Route::middleware(['web', 'auth', 'perfil:administrador'])
            ->get('/_teste/rota-admin', fn () => 'ok');
    }

    public function test_administrador_acessa_rota_protegida(): void
    {
        $admin = User::factory()->administrador()->create();

        $this->actingAs($admin)
            ->get('/_teste/rota-admin')
            ->assertOk();
    }

    public function test_funcionario_recebe_403_na_rota_protegida(): void
    {
        $funcionario = User::factory()->create();

        $this->actingAs($funcionario)
            ->get('/_teste/rota-admin')
            ->assertForbidden();
    }

    public function test_projetista_recebe_403_na_rota_protegida(): void
    {
        $projetista = User::factory()->projetista()->create();

        $this->actingAs($projetista)
            ->get('/_teste/rota-admin')
            ->assertForbidden();
    }

    public function test_visitante_sem_login_e_redirecionado_para_login(): void
    {
        $this->get('/_teste/rota-admin')->assertRedirect('/login');
    }

    public function test_perfil_padrao_do_banco_e_funcionario(): void
    {
        $usuario = User::factory()->create();

        $this->assertSame('funcionario', $usuario->fresh()->perfil);
    }
}
