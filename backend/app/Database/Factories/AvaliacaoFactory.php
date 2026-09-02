<?php

namespace App\Database\Factories;

use App\Models\AvaliacaoModel;

class AvaliacaoFactory extends BaseFactory
{
    protected string $model = AvaliacaoModel::class;

    protected function definition(): array
    {
        $faker = $this->faker();

        return [
            'missao_id'      => null,
            'titulo'         => 'Avaliação — ' . $faker->words(3, true),
            'descricao'      => 'Avaliação de fixação do conteúdo desta missão.',
            'nota_minima'    => 6.0,
            'tentativas_max' => 2,
            'tipo'           => 'quiz',
        ];
    }
}
