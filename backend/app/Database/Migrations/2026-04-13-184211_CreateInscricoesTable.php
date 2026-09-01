<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInscricoesTable extends Migration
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
            'usuario_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'trilha_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => true,  // nullable: inscrição pode ser apenas em evento
            ],
            'evento_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => true,  // nullable: inscrição pode ser apenas em trilha
            ],
            'percentual_conclusao' => [
                'type' => 'INT',
                'constraint' => 3,
                'unsigned' => true,
                'default' => 0,
            ],
            'data_inscricao' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'ultimo_acesso' => [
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
        $this->forge->addForeignKey('usuario_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('trilha_id', 'trilhas', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('evento_id', 'eventos', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('inscricoes');
    }

    public function down()
    {
        $this->forge->dropTable('inscricoes');
    }
}
