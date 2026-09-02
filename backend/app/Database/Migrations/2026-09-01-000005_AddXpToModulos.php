<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * XP concedido ao concluir a missão (módulo). Valor por design é baixo (2–5).
 * Aditivo e reversível.
 */
class AddXpToModulos extends Migration
{
    public function up()
    {
        $this->forge->addColumn('modulos', [
            'xp' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 3,
                'after'      => 'bncc_codigos',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('modulos', 'xp');
    }
}
