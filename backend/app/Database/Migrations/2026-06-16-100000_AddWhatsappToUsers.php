<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddWhatsappToUsers extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('whatsapp', 'users')) {
            $this->forge->addColumn('users', [
                'whatsapp' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 20,
                    'null'       => true,
                    'default'    => null,
                    'after'      => 'matricula',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('whatsapp', 'users')) {
            $this->forge->dropColumn('users', 'whatsapp');
        }
    }
}
