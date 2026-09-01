<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class MakeInepCodeNullableInEscolas extends Migration
{
    public function up()
    {
        $this->forge->modifyColumn('escolas', [
            'inep_code' => [
                'type'       => 'VARCHAR',
                'constraint' => '50',
                'null'       => true,
            ],
        ]);
    }

    public function down()
    {
        $this->db->query("UPDATE escolas SET inep_code = '' WHERE inep_code IS NULL");

        $this->forge->modifyColumn('escolas', [
            'inep_code' => [
                'type'       => 'VARCHAR',
                'constraint' => '50',
                'null'       => false,
            ],
        ]);
    }
}
