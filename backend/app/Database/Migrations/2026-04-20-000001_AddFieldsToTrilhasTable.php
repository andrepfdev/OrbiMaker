<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddFieldsToTrilhasTable extends Migration
{
    public function up()
    {
        // Adicionar campos à tabela trilhas
        // Nota: 'unique' não é passado no addColumn pois SQLite não suporta
        // ALTER TABLE ADD COLUMN UNIQUE — o índice é criado separadamente abaixo.
        $this->forge->addColumn('trilhas', [
            'slug' => [
                'type'       => 'VARCHAR',
                'constraint' => '255',
                'null'       => true,
            ],
            'area_color' => [
                'type'       => 'VARCHAR',
                'constraint' => '50',
                'null'       => true,
            ],
            'publicada' => [
                'type'    => 'BOOLEAN',
                'default' => false,
            ],
            'restrita' => [
                'type'    => 'BOOLEAN',
                'default' => false,
            ],
            'duracao' => [
                'type'       => 'VARCHAR',
                'constraint' => '50',
                'null'       => true,
            ],
            'capa_url' => [
                'type' => 'TEXT',
                'null' => true,
            ],
        ]);

        // Índice único criado separadamente para compatibilidade com SQLite
        $table = $this->db->prefixTable('trilhas');
        $this->db->query("CREATE UNIQUE INDEX IF NOT EXISTS idx_trilhas_slug ON {$table}(slug)");

        // Adicionar campo conteudo_html à tabela materiais (para aulas tipo texto)
        $this->forge->addColumn('materiais', [
            'conteudo_html' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'duracao' => [
                'type'       => 'VARCHAR',
                'constraint' => '50',
                'null'       => true,
            ],
        ]);

        // Tornar campo url nullable na tabela materiais
        $this->forge->modifyColumn('materiais', [
            'url' => [
                'type' => 'TEXT',
                'null' => true,
            ],
        ]);
    }

    public function down()
    {
        // Remover campos da tabela materiais
        $this->forge->dropColumn('materiais', ['conteudo_html', 'duracao']);

        // Remover campos da tabela trilhas
        $this->forge->dropColumn('trilhas', ['slug', 'area_color', 'publicada', 'restrita', 'duracao', 'capa_url']);
    }
}
