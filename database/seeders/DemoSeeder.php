<?php

namespace Database\Seeders;

use App\Models\Ambiente;
use App\Models\Cliente;
use App\Models\Configuracao;
use App\Models\Despesa;
use App\Models\Funcionario;
use App\Models\HoraExtra;
use App\Models\HoraTrabalhada;
use App\Models\ItemChecklist;
use App\Models\Material;
use App\Models\MovimentacaoEstoque;
use App\Models\Projeto;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

// Cenário de demonstração para a apresentação. Popula todos os módulos com dados
// coerentes para o dashboard e os relatórios não ficarem vazios. Rodar num banco
// limpo com: sail artisan migrate:fresh --seed --seeder=DemoSeeder
// ou: sail artisan db:seed --class=DemoSeeder
class DemoSeeder extends Seeder
{
    public function run(): void
    {
        Configuracao::definir('valor_hora', '55.00');

        $admin = User::updateOrCreate(
            ['email' => 'admin@mobgestor.test'],
            ['name' => 'Fernando', 'password' => Hash::make('password'), 'perfil' => 'administrador'],
        );

        // Materiais: um por categoria, com situações variadas de estoque.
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
        ])->map(fn (array $dados) => Material::create($dados));

        // Movimentações de estoque: entradas do mês (alimentam o custo do mês) e
        // saídas (alimentam o top de materiais mais utilizados nos relatórios).
        foreach ($materiais as $material) {
            MovimentacaoEstoque::create([
                'material_id' => $material->id,
                'tipo' => MovimentacaoEstoque::TIPO_ENTRADA,
                'quantidade' => rand(10, 60),
                'usuario_id' => $admin->id,
            ]);
        }

        foreach ($materiais->random(6) as $material) {
            foreach (range(1, rand(1, 3)) as $ignorado) {
                MovimentacaoEstoque::create([
                    'material_id' => $material->id,
                    'tipo' => MovimentacaoEstoque::TIPO_SAIDA,
                    'quantidade' => rand(3, 25),
                    'usuario_id' => $admin->id,
                ]);
            }
        }

        $clientes = Cliente::factory()->count(6)->sequence(
            ['nome' => 'João Silva', 'tipo' => 'residencial', 'cidade' => 'São Paulo - SP'],
            ['nome' => 'Maria Oliveira', 'tipo' => 'residencial', 'cidade' => 'Guarulhos - SP'],
            ['nome' => 'Comercial Prime', 'tipo' => 'comercial', 'cidade' => 'São Paulo - SP'],
            ['nome' => 'Carlos Pereira', 'tipo' => 'residencial', 'cidade' => 'Santos - SP'],
            ['nome' => 'Fernanda Lima', 'tipo' => 'residencial', 'cidade' => 'Osasco - SP'],
            ['nome' => 'Escritório Nova Era', 'tipo' => 'comercial', 'cidade' => 'São Paulo - SP'],
        )->create();

        // Um funcionário fica vinculado ao usuário admin (habilita RF28, RF29 e a
        // confirmação de checklist, RF33).
        $funcionarios = Funcionario::factory()->count(4)->sequence(
            ['nome' => 'Lucas Almeida', 'funcao' => 'Marceneiro', 'user_id' => $admin->id],
            ['nome' => 'Gabriel Santos', 'funcao' => 'Marceneiro'],
            ['nome' => 'José Henrique', 'funcao' => 'Montador'],
            ['nome' => 'Paulo Roberto', 'funcao' => 'Auxiliar'],
        )->create();

        $nomes = ['Cozinha Planejada', 'Closet Casal', 'Recepção', 'Dormitório', 'Home Office', 'Sala de Reunião'];
        $statuses = ['producao', 'montagem', 'orcamento', 'orcamento', 'concluido', 'concluido'];
        $orcamentos = [8500, 6200, 15000, 4800, 9300, 22000];

        foreach ($clientes as $indice => $cliente) {
            $concluido = $statuses[$indice] === 'concluido';

            $projeto = Projeto::factory()->create([
                'cliente_id' => $cliente->id,
                'nome' => $nomes[$indice],
                'tipo_imovel' => $cliente->tipo === 'comercial' ? 'Comercial' : 'Apartamento',
                'status' => $statuses[$indice],
                'data_inicio' => now()->subMonths(5 - $indice)->startOfMonth()->addDays(3),
                'previsao_entrega' => now()->subMonths(4 - $indice)->startOfMonth()->addDays(10),
                'valor_orcamento' => $orcamentos[$indice],
                // Espalha as conclusões pelos últimos meses para o gráfico de faturamento.
                'concluido_em' => $concluido ? now()->subMonths($indice)->startOfMonth()->addDays(12) : null,
            ]);

            $ambientes = Ambiente::factory()->count(rand(2, 4))->create(['projeto_id' => $projeto->id]);

            foreach ($materiais->random(rand(3, 5)) as $material) {
                $prevista = rand(4, 30);
                $disponivel = max(0, $material->quantidadeDisponivelParaReserva($projeto->id));
                $projeto->materiais()->attach($material->id, [
                    'quantidade_prevista' => $prevista,
                    'quantidade_reservada' => min($prevista, $disponivel),
                ]);
            }

            foreach ($funcionarios->random(2) as $funcionario) {
                HoraTrabalhada::factory()->create([
                    'funcionario_id' => $funcionario->id,
                    'projeto_id' => $projeto->id,
                    'quantidade_horas' => rand(8, 40),
                    'data' => now()->subDays(rand(1, 25)),
                ]);
            }

            foreach (range(1, rand(1, 3)) as $ignorado) {
                Despesa::factory()->create([
                    'projeto_id' => $projeto->id,
                    'tipo' => collect(array_keys(Despesa::TIPOS))->random(),
                    'valor' => rand(80, 900),
                ]);
            }

            foreach (['Corte das chapas', 'Fita de borda', 'Furação das peças', 'Montagem dos módulos', 'Instalação'] as $i => $descricao) {
                $total = rand(4, 20);
                $feita = $i < 2 ? $total : ($i === 2 ? rand(1, $total - 1) : 0);
                ItemChecklist::create([
                    'projeto_id' => $projeto->id,
                    'ambiente_id' => $ambientes->random()->id,
                    'material_id' => null,
                    'descricao' => $descricao,
                    'quantidade_total' => $total,
                    'quantidade_concluida' => $feita,
                    'status' => $feita >= $total ? 'concluido' : ($feita > 0 ? 'em_andamento' : 'pendente'),
                    'responsavel_id' => $feita > 0 ? $funcionarios->random()->id : null,
                    'confirmado_em' => $feita > 0 ? now()->subDays(rand(1, 10)) : null,
                ]);
            }
        }

        // Horas extras avulsas (folha, sem projeto).
        foreach ($funcionarios as $funcionario) {
            $horas = rand(2, 10);
            HoraExtra::create([
                'funcionario_id' => $funcionario->id,
                'data' => now()->subDays(rand(1, 20)),
                'quantidade_horas' => $horas,
                'valor_calculado' => HoraExtra::calcularValor($horas),
            ]);
        }
    }
}
