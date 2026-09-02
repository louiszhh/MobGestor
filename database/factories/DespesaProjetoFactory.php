<?php

namespace Database\Factories;

use App\Models\DespesaProjeto;
use App\Models\Projeto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DespesaProjeto>
 */
class DespesaProjetoFactory extends Factory
{
    protected $model = DespesaProjeto::class;

    public function definition(): array
    {
        return [
            'projeto_id' => Projeto::factory(),
            'tipo' => fake()->randomElement(array_keys(DespesaProjeto::TIPOS)),
            'descricao' => fake()->randomElement(['Transporte de materiais', 'Combustível da entrega', 'Diária de viagem', 'Material de consumo']),
            'valor' => fake()->randomFloat(2, 30, 800),
            'data' => fake()->dateTimeBetween('-1 month', 'now'),
        ];
    }
}
