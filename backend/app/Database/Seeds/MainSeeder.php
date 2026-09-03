<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MainSeeder extends Seeder
{
    /**
     * Popula apenas dados reais/bootstrap necessários em qualquer ambiente
     * (produção inclusive). Dados fake de demonstração ficam em DemoDataSeeder.
     */
    public function run()
    {
        $this->call('RoleSeeder');
        $this->call('AdminSeeder');
        $this->call('TipoEscolaSeeder');
        $this->call('AreaConhecimentoSeeder');
        $this->call('EtapaEnsinoSeeder');
        $this->call('BnccHabilidadesSeeder');
        $this->call('MunicipioSeeder');

        // Os seeders acima inserem via Query Builder direto (sem passar pelo Model),
        // então não disparam o beforeInsert que gera o hash. Preenche aqui.
        $this->call('HashSeeder');
    }
}
