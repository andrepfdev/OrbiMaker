<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNoticiasTable extends Migration
{
    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'tipo' => [
                'type'       => 'ENUM',
                'constraint' => ['Evento', 'Material novo', 'Webinar gravado', 'Aviso', 'Resultado'],
                'null'       => false,
            ],
            'titulo' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ],
            'descricao' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'corpo' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'capa_url' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'publicada' => [
                'type'    => 'BOOLEAN',
                'null'    => false,
                'default' => false,
            ],
            'destaque' => [
                'type'    => 'BOOLEAN',
                'null'    => false,
                'default' => false,
            ],
            'data_publicacao' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'criado_por' => [
                'type'     => 'INT',
                'constraint' => 11,
                'unsigned' => true,
                'null'     => false,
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
        $this->forge->addKey(['publicada', 'data_publicacao']);
        $this->forge->addForeignKey('criado_por', 'users', 'id', 'CASCADE', 'CASCADE');

        $this->forge->createTable('noticias');
    }

    public function down(): void
    {
        $this->forge->dropTable('noticias', true);
    }
}
