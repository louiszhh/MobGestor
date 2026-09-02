<?php

namespace Database\Factories;

use App\Models\ItemChecklist;
use App\Models\Projeto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ItemChecklist>
 */
class ItemChecklistFactory extends Factory
{
    protected $model = ItemChecklist::class;

    public function definition(): array
    {
        return [
            'projeto_id' => Projeto::factory(),
            'ambiente_id' => null,
            'material_id' => null,
            'descricao' => fake()->randomElement(['Corte das chapas', 'Fita de borda', 'Furação das peças', 'Montagem dos módulos']),
            'quantidade_total' => fake()->numberBetween(1, 20),
            'quantidade_concluida' => 0,
            'status' => 'pendente',
        ];
    }
}
