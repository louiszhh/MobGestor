<?php

namespace Tests\Feature;

use App\Models\Cliente;
use App\Models\Funcionario;
use App\Models\Material;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

// Reforco de validacao: negativos, tetos, casas decimais, tamanho de texto,
// tipos errados e saida escapada (XSS), em todos os modulos com formulario.
class ValidacaoEntradasTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        return User::factory()->create(['perfil' => 'administrador']);
    }

    private function dadosMaterial(array $alteracoes = []): array
    {
        return array_merge([
            'nome' => 'MDF Branco',
            'categoria' => 'Chapas',
            'especificacao' => '18mm',
            'unidade' => 'un',
            'estoque_atual' => 10,
            'estoque_minimo' => 2,
            'custo_unitario' => 189.90,
            'localizacao' => 'Depósito A',
        ], $alteracoes);
    }

    private function dadosProjeto(array $alteracoes = []): array
    {
        return array_merge([
            'cliente_id' => Cliente::factory()->create()->id,
            'nome' => 'Cozinha planejada',
            'tipo_imovel' => Projeto::TIPOS_IMOVEL[0],
            'status' => 'orcamento',
            'data_inicio' => '2026-10-01',
            'previsao_entrega' => '2026-11-01',
            'valor_orcamento' => 15000,
        ], $alteracoes);
    }

    public function test_material_valido_e_aceito(): void
    {
        $this->actingAs($this->admin())
            ->post(route('materiais.store'), $this->dadosMaterial())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('materiais', ['nome' => 'MDF Branco']);
    }

    public function test_material_rejeita_valores_invalidos(): void
    {
        $casos = [
            'custo_unitario' => [-1, 10000000, 10.555],
            'estoque_atual' => [-1, 1000000],
            'estoque_minimo' => [-5, 1000000],
            'nome' => [str_repeat('a', 256), ''],
            'especificacao' => [str_repeat('a', 256)],
            'localizacao' => [str_repeat('a', 256)],
            'codigo' => [str_repeat('1', 256)],
            'categoria' => ['Inexistente', ['Chapas']],
            'unidade' => ['kg', ['un']],
        ];

        $usuario = $this->admin();

        foreach ($casos as $campo => $valores) {
            foreach ($valores as $valor) {
                $this->actingAs($usuario)
                    ->post(route('materiais.store'), $this->dadosMaterial([$campo => $valor]))
                    ->assertSessionHasErrors($campo);
            }
        }

        $this->assertDatabaseCount('materiais', 0);
    }

    public function test_quantidade_em_metro_aceita_ate_tres_casas_decimais(): void
    {
        $usuario = $this->admin();

        $this->actingAs($usuario)
            ->post(route('materiais.store'), $this->dadosMaterial([
                'nome' => 'Fita PVC', 'categoria' => 'Fita de Borda', 'unidade' => 'm', 'estoque_atual' => 22.5,
            ]))
            ->assertSessionHasNoErrors();

        $this->actingAs($usuario)
            ->post(route('materiais.store'), $this->dadosMaterial([
                'nome' => 'Fita ABS', 'categoria' => 'Fita de Borda', 'unidade' => 'm', 'estoque_atual' => 22.1234,
            ]))
            ->assertSessionHasErrors(['estoque_atual' => 'O campo estoque atual deve ter no máximo 3 casas decimais.']);
    }

    public function test_entrada_e_saida_rejeitam_material_nao_numerico_sem_erro_500(): void
    {
        $usuario = $this->admin();

        foreach (['materiais.entrada.store', 'materiais.saida.store'] as $rota) {
            $this->actingAs($usuario)
                ->post(route($rota), ['material_id' => 'abc', 'quantidade' => 1])
                ->assertSessionHasErrors('material_id');
        }
    }

    public function test_saida_rejeita_quantidade_acima_do_teto(): void
    {
        $material = Material::factory()->create(['unidade' => 'un', 'estoque_atual' => 10]);

        $this->actingAs($this->admin())
            ->post(route('materiais.saida.store'), ['material_id' => $material->id, 'quantidade' => 1000000])
            ->assertSessionHasErrors('quantidade');

        $this->assertSame(10.0, (float) $material->fresh()->estoque_atual);
    }

    public function test_cliente_rejeita_textos_longos_e_email_invalido(): void
    {
        $usuario = $this->admin();
        $base = ['nome' => 'Maria', 'tipo' => array_key_first(Cliente::TIPOS)];

        $casos = [
            'nome' => str_repeat('a', 256),
            'telefone' => str_repeat('9', 31),
            'email' => 'nao-e-email',
            'cidade' => str_repeat('a', 256),
        ];

        foreach ($casos as $campo => $valor) {
            $this->actingAs($usuario)
                ->post(route('clientes.store'), array_merge($base, [$campo => $valor]))
                ->assertSessionHasErrors($campo);
        }

        $this->assertDatabaseCount('clientes', 0);
    }

    public function test_projeto_valido_e_aceito(): void
    {
        $this->actingAs($this->admin())
            ->post(route('projetos.store'), $this->dadosProjeto())
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('projetos', ['nome' => 'Cozinha planejada']);
    }

    public function test_projeto_rejeita_valores_invalidos(): void
    {
        $casos = [
            'valor_orcamento' => [-1, 100000000, 10.123],
            'data_inicio' => ['1999-12-31', '2101-01-01', 'ontem'],
            'cliente_id' => ['abc', 999999],
            'descricao' => [str_repeat('a', 1001)],
            'status' => ['inexistente'],
        ];

        $usuario = $this->admin();

        foreach ($casos as $campo => $valores) {
            foreach ($valores as $valor) {
                $this->actingAs($usuario)
                    ->post(route('projetos.store'), $this->dadosProjeto([$campo => $valor]))
                    ->assertSessionHasErrors($campo);
            }
        }

        $this->assertDatabaseCount('projetos', 0);
    }

    public function test_vinculo_de_material_rejeita_quantidade_e_dimensoes_absurdas(): void
    {
        $projeto = Projeto::factory()->create();
        $material = Material::factory()->create(['unidade' => 'm', 'estoque_atual' => 100]);
        $usuario = $this->admin();

        $casos = [
            ['quantidade_prevista' => 1000000],
            ['quantidade_prevista' => -1],
            ['fita_comprimento' => 11, 'fita_largura' => 0.5],
            ['fita_comprimento' => 1, 'fita_largura' => 0.5, 'fita_pecas' => 10000],
        ];

        foreach ($casos as $dados) {
            $this->actingAs($usuario)
                ->post(route('projetos.materiais.store', $projeto), ['material_id' => $material->id, ...$dados])
                ->assertSessionHasErrors();
        }

        $this->assertDatabaseCount('projeto_material', 0);
    }

    public function test_funcionario_rejeita_url_de_foto_longa_ou_fora_de_http(): void
    {
        $usuario = $this->admin();
        $base = ['nome' => 'João', 'funcao' => 'Montador'];

        // Antes aceitava ate 500 caracteres e estourava a coluna varchar(255).
        $urlLonga = 'https://exemplo.com/'.str_repeat('a', 250).'.jpg';

        foreach ([$urlLonga, 'javascript:alert(1)', 'ftp://exemplo.com/foto.jpg'] as $url) {
            $this->actingAs($usuario)
                ->post(route('funcionarios.store'), array_merge($base, ['foto_url' => $url]))
                ->assertSessionHasErrors('foto_url');
        }

        $this->actingAs($usuario)
            ->post(route('funcionarios.store'), array_merge($base, ['foto_url' => 'https://exemplo.com/foto.jpg']))
            ->assertSessionHasNoErrors();
    }

    public function test_custos_rejeitam_valores_invalidos(): void
    {
        $projeto = Projeto::factory()->create();
        $funcionario = Funcionario::factory()->create();
        $usuario = $this->admin();

        foreach ([-1, 10000000, 1.999] as $valor) {
            $this->actingAs($usuario)
                ->post(route('projetos.despesas.store', $projeto), ['tipo' => 'frete', 'valor' => $valor])
                ->assertSessionHasErrors('valor');
        }

        foreach ([['quantidade_horas' => 2.125], ['data' => '1990-01-01'], ['funcionario_id' => 'abc']] as $alteracao) {
            $this->actingAs($usuario)
                ->post(route('projetos.horas.store', $projeto), array_merge([
                    'funcionario_id' => $funcionario->id,
                    'data' => '2026-10-10',
                    'quantidade_horas' => 4,
                ], $alteracao))
                ->assertSessionHasErrors(array_key_first($alteracao));
        }

        $this->assertDatabaseCount('despesas', 0);
        $this->assertDatabaseCount('horas_trabalhadas', 0);
    }

    public function test_horas_extras_rejeitam_data_fora_da_janela(): void
    {
        $funcionario = Funcionario::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('horas-extras.store'), [
                'funcionario_id' => $funcionario->id,
                'data' => '2200-01-01',
                'quantidade_horas' => 2,
            ])
            ->assertSessionHasErrors('data');
    }

    public function test_valor_da_hora_rejeita_negativo_e_teto(): void
    {
        $usuario = $this->admin();

        foreach ([-1, 10000, 50.123] as $valor) {
            $this->actingAs($usuario)
                ->put(route('configuracoes.update'), ['valor_hora' => $valor])
                ->assertSessionHasErrors('valor_hora');
        }
    }

    public function test_checklist_rejeita_quantidade_acima_do_teto(): void
    {
        $projeto = Projeto::factory()->create();

        $this->actingAs($this->admin())
            ->post(route('producao.itens.store', $projeto), [
                'descricao' => 'Montar armário',
                'quantidade_total' => 1000000,
            ])
            ->assertSessionHasErrors('quantidade_total');
    }

    public function test_cadastro_de_usuario_rejeita_senha_longa_demais(): void
    {
        $senha = str_repeat('a', 256);

        $this->post(route('register'), [
            'name' => 'Teste',
            'email' => 'teste@exemplo.com',
            'password' => $senha,
            'password_confirmation' => $senha,
        ])->assertSessionHasErrors('password');
    }

    public function test_filtros_de_listagem_com_tipo_errado_nao_geram_erro_500(): void
    {
        $usuario = $this->admin();

        foreach (['materiais.index', 'clientes.index', 'projetos.index', 'funcionarios.index'] as $rota) {
            $this->actingAs($usuario)
                ->get(route($rota).'?busca[]=x')
                ->assertRedirect();
        }

        $this->actingAs($usuario)->get(route('materiais.movimentacoes.index').'?material_id=abc')->assertRedirect();
        $this->actingAs($usuario)->get(route('horas-extras.index').'?funcionario_id=abc')->assertRedirect();
    }

    public function test_id_nao_numerico_na_url_retorna_404(): void
    {
        $usuario = $this->admin();

        $this->actingAs($usuario)->get('/projetos/abc')->assertNotFound();
        $this->actingAs($usuario)->get('/materiais/abc/edit')->assertNotFound();
        $this->actingAs($usuario)->get('/clientes/abc/edit')->assertNotFound();
    }

    public function test_nome_com_html_e_exibido_escapado(): void
    {
        Material::factory()->create(['nome' => '<script>alert(1)</script>']);

        $this->actingAs($this->admin())
            ->get(route('materiais.index'))
            ->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }
}
