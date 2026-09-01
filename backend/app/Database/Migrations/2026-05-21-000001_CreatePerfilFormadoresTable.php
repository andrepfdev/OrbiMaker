<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePerfilFormadoresTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'user_id'        => ['type' => 'INT', 'unsigned' => true],
            'formacao'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'instituicao'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'bio'            => ['type' => 'TEXT',    'null' => true],
            'especialidades' => ['type' => 'TEXT',    'null' => true],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('user_id');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('perfil_formadores');
    }

    public function down(): void
    {
        $this->forge->dropTable('perfil_formadores', true);
    }
}
