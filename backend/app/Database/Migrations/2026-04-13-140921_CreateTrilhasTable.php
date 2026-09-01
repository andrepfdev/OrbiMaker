<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTrilhasTable extends Migration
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
            'area_conhecimento_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => true,
            ],
            'etapa_ensino_id' => [
                'type' => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null' => true,
            ],
            // 'status' => [
            //     'type' => 'ENUM',
            //     'constraint' => ['active', 'inactive'],
            //     'default' => 'active',
            // ],
            'criado_por' => [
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
            'hash' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'unique'     => true,
                'null'       => true,
            ],

        ]);

        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('area_conhecimento_id', 'area_conhecimento', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('etapa_ensino_id', 'etapa_ensino', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('trilhas');
    }

    public function down()
    {
        $this->forge->dropTable('trilhas');
    }
}
