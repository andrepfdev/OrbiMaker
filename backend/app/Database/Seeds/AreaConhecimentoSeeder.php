<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class AreaConhecimentoSeeder extends Seeder
{
    public function run()
    {
        $areas_conhecimentos = [
            ['area' => 'Matemática',  'cor' => 'blue',   'status' => 'active'],
            ['area' => 'Ciências',    'cor' => 'teal',   'status' => 'active'],
            ['area' => 'Linguagens',  'cor' => 'green',  'status' => 'active'],
            ['area' => 'História',    'cor' => 'amber',  'status' => 'active'],
            ['area' => 'Gestão',      'cor' => 'purple', 'status' => 'active'],
            ['area' => 'Computação',  'cor' => 'violet', 'status' => 'active'],
            ['area' => 'Artes',       'cor' => 'pink',   'status' => 'active'],
            ['area' => 'Eletrônica',  'cor' => 'amber',  'status' => 'active'],
            ['area' => 'Robótica',    'cor' => 'red',    'status' => 'active'],
            ['area' => 'Programação em Blocos', 'cor' => 'teal', 'status' => 'active'],
        ];

        $now = date('Y-m-d H:i:s');
        foreach ($areas_conhecimentos as $area) {
            $exists = $this->db->table('area_conhecimento')->where('area', $area['area'])->countAllResults();
            if (!$exists) {
                $this->db->table('area_conhecimento')->insert([
                    ...$area,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        echo "AreaConhecimentoSeeder executado.\n";
    }
}
