<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateRespostasUsuariosTable extends Migration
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
            'questao_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'inscricao_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'resposta_texto' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'alternativa_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => true,
            ],
            'correta' => [
                'type' => 'BOOLEAN',
                'null' => true,
            ],
            'data_hora_resposta' => [
                'type' => 'DATETIME',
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
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('usuario_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('questao_id', 'questoes', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('inscricao_id', 'inscricoes', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('alternativa_id', 'alternativas', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('respostas_usuarios');
    }

    public function down()
    {
        $this->forge->dropTable('respostas_usuarios');
    }
}
