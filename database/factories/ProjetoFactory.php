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
        return [
            'cliente_id' => Cliente::factory(),
            'nome' => fake()->randomElement(['Cozinha Planejada', 'Dormitório Casal', 'Home Office', 'Closet']),
            'tipo_imovel' => fake()->randomElement(Projeto::TIPOS_IMOVEL),
            'status' => fake()->randomElement(array_keys(Projeto::STATUS)),
            'data_inicio' => fake()->optional()->dateTimeBetween('-2 months', 'now'),
            'previsao_entrega' => fake()->optional()->dateTimeBetween('now', '+3 months'),
            'descricao' => fake()->optional()->sentence(),
            'valor_orcamento' => fake()->optional()->randomFloat(2, 2000, 30000),
        ];
    }

    public function doCliente(Cliente $cliente): static
    {
        return $this->state(fn (array $atributos) => ['cliente_id' => $cliente->id]);
    }

    public function comStatus(string $status): static
    {
        return $this->state(fn (array $atributos) => ['status' => $status]);
    }
}
