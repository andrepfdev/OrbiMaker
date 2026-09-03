<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * `materiais` (as "aulas") só tinha PK + hash. Todo carregamento de jornada
 * e todo "concluir aula" filtra por `missao_id` (`WHERE missao_id IN (...)`),
 * o que fazia full scan da tabela. Aditiva e reversível.
 */
class AddMateriaisMissaoIndex extends Migration
{
    public function up()
    {
        $this->db->query('ALTER TABLE `materiais` ADD KEY `materiais_missao_id` (`missao_id`)');
    }

    public function down()
    {
        $this->db->query('ALTER TABLE `materiais` DROP KEY `materiais_missao_id`');
    }
}
