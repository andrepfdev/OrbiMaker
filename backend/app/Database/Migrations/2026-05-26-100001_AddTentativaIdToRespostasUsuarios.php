<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTentativaIdToRespostasUsuarios extends Migration
{
    public function up()
    {
        $this->forge->addColumn('respostas_usuarios', [
            'tentativa_avaliacao_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'after'      => 'inscricao_id',
            ],
        ]);

        $this->db->query(
            'ALTER TABLE respostas_usuarios
             ADD CONSTRAINT fk_resposta_tentativa
             FOREIGN KEY (tentativa_avaliacao_id)
             REFERENCES tentativas_avaliacoes(id)
             ON DELETE CASCADE ON UPDATE CASCADE'
        );
    }

    public function down()
    {
        $this->db->query('ALTER TABLE respostas_usuarios DROP FOREIGN KEY fk_resposta_tentativa');
        $this->forge->dropColumn('respostas_usuarios', 'tentativa_avaliacao_id');
    }
}
