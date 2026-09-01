<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RemoveUnusedColumnsFromQuestoes extends Migration
{
    public function up()
    {
        // Remove colunas legadas do design original (alternativas eram armazenadas
        // inline como JSON). O sistema atual usa a tabela 'alternativas' separada.
        // Verifica existência antes de dropar: bancos criados a partir da migration
        // atual de CreateQuestoesTable nunca tiveram essas colunas.
        $columnsToDrop = array_filter(
            ['opcoes', 'resposta_correta'],
            fn (string $column): bool => $this->db->fieldExists($column, 'questoes')
        );

        if ($columnsToDrop !== []) {
            $this->forge->dropColumn('questoes', $columnsToDrop);
        }

        // Restringe o ENUM ao que o editor suporta (dissertativa nunca foi implementado)
        $this->forge->modifyColumn('questoes', [
            'tipo' => [
                'type'       => 'ENUM',
                'constraint' => ['multipla_escolha', 'verdadeiro_falso'],
                'null'       => false,
            ],
        ]);
    }

    public function down()
    {
        $this->forge->addColumn('questoes', [
            'opcoes' => [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'tipo',
            ],
            'resposta_correta' => [
                'type' => 'TEXT',
                'null' => true,
                'after' => 'opcoes',
            ],
        ]);

        $this->forge->modifyColumn('questoes', [
            'tipo' => [
                'type'       => 'ENUM',
                'constraint' => ['multipla_escolha', 'verdadeiro_falso', 'dissertativa'],
                'null'       => false,
            ],
        ]);
    }
}
