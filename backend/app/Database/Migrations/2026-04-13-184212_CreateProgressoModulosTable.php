<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateProgressoModulosTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'auto_increment' => true,
            ],
            'inscricao_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'modulo_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'concluido' => [
                'type' => 'BOOLEAN',
                'default' => false,
            ],
            'data_conclusao' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('inscricao_id', 'inscricoes', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('modulo_id', 'modulos', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addUniqueKey(['inscricao_id', 'modulo_id']);
        $this->forge->createTable('progresso_modulos');
    }

    public function down()
    {
        $this->forge->dropTable('progresso_modulos');
    }
}
