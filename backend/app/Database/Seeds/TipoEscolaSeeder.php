<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class TipoEscolaSeeder extends Seeder
{
    public function run()
    {
        $tipos = [
            ['tipo' => 'CEMEI', 'status' => 'active'],
            ['tipo' => 'EM', 'status' => 'active'],
            ['tipo' => 'UMI', 'status' => 'active'],
            ['tipo' => 'EJA', 'status' => 'active'],
            ['tipo' => 'Educação Indígena', 'status' => 'active'],
            ['tipo' => 'Educação Quilombola', 'status' => 'active'],
            ['tipo' => 'Educação Especial', 'status' => 'active'],
        ];

        foreach ($tipos as $tipo) {
            $exists = $this->db->table('tipo_escolas')->where('tipo', $tipo['tipo'])->countAllResults();
            if (!$exists) {
                $this->db->table('tipo_escolas')->insert($tipo);
            }
        }

        echo "TipoEscolaSeeder executado.\n";
    }
}
