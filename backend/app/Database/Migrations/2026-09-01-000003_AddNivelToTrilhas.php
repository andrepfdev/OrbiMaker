<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Nível/dificuldade da trilha (iniciante, intermediario, avancado).
 * Aditivo e reversível.
 */
class AddNivelToTrilhas extends Migration
{
    public function up()
    {
        $this->forge->addColumn('trilhas', [
            'nivel' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
                'after'      => 'regiao',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('trilhas', 'nivel');
    }
}
