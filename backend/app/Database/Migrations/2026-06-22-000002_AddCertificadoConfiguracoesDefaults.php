<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCertificadoConfiguracoesDefaults extends Migration
{
    private array $defaults = [
        ['chave' => 'secretaria_nome',                'valor' => 'Secretaria Municipal de Educação', 'sensivel' => 0],
        ['chave' => 'certificado_assinante1_nome',    'valor' => '',                                'sensivel' => 0],
        ['chave' => 'certificado_assinante1_cargo',   'valor' => '',                                'sensivel' => 0],
        ['chave' => 'certificado_assinante2_nome',    'valor' => '',                                'sensivel' => 0],
        ['chave' => 'certificado_assinante2_cargo',   'valor' => '',                                'sensivel' => 0],
    ];

    public function up(): void
    {
        $now  = date('Y-m-d H:i:s');
        $rows = array_map(fn($r) => array_merge($r, ['created_at' => $now, 'updated_at' => $now]), $this->defaults);

        foreach ($rows as $row) {
            $existe = $this->db->table('configuracoes')->where('chave', $row['chave'])->countAllResults();
            if (! $existe) {
                $this->db->table('configuracoes')->insert($row);
            }
        }
    }

    public function down(): void
    {
        $chaves = array_column($this->defaults, 'chave');
        $this->db->table('configuracoes')->whereIn('chave', $chaves)->delete();
    }
}
