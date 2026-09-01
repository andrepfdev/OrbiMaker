<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBannersTable extends Migration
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
            'badge' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'titulo_linha1' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'titulo_destaque' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'titulo_linha3' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'descricao' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            // Apenas o nome do arquivo gerado no upload (ex: banner_1744578000.webp)
            // URL completa = baseURL + /uploads/banners/ + imagem
            'imagem' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'gradient_overlay' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'default'    => 'from-black/95 to-black/35',
            ],
            // JSON: [{"label":"Ver Trilhas","href":"#trilhas","primary":true}, ...]
            'ctas' => [
                'type' => 'JSON',
                'null' => true,
            ],
            'ordem' => [
                'type'     => 'TINYINT',
                'unsigned' => true,
                'default'  => 0,
            ],
            'ativo' => [
                'type'    => 'BOOLEAN',
                'default' => true,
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
        $this->forge->addKey(['ativo', 'ordem']); // query da home: WHERE ativo = 1 ORDER BY ordem
        $this->forge->createTable('banners');
    }

    public function down()
    {
        $this->forge->dropTable('banners');
    }
}
