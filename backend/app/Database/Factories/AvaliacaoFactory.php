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
            'modulo_id'      => null,
            'titulo'         => 'Avaliação — ' . $faker->words(3, true),
            'descricao'      => 'Avaliação de fixação do conteúdo deste módulo.',
            'nota_minima'    => 6.0,
            'tentativas_max' => 2,
            'tipo'           => 'quiz',
        ];
    }
}
