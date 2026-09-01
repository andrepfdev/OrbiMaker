<?php

namespace App\Database\Factories;

use App\Models\QuestaoModel;

class QuestaoFactory extends BaseFactory
{
    protected string $model = QuestaoModel::class;

    protected function definition(): array
    {
        $faker = $this->faker();

        return [
            'avaliacao_id'   => null,
            'enunciado'      => $faker->sentence(12) . '?',
            'tipo'           => 'multipla_escolha',
            'ordem_exibicao' => 1,
        ];
    }
}
