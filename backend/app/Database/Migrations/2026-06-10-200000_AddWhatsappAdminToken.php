<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddWhatsappAdminToken extends Migration
{
    public function up(): void
    {
        $now = date('Y-m-d H:i:s');
        $this->db->table('configuracoes')->insert([
            'chave'      => 'whatsapp_admin_token',
            'valor'      => '',
            'sensivel'   => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ]);
    }

    public function down(): void
    {
        $this->db->table('configuracoes')->where('chave', 'whatsapp_admin_token')->delete();
    }
}
