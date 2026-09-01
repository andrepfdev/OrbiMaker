<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateModulosTable extends Migration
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
            'trilha_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'titulo' => [
                'type'       => 'VARCHAR',
                'constraint' => '255',
            ],
            'descricao' => [
                'type'       => 'TEXT',
                'null'       => true,
            ],
            'ordem_exibicao' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['active', 'inactive'],
                'default'    => 'active',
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
        $this->forge->addForeignKey('trilha_id', 'trilhas', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('modulos');
    }

    public function down()
    {
        $this->forge->dropTable('modulos');
    }
}
