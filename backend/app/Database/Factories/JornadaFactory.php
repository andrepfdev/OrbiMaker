<?php

namespace App\Database\Factories;

use App\Models\JornadaModel;

class JornadaFactory extends BaseFactory
{
    protected string $model = JornadaModel::class;

    protected function definition(): array
    {
        $faker  = $this->faker();
        $titulo = 'Jornada de ' . $faker->words(2, true);
        $slug   = strtolower(trim(preg_replace('/[^a-z0-9]+/', '-', $titulo), '-')) . '-' . $faker->unique()->numberBetween(1000, 9999);

        return [
            'titulo'               => $titulo,
            'descricao'            => $faker->paragraph(3),
            'area_conhecimento_id' => null,
            'etapa_ensino_id'      => null,
            'criado_por'           => null,
            'slug'                 => $slug,
            'area_color'           => $faker->randomElement(['blue', 'green', 'purple', 'orange', 'pink']),
            'publicada'            => true,
            'restrita'             => false,
            'duracao'              => $faker->numberBetween(1, 8) . 'h ' . $faker->numberBetween(0, 59) . 'min',
            'capa_url'             => null,
        ];
    }
}
