<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEtapaEnsinoIdToEscolas extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('etapa_ensino_id', 'escolas')) {
            $this->forge->addColumn('escolas', [
                'etapa_ensino_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'tipo_id'],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('etapa_ensino_id', 'escolas')) {
            $this->forge->dropColumn('escolas', 'etapa_ensino_id');
        }
    }
}
