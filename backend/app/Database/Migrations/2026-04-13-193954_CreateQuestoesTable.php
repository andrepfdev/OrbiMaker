<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateQuestoesTable extends Migration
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
            'avaliacao_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'enunciado' => [
                'type' => 'TEXT',
            ],
            'tipo' => [
                'type'       => 'ENUM',
                'constraint' => ['multipla_escolha', 'verdadeiro_falso'],
            ],
            'ordem_exibicao' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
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
        $this->forge->addForeignKey('avaliacao_id', 'avaliacoes', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('questoes');
    }

    public function down()
    {
        $this->forge->dropTable('questoes');
    }
}
