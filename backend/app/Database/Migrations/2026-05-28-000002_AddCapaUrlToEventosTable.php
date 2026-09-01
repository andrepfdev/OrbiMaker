<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCapaUrlToEventosTable extends Migration
{
    public function up()
    {
        $this->forge->addColumn('eventos', [
            'capa_url' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'titulo',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('eventos', 'capa_url');
    }
}
