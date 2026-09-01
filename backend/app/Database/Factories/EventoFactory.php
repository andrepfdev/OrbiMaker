<?php

namespace App\Database\Factories;

use App\Models\EventoModel;

class EventoFactory extends BaseFactory
{
    protected string $model = EventoModel::class;

    protected function definition(): array
    {
        $faker  = $this->faker();
        $inicio = $faker->dateTimeBetween('+5 days', '+90 days');
        $fim    = (clone $inicio)->modify('+' . $faker->numberBetween(2, 8) . ' hours');

        return [
            'titulo'        => $faker->sentence(4),
            'capa_url'      => null,
            'descricao'     => $faker->paragraph(3),
            'local'         => $faker->address(),
            'modalidade'    => $faker->randomElement(['presencial', 'online', 'hibrido']),
            'data_inicio'   => $inicio->format('Y-m-d H:i:s'),
            'data_fim'      => $fim->format('Y-m-d H:i:s'),
            'vagas'         => $faker->numberBetween(20, 300),
            'carga_horaria' => $faker->numberBetween(2, 16),
            'status'        => 'publicado',
            'criado_por'    => null,
            'certificado'   => true,
        ];
    }
}
