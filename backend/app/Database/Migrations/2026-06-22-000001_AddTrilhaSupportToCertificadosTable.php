<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTrilhaSupportToCertificadosTable extends Migration
{
    public function up()
    {
        // Remove FKs das colunas que precisam se tornar nullable
        $this->db->query('ALTER TABLE certificados DROP FOREIGN KEY certificados_inscricao_evento_id_foreign');
        $this->db->query('ALTER TABLE certificados DROP FOREIGN KEY certificados_evento_id_foreign');

        // Torna nullable para suportar certificados de trilhas
        $this->db->query('ALTER TABLE certificados MODIFY inscricao_evento_id INT UNSIGNED NULL DEFAULT NULL');
        $this->db->query('ALTER TABLE certificados MODIFY evento_id INT UNSIGNED NULL DEFAULT NULL');

        // Adiciona coluna tipo (padrão 'evento' para registros existentes)
        $this->db->query("ALTER TABLE certificados ADD COLUMN tipo ENUM('evento','trilha') NOT NULL DEFAULT 'evento' AFTER id");

        // Adiciona colunas para suporte a trilhas
        $this->forge->addColumn('certificados', [
            'inscricao_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'default'    => null,
                'after'      => 'inscricao_evento_id',
            ],
            'trilha_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
                'default'    => null,
                'after'      => 'evento_id',
            ],
        ]);

        // Re-adiciona FKs (agora nullable)
        $this->db->query('ALTER TABLE certificados ADD CONSTRAINT certificados_inscricao_evento_id_foreign FOREIGN KEY (inscricao_evento_id) REFERENCES inscricoes_eventos(id) ON DELETE RESTRICT ON UPDATE CASCADE');
        $this->db->query('ALTER TABLE certificados ADD CONSTRAINT certificados_evento_id_foreign FOREIGN KEY (evento_id) REFERENCES eventos(id) ON DELETE RESTRICT ON UPDATE CASCADE');

        // FKs para trilhas
        $this->db->query('ALTER TABLE certificados ADD CONSTRAINT certificados_inscricao_id_foreign FOREIGN KEY (inscricao_id) REFERENCES inscricoes(id) ON DELETE RESTRICT ON UPDATE CASCADE');
        $this->db->query('ALTER TABLE certificados ADD CONSTRAINT certificados_trilha_id_foreign FOREIGN KEY (trilha_id) REFERENCES trilhas(id) ON DELETE RESTRICT ON UPDATE CASCADE');

        // UNIQUE por inscrição de trilha (MySQL aceita múltiplos NULLs em UNIQUE)
        $this->db->query('ALTER TABLE certificados ADD UNIQUE KEY certificados_inscricao_id_unique (inscricao_id)');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE certificados DROP FOREIGN KEY certificados_inscricao_id_foreign');
        $this->db->query('ALTER TABLE certificados DROP FOREIGN KEY certificados_trilha_id_foreign');
        $this->db->query('ALTER TABLE certificados DROP FOREIGN KEY certificados_inscricao_evento_id_foreign');
        $this->db->query('ALTER TABLE certificados DROP FOREIGN KEY certificados_evento_id_foreign');

        $this->db->query('ALTER TABLE certificados DROP INDEX certificados_inscricao_id_unique');

        $this->forge->dropColumn('certificados', ['tipo', 'inscricao_id', 'trilha_id']);

        $this->db->query('ALTER TABLE certificados MODIFY inscricao_evento_id INT UNSIGNED NOT NULL');
        $this->db->query('ALTER TABLE certificados MODIFY evento_id INT UNSIGNED NOT NULL');

        $this->db->query('ALTER TABLE certificados ADD CONSTRAINT certificados_inscricao_evento_id_foreign FOREIGN KEY (inscricao_evento_id) REFERENCES inscricoes_eventos(id) ON DELETE RESTRICT ON UPDATE CASCADE');
        $this->db->query('ALTER TABLE certificados ADD CONSTRAINT certificados_evento_id_foreign FOREIGN KEY (evento_id) REFERENCES eventos(id) ON DELETE RESTRICT ON UPDATE CASCADE');
    }
}
