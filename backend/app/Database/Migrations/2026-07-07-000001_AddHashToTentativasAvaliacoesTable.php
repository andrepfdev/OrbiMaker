<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddHashToTentativasAvaliacoesTable extends Migration
{
    public function up()
    {
        $this->forge->addColumn('tentativas_avaliacoes', [
            'hash' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'after'      => 'id',
            ],
        ]);

        $this->db->query('CREATE UNIQUE INDEX IF NOT EXISTS tentativas_avaliacoes_hash_unique ON tentativas_avaliacoes (hash)');
    }

    public function down()
    {
        $this->forge->dropColumn('tentativas_avaliacoes', 'hash');
    }
}
