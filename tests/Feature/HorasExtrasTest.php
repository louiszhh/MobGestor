<?php

namespace Tests\Feature;

use App\Models\Configuracao;
use App\Models\Funcionario;
use App\Models\HoraExtra;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Teste funcional: registro de horas extras (RF26) e cálculo do valor (RF27).
class HorasExtrasTest extends TestCase
{
    use RefreshDatabase;

    public function test_tela_exige_autenticacao(): void
    {
        $this->get(route('horas-extras.index'))->assertRedirect(route('login'));
    }

    public function test_tela_lista_os_registros(): void
    {
        $funcionario = Funcionario::factory()->create(['nome' => 'Carlos Pereira']);
        HoraExtra::factory()->create(['funcionario_id' => $funcionario->id]);

        $this->actingAs(User::factory()->create())
            ->get(route('horas-extras.index'))
            ->assertOk()
            ->assertSee('Carlos Pereira');
    }

    public function test_registra_horas_extras_para_um_funcionario(): void
    {
        $funcionario = Funcionario::factory()->create();

        $resposta = $this->actingAs(User::factory()->create())
            ->post(route('horas-extras.store'), [
                'funcionario_id' => $funcionario->id,
                'data' => '2026-09-30',
                'quantidade_horas' => 8,
            ]);

        $resposta->assertRedirect();
        $resposta->assertSessionHas('status');
        $this->assertDatabaseHas('horas_extras', [
            'funcionario_id' => $funcionario->id,
            'quantidade_horas' => 8,
        ]);
    }

    public function test_valor_e_calculado_na_gravacao_pelo_valor_da_hora_configurado(): void
    {
        Configuracao::definir('valor_hora', '62.50');
        $funcionario = Funcionario::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('horas-extras.store'), [
                'funcionario_id' => $funcionario->id,
                'data' => '2026-09-30',
                'quantidade_horas' => 10,
            ]);

        // RF27: 10h x R$ 62,50 = R$ 625,00, gravado em valor_calculado.
        $this->assertDatabaseHas('horas_extras', [
            'funcionario_id' => $funcionario->id,
            'valor_calculado' => 625.00,
        ]);
    }

    public function test_valor_calculado_nao_muda_quando_o_valor_da_hora_e_reajustado_depois(): void
    {
        Configuracao::definir('valor_hora', '50.00');
        $funcionario = Funcionario::factory()->create();

        $this->actingAs(User::factory()->create())
            ->post(route('horas-extras.store'), [
                'funcionario_id' => $funcionario->id,
                'data' => '2026-09-30',
                'quantidade_horas' => 4,
            ]);

        Configuracao::definir('valor_hora', '90.00');

        // O registro antigo mantém o valor calculado no momento da gravação.
        $this->assertDatabaseHas('horas_extras', [
            'funcionario_id' => $funcionario->id,
            'valor_calculado' => 200.00,
        ]);
    }

    public function test_registro_valida_campos_obrigatorios(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('horas-extras.store'), [])
            ->assertSessionHasErrors(['funcionario_id', 'data', 'quantidade_horas']);

        $this->assertDatabaseCount('horas_extras', 0);
    }

    public function test_registro_rejeita_funcionario_inexistente(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('horas-extras.store'), [
                'funcionario_id' => 999,
                'data' => '2026-09-30',
                'quantidade_horas' => 4,
            ])
            ->assertSessionHasErrors('funcionario_id');
    }

    public function test_filtro_por_funcionario(): void
    {
        $a = Funcionario::factory()->create(['nome' => 'Funcionario A']);
        $b = Funcionario::factory()->create(['nome' => 'Funcionario B']);
        HoraExtra::factory()->create(['funcionario_id' => $a->id]);
        HoraExtra::factory()->create(['funcionario_id' => $b->id]);

        $this->actingAs(User::factory()->create())
            ->get(route('horas-extras.index', ['funcionario_id' => $a->id]))
            ->assertOk()
            ->assertViewHas('horasExtras', fn ($horasExtras) => $horasExtras->total() === 1
                && $horasExtras->first()->funcionario_id === $a->id);
    }

    public function test_remove_registro_de_horas_extras(): void
    {
        $registro = HoraExtra::factory()->create();

        $this->actingAs(User::factory()->create())
            ->delete(route('horas-extras.destroy', $registro))
            ->assertRedirect();

        $this->assertDatabaseMissing('horas_extras', ['id' => $registro->id]);
    }
}
