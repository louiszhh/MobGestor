<?php

namespace Database\Factories;

use App\Models\Cliente;
use App\Models\Projeto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Projeto>
 */
class ProjetoFactory extends Factory
{
    protected $model = Projeto::class;

    public function definition(): array
    {
        $inicio = fake()->dateTimeBetween('-3 months', 'now');

        return [
            'cliente_id' => Cliente::factory(),
            'nome' => fake()->randomElement(['Cozinha Planejada', 'Closet Casal', 'Home Office', 'Dormitório', 'Sala e Painel']),
            'tipo_imovel' => fake()->randomElement(['Apartamento', 'Casa', 'Comercial']),
            'data_inicio' => $inicio,
            'previsao_entrega' => fake()->dateTimeBetween($inicio, '+2 months'),
            'descricao' => fake()->optional()->sentence(),
            'status' => fake()->randomElement(array_keys(Projeto::STATUS)),
            'valor_orcamento' => fake()->randomFloat(2, 3000, 25000),
        ];
    }

    public function emAndamento(): static
    {
        return $this->state(fn (array $atributos) => ['status' => 'em_andamento']);
    }
}
