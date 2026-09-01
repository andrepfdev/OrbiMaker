<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class EtapaEnsinoSeeder extends Seeder
{
    public function run()
    {
        $etapas_ensino = [
            [
                'etapa' => 'Educação Infantil',
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'etapa' => 'Ensino Fundamental',
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'etapa' => 'Ensino Médio',
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'etapa' => 'EJA',
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'etapa' => 'Educação Indígena',
                'status' => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
            [
                'etapa' => 'Educação Quilombola',
                'status' => 'inactive',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]

        ];

        foreach ($etapas_ensino as $etapa) {
            $exists = $this->db->table('etapa_ensino')->where('etapa', $etapa['etapa'])->countAllResults();
            if (!$exists) {
                $this->db->table('etapa_ensino')->insert($etapa);
            }
        }

        echo "EtapaEnsinoSeeder executado.\n";
    }
}
