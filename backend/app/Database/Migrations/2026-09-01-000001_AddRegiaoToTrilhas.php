<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Vincula uma trilha a uma região do planeta Orbis (OrbiCity, OrbiWater, …).
 * Aditivo e reversível — o schema ainda está em evolução.
 */
class AddRegiaoToTrilhas extends Migration
{
    public function up()
    {
        $this->forge->addColumn('trilhas', [
            'regiao' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
                'after'      => 'etapa_ensino_id',
            ],
        ]);

        $table = $this->db->prefixTable('trilhas');
        $this->db->query("CREATE INDEX IF NOT EXISTS idx_trilhas_regiao ON {$table}(regiao)");
    }

    public function down()
    {
        $this->forge->dropColumn('trilhas', 'regiao');
    }
}
