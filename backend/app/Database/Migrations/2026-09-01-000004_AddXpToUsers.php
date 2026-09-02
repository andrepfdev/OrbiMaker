<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * XP acumulado do usuário (professor/aluno) no Orbi Maker.
 * Base para níveis (Recruta → Mestre Maker) e, no futuro, ranking por
 * escola e por município. Aditivo e reversível.
 */
class AddXpToUsers extends Migration
{
    public function up()
    {
        $this->forge->addColumn('users', [
            'xp' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
                'after'      => 'status',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('users', 'xp');
    }
}
