<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFieldsToEventosTable extends Migration
{
    public function up()
    {
        $this->forge->addColumn('eventos', [
            'local' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'descricao',
            ],
            'modalidade' => [
                'type'       => 'ENUM',
                'constraint' => ['presencial', 'online', 'hibrido'],
                'default'    => 'presencial',
                'null'       => false,
                'after'      => 'local',
            ],
            'carga_horaria' => [
                'type'       => 'SMALLINT',
                'constraint' => 5,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'vagas',
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['rascunho', 'publicado'],
                'default'    => 'rascunho',
                'null'       => false,
                'after'      => 'carga_horaria',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('eventos', ['local', 'modalidade', 'carga_horaria', 'status']);
    }
}
