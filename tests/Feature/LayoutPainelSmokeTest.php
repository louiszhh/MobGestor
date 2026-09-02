<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LayoutPainelSmokeTest extends TestCase
{
    use RefreshDatabase;

    public function test_home_renderiza_o_layout_com_sidebar(): void
    {
        $usuario = User::factory()->administrador()->create(['name' => 'Fernando']);

        $resposta = $this->actingAs($usuario)->get('/home');

        $resposta->assertOk();
        $resposta->assertSee('painel__sidebar', false);
        $resposta->assertSee('painel__topo', false);
        $resposta->assertSee('Produção / Checklist');
        $resposta->assertSee('Configurações');
        $resposta->assertSee('Fernando');
        $resposta->assertSee('Administrador');
    }
}
