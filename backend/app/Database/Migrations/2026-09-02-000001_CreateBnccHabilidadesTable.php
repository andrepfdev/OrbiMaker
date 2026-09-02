<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Tabela de referência das habilidades da BNCC Computação (EI, EF, EM).
 * Semeada de material-base/bncc-computacao via BnccHabilidadesSeeder.
 * Aditiva (tabela nova).
 */
class CreateBnccHabilidadesTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'codigo'     => ['type' => 'VARCHAR', 'constraint' => 12],
            'nivel'      => ['type' => 'VARCHAR', 'constraint' => 20],
            'ano'        => ['type' => 'TINYINT', 'constraint' => 2, 'unsigned' => true, 'null' => true],
            'etapa'      => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => ''],
            'eixo'       => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => ''],
            'tema'       => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'texto'      => ['type' => 'TEXT'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('codigo');
        $this->forge->addKey('nivel');
        $this->forge->createTable('bncc_habilidades');
    }

    public function down()
    {
        $this->forge->dropTable('bncc_habilidades');
    }
}
