<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddHashToCertificadosTable extends Migration
{
    public function up()
    {
        $this->forge->addColumn('certificados', [
            'hash' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'after'      => 'id',
            ],
        ]);

        $this->db->query('CREATE UNIQUE INDEX IF NOT EXISTS certificados_hash_unique ON certificados (hash)');
    }

    public function down()
    {
        $this->forge->dropColumn('certificados', 'hash');
    }
}
