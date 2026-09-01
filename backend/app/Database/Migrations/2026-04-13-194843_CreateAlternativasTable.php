<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAlternativasTable extends Migration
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
            'questao_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
            ],
            'texto' => [
                'type' => 'TEXT',
            ],
            'correta' => [
                'type' => 'BOOLEAN',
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
        $this->forge->addForeignKey('questao_id', 'questoes', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('alternativas');
    }

    public function down()
    {
        $this->forge->dropTable('alternativas');
    }
}
