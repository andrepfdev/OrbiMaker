<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Dados de demonstração do Orbi Maker (não roda em produção).
 * Hoje: a trilha da OrbiCity + o usuário professor de demonstração.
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

        echo "DemoOrbiSeeder: concluído.\n";
    }
}
