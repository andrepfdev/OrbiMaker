<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Campos extras para tratar um Módulo como uma "missão" da narrativa Orbis:
 *  - objetivo: o que o participante deve alcançar na missão
 *  - bncc_codigos: lista separada por vírgula de códigos da BNCC Computação
 *    (tabela rica de habilidades fica para uma etapa futura)
 * Aditivo e reversível.
 */
class AddMissaoFieldsToModulos extends Migration
{
    public function up()
    {
        $this->forge->addColumn('modulos', [
            'objetivo' => [
                'type'  => 'TEXT',
                'null'  => true,
                'after' => 'descricao',
            ],
            'bncc_codigos' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
                'after'      => 'objetivo',
            ],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('modulos', ['objetivo', 'bncc_codigos']);
    }
}
