<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateConfiguracoesTable extends Migration
{
    private array $defaults = [
        ['chave' => 'municipio_nome',     'valor' => 'Grajaú', 'sensivel' => 0],
        ['chave' => 'municipio_uf',       'valor' => 'MA',     'sensivel' => 0],
        ['chave' => 'smtp_host',          'valor' => '',       'sensivel' => 0],
        ['chave' => 'smtp_porta',         'valor' => '587',    'sensivel' => 0],
        ['chave' => 'smtp_usuario',       'valor' => '',       'sensivel' => 0],
        ['chave' => 'smtp_senha',         'valor' => '',       'sensivel' => 1],
        ['chave' => 'smtp_de_nome',       'valor' => '',       'sensivel' => 0],
        ['chave' => 'smtp_de_email',      'valor' => '',       'sensivel' => 0],
        ['chave' => 'smtp_criptografia',  'valor' => 'tls',    'sensivel' => 0],
        ['chave' => 'whatsapp_api_url',   'valor' => '',       'sensivel' => 0],
        ['chave' => 'whatsapp_api_key',   'valor' => '',       'sensivel' => 1],
        ['chave' => 'whatsapp_instancia_id', 'valor' => '',    'sensivel' => 0],
    ];

    public function up(): void
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'chave' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'valor' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'sensivel' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'null'       => false,
                'default'    => 0,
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
        $this->forge->addUniqueKey('chave');
        $this->forge->createTable('configuracoes');

        $now = date('Y-m-d H:i:s');
        $rows = array_map(fn($r) => array_merge($r, ['created_at' => $now, 'updated_at' => $now]), $this->defaults);
        $this->db->table('configuracoes')->insertBatch($rows);
    }

    public function down(): void
    {
        $this->forge->dropTable('configuracoes', true);
    }
}
