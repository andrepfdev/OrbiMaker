<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Multi-tenancy por município.
 *
 *  - `municipios`: o tenant. Cada escola pertence a um município; cada
 *    professor/aluno/gestor também (via `users.municipio_id`).
 *  - `escolas.municipio_id`: a que município a escola pertence.
 *  - `users.municipio_id`: nulo para admin e para a equipe Orbi Maker
 *    (`formador`); preenchido para gestor/professor/aluno.
 *  - `users.ano_escolar`: ano do aluno (código da lista fixa em
 *    App\Config\AnosEscolares).
 *
 * O papel `aluno` é semeado pelo RoleSeeder; o município default (Grajaú/MA,
 * id 1) pelo MunicipioSeeder, que também faz o backfill das escolas.
 */
class AddMultiTenancy extends Migration
{
    public function up()
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');

        $this->db->query(<<<'SQL'
CREATE TABLE `municipios` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `hash` varchar(20) DEFAULT NULL,
  `nome` varchar(160) NOT NULL,
  `uf` char(2) NOT NULL,
  `secretaria` varchar(200) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hash` (`hash`),
  KEY `municipios_nome_uf` (`nome`,`uf`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL);

        $this->db->query("ALTER TABLE `escolas` ADD COLUMN `municipio_id` int(11) unsigned NULL AFTER `hash`");
        $this->db->query("ALTER TABLE `escolas` ADD KEY `escolas_municipio_id_foreign` (`municipio_id`)");
        $this->db->query("ALTER TABLE `escolas` ADD CONSTRAINT `escolas_municipio_id_foreign` FOREIGN KEY (`municipio_id`) REFERENCES `municipios` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE");

        $this->db->query("ALTER TABLE `users` ADD COLUMN `municipio_id` int(11) unsigned NULL AFTER `school_id`");
        $this->db->query("ALTER TABLE `users` ADD COLUMN `ano_escolar` varchar(20) NULL AFTER `municipio_id`");
        $this->db->query("ALTER TABLE `users` ADD KEY `users_municipio_id_foreign` (`municipio_id`)");
        $this->db->query("ALTER TABLE `users` ADD CONSTRAINT `users_municipio_id_foreign` FOREIGN KEY (`municipio_id`) REFERENCES `municipios` (`id`) ON DELETE SET NULL ON UPDATE CASCADE");

        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }

    public function down()
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        $this->db->query("ALTER TABLE `users` DROP FOREIGN KEY `users_municipio_id_foreign`");
        $this->db->query("ALTER TABLE `users` DROP COLUMN `ano_escolar`");
        $this->db->query("ALTER TABLE `users` DROP COLUMN `municipio_id`");
        $this->db->query("ALTER TABLE `escolas` DROP FOREIGN KEY `escolas_municipio_id_foreign`");
        $this->db->query("ALTER TABLE `escolas` DROP COLUMN `municipio_id`");
        $this->db->query("DROP TABLE IF EXISTS `municipios`");
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }
}
