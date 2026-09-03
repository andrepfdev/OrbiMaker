<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Dados de demonstração do Orbi Maker (não roda em produção).
 *  - usuário professor (aluno) de demonstração
 *  - OrbiCity · Parte 1 — Energia e iluminação (OrbiCitySeeder)
 *  - OrbiCity Partes 2 e 3 + OrbiFarm Parte 1 (OrbiJornadasExtraSeeder)
 *  - Fundamentos de Eletrônica e de Programação, sem região (FundamentosSeeder)
 *  - usuário formador de demonstração + autoria das jornadas (FormadorDemoSeeder)
 *
 * Uso: php spark db:seed DemoOrbiSeeder
 */
class DemoOrbiSeeder extends Seeder
{
    public function run()
    {
        if (ENVIRONMENT === 'production') {
            throw new \RuntimeException('DemoOrbiSeeder não pode ser executado em produção.');
        }

        $this->call('OrbiCitySeeder');
        $this->call('OrbiJornadasExtraSeeder');
        $this->call('FundamentosSeeder');
        $this->call('FundamentosScratchSeeder');
        $this->call('FormadorDemoSeeder');
        $this->call('DemoAlunosSeeder');
        // Backfill do tenant depois que os usuários demo existem.
        $this->call('MunicipioSeeder');

        echo "DemoOrbiSeeder: concluído.\n";
    }
}
