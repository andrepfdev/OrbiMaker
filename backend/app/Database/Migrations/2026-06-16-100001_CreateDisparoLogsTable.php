<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateDisparoLogsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'evento_id' => [
                'type'     => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'disparado_por' => [
                'type'     => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'canal' => [
                'type'       => 'ENUM',
                'constraint' => ['email', 'whatsapp', 'ambos'],
            ],
            'destinatarios' => [
                'type'       => 'ENUM',
                'constraint' => ['todos', 'inscritos'],
                'default'    => 'todos',
            ],
            'total_destinatarios' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'total_enviados' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'total_falhas' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['em_andamento', 'concluido', 'erro'],
                'default'    => 'em_andamento',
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

        $this->forge->addPrimaryKey('id');
        $this->forge->addForeignKey('evento_id', 'eventos', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('disparado_por', 'users', 'id', 'CASCADE', 'CASCADE');

        $this->forge->createTable('disparo_logs');
    }

    public function down()
    {
        $this->forge->dropTable('disparo_logs', true);
    }
}
