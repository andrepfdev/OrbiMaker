<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class EtapaEnsinoSeeder extends Seeder
{
    public function run()
    {
        // Orbi Maker atende Educação Básica regular (EI, EF, EM).
        // Modalidades como EJA, Educação Indígena e Quilombola não se aplicam
        // a este produto e ficam de fora / inativas.
        $agora = date('Y-m-d H:i:s');
        $etapas_ensino = [
            ['etapa' => 'Educação Infantil',  'status' => 'active'],
            ['etapa' => 'Ensino Fundamental', 'status' => 'active'],
            ['etapa' => 'Ensino Médio',       'status' => 'active'],
        ];
        $inativas = ['EJA', 'Educação Indígena', 'Educação Quilombola'];

        foreach ($etapas_ensino as $etapa) {
            $exists = $this->db->table('etapa_ensino')->where('etapa', $etapa['etapa'])->countAllResults();
            if (!$exists) {
                $this->db->table('etapa_ensino')->insert($etapa + [
                    'created_at' => $agora,
                    'updated_at' => $agora,
                ]);
            }
        }

        // Garante que modalidades fora do escopo não apareçam (se existirem de um seed antigo)
        $this->db->table('etapa_ensino')
            ->whereIn('etapa', $inativas)
            ->update(['status' => 'inactive', 'updated_at' => $agora]);

        echo "EtapaEnsinoSeeder executado.\n";
    }
}
