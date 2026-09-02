<?php

namespace Database\Seeders;

use App\Models\Ambiente;
use App\Models\ApontamentoHora;
use App\Models\CalculoFita;
use App\Models\Cliente;
use App\Models\Configuracao;
use App\Models\DespesaProjeto;
use App\Models\Funcionario;
use App\Models\ItemChecklist;
use App\Models\Material;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Dados de demonstracao para a apresentacao de 75%. Popula todos os modulos
// com um cenario coerente. Rodar com: sail artisan db:seed --class=DemoSeeder
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        Configuracao::definir('valor_hora', '55.00');

        $admin = User::updateOrCreate(
            ['email' => 'admin@mobgestor.test'],
            ['name' => 'Fernando', 'password' => Hash::make('password'), 'perfil' => 'administrador'],
        );

        // Materiais (um por categoria, com situacoes variadas de estoque).
        $materiais = collect([
            ['nome' => 'Chapa MDF 18mm Branco', 'categoria' => 'Chapas', 'especificacao' => '2750x1850', 'unidade' => 'un', 'estoque_atual' => 23, 'estoque_minimo' => 10, 'custo_unitario' => 215.00, 'localizacao' => 'Depósito A'],
            ['nome' => 'Corrediça Telescópica 450mm', 'categoria' => 'Ferragens', 'especificacao' => '450mm', 'unidade' => 'par', 'estoque_atual' => 6, 'estoque_minimo' => 25, 'custo_unitario' => 23.50, 'localizacao' => 'Depósito B'],
            ['nome' => 'Dobradiça Soft Close 35mm', 'categoria' => 'Ferragens', 'especificacao' => 'Reta', 'unidade' => 'un', 'estoque_atual' => 120, 'estoque_minimo' => 40, 'custo_unitario' => 11.90, 'localizacao' => 'Depósito B'],
            ['nome' => 'Parafuso 3,5x16mm', 'categoria' => 'Parafusos', 'especificacao' => '3,5x16mm', 'unidade' => 'un', 'estoque_atual' => 0, 'estoque_minimo' => 500, 'custo_unitario' => 0.05, 'localizacao' => 'Depósito A'],
            ['nome' => 'Fita de Borda Carvalho 22mm', 'categoria' => 'Fita de Borda', 'especificacao' => '22mm', 'unidade' => 'm', 'estoque_atual' => 18, 'estoque_minimo' => 30, 'custo_unitario' => 2.80, 'localizacao' => 'Depósito A'],
            ['nome' => 'Cola de Contato 195g', 'categoria' => 'Acabamentos', 'especificacao' => '195g', 'unidade' => 'un', 'estoque_atual' => 9, 'estoque_minimo' => 10, 'custo_unitario' => 18.90, 'localizacao' => 'Depósito C'],
            ['nome' => 'Puxador Alumínio 192mm', 'categoria' => 'Puxadores', 'especificacao' => '192mm', 'unidade' => 'un', 'estoque_atual' => 45, 'estoque_minimo' => 15, 'custo_unitario' => 8.90, 'localizacao' => 'Depósito A'],
            ['nome' => 'Fita LED 12V 5m', 'categoria' => 'LEDs', 'especificacao' => '5m', 'unidade' => 'un', 'estoque_atual' => 12, 'estoque_minimo' => 5, 'custo_unitario' => 39.90, 'localizacao' => 'Depósito C'],
            ['nome' => 'Perfil de Alumínio para Porta 2,10m', 'categoria' => 'Perfis para Portas', 'especificacao' => '2100mm', 'unidade' => 'un', 'estoque_atual' => 8, 'estoque_minimo' => 6, 'custo_unitario' => 74.00, 'localizacao' => 'Depósito B'],
        ])->map(fn ($dados) => Material::create($dados));

        // Clientes.
        $clientes = Cliente::factory()->count(6)->sequence(
            ['nome' => 'João Silva', 'tipo' => 'residencial', 'cidade' => 'São Paulo - SP'],
            ['nome' => 'Maria Oliveira', 'tipo' => 'residencial', 'cidade' => 'Guarulhos - SP'],
            ['nome' => 'Comercial Prime', 'tipo' => 'comercial', 'cidade' => 'São Paulo - SP'],
            ['nome' => 'Carlos Pereira', 'tipo' => 'residencial', 'cidade' => 'Santos - SP'],
            ['nome' => 'Fernanda Lima', 'tipo' => 'residencial', 'cidade' => 'Osasco - SP'],
            ['nome' => 'Escritório Nova Era', 'tipo' => 'comercial', 'cidade' => 'São Paulo - SP'],
        )->create();

        // Funcionarios.
        $funcionarios = Funcionario::factory()->count(4)->sequence(
            ['nome' => 'Lucas Almeida', 'funcao' => 'Marceneiro'],
            ['nome' => 'Gabriel Santos', 'funcao' => 'Marceneiro'],
            ['nome' => 'José Henrique', 'funcao' => 'Montador'],
            ['nome' => 'Paulo Roberto', 'funcao' => 'Auxiliar'],
        )->create();

        $statuses = ['em_andamento', 'em_andamento', 'orcamento', 'planejamento', 'concluido', 'orcamento'];

        foreach ($clientes as $indice => $cliente) {
            $projeto = Projeto::factory()->create([
                'cliente_id' => $cliente->id,
                'nome' => ['Cozinha Planejada', 'Closet Casal', 'Recepção', 'Dormitório', 'Home Office', 'Sala de Reunião'][$indice],
                'tipo_imovel' => $cliente->tipo === 'comercial' ? 'Comercial' : 'Apartamento',
                'data_inicio' => now()->subMonths(5 - $indice)->startOfMonth()->addDays(3),
                'previsao_entrega' => now()->subMonths(4 - $indice)->startOfMonth()->addDays(10),
                'status' => $statuses[$indice],
                'valor_orcamento' => [8500, 6200, 15000, 4800, 9300, 22000][$indice],
            ]);

            Ambiente::factory()->count(rand(2, 4))->create(['projeto_id' => $projeto->id]);

            foreach ($materiais->random(rand(3, 5)) as $material) {
                $prevista = rand(4, 30);
                $disponivel = max(0, $material->quantidadeDisponivel());
                $reservada = min($prevista, $disponivel);
                $projeto->materiais()->attach($material->id, [
                    'quantidade_prevista' => $prevista,
                    'quantidade_reservada' => $reservada,
                ]);
                $material->increment('quantidade_reservada', $reservada);
            }

            foreach ($funcionarios->random(2) as $funcionario) {
                ApontamentoHora::factory()->create([
                    'funcionario_id' => $funcionario->id,
                    'projeto_id' => $projeto->id,
                    'tipo' => 'projeto',
                    'quantidade_horas' => rand(8, 40),
                    'data' => now()->subDays(rand(1, 25)),
                ]);
            }

            DespesaProjeto::factory()->count(rand(1, 3))->create(['projeto_id' => $projeto->id]);

            CalculoFita::factory()->count(rand(1, 2))->create(['projeto_id' => $projeto->id]);

            $ambientes = $projeto->ambientes;
            foreach (['Corte das chapas', 'Fita de borda', 'Furação das peças', 'Montagem dos módulos', 'Instalação'] as $i => $descricao) {
                $total = rand(4, 20);
                $concluida = $i < 2 ? $total : ($i === 2 ? rand(1, $total - 1) : 0);
                ItemChecklist::create([
                    'projeto_id' => $projeto->id,
                    'ambiente_id' => $ambientes->random()->id ?? null,
                    'material_id' => null,
                    'descricao' => $descricao,
                    'quantidade_total' => $total,
                    'quantidade_concluida' => $concluida,
                    'status' => $concluida >= $total ? 'concluido' : ($concluida > 0 ? 'em_andamento' : 'pendente'),
                    'confirmado_por' => $concluida >= $total ? $admin->id : null,
                    'confirmado_em' => $concluida >= $total ? now()->subDays(rand(1, 10)) : null,
                ]);
            }
        }

        // Algumas horas extras avulsas.
        foreach ($funcionarios as $funcionario) {
            ApontamentoHora::factory()->create([
                'funcionario_id' => $funcionario->id,
                'projeto_id' => null,
                'tipo' => 'extra',
                'quantidade_horas' => rand(2, 10),
                'data' => now()->subDays(rand(1, 20)),
            ]);
        }
    }
}
