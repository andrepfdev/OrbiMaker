<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTentativasAvaliacoesTable extends Migration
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
            'inscricao_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'avaliacao_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'tentativa_numero' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'nota_obtida' => [
                'type'       => 'DECIMAL',
                'constraint' => '5,2',
                'null'       => true,
            ],
            'aprovado' => [
                'type' => 'BOOLEAN',
                'null' => true,
            ],
            'data_inicio' => [
                'type' => 'DATETIME',
            ],
            'data_fim' => [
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
        $this->forge->addUniqueKey(['inscricao_id', 'avaliacao_id', 'tentativa_numero']);
        $this->forge->addForeignKey('inscricao_id', 'inscricoes', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('avaliacao_id', 'avaliacoes', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('tentativas_avaliacoes');
    }

    public function down()
    {
        $this->forge->dropTable('tentativas_avaliacoes');
    }
}
