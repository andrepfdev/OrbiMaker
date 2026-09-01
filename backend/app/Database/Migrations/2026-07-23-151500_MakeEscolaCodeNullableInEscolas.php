<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class MakeEscolaCodeNullableInEscolas extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('escolas', [
            'escola_code' => [
                'type'       => 'VARCHAR',
                'constraint' => '50',
                'null'       => true,
            ],
        ]);
    }

    public function down()
    {
        $this->db->query("UPDATE escolas SET escola_code = '' WHERE escola_code IS NULL");

        $this->forge->modifyColumn('escolas', [
            'escola_code' => [
                'type'       => 'VARCHAR',
                'constraint' => '50',
                'null'       => false,
            ],
        ]);
    }
}
