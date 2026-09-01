<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDeletedAtToEscolas extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('deleted_at', 'escolas')) {
            $this->forge->addColumn('escolas', [
                'deleted_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('deleted_at', 'escolas')) {
            $this->forge->dropColumn('escolas', 'deleted_at');
        }
    }
}
