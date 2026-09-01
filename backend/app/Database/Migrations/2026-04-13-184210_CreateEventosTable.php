<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateEventosTable extends Migration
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
            'titulo' => [
                'type' => 'VARCHAR',
                'constraint' => '255',
            ],
            'descricao' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'data_inicio' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'data_fim' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'vagas' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => true,
            ],
            'criado_por' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'certificado' => [
                'type' => 'BOOLEAN',
                'default' => false,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'deleted_at' => [
                 'type' => 'DATETIME',
                 'null' => true,
             ],
            'hash' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'unique'     => true,
                'null'       => true,
            ],
         ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('criado_por', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('eventos');
    }

    public function down()
    {
        $this->forge->dropTable('eventos');
    }
}
