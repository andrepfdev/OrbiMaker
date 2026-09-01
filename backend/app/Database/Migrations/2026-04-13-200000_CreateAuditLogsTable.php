<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateAuditLogsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'usuario_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true, // SET NULL se o usuário for deletado
            ],
            'acao' => [
                'type'       => 'ENUM',
                'constraint' => ['create', 'update', 'delete'],
            ],
            'entidade' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
            ],
            'entidade_id' => [
                'type'     => 'INT',
                'unsigned' => true,
            ],
            'dados_antes' => [
                'type' => 'JSON',
                'null' => true, // null em create
            ],
            'dados_depois' => [
                'type' => 'JSON',
                'null' => true, // null em delete
            ],
            'ip' => [
                'type'       => 'VARCHAR',
                'constraint' => 45, // suporta IPv6
                'null'       => true,
            ],
            'user_agent' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'created_at' => [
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

        // "O que fulano fez?" — por usuário + período
        $this->forge->addKey(['usuario_id', 'created_at']);

        // "Quem mexeu nesse registro?" — por entidade
        $this->forge->addKey(['entidade', 'entidade_id']);

        // Relatórios por período
        $this->forge->addKey('created_at');

        $this->forge->addForeignKey('usuario_id', 'users', 'id', 'SET NULL', 'CASCADE');

        $this->forge->createTable('audit_logs');
    }

    public function down()
    {
        $this->forge->dropTable('audit_logs');
    }
}
