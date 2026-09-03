<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Comentários nas aulas das missões + ativação da tabela de notificações.
 *
 *  - `comentarios_aulas`: comentário de aluno numa aula (`materiais`).
 *    `parent_id` nulo = comentário de topo (só aluno); preenchido = resposta
 *    (só professor/formador/admin). Um único nível de aninhamento — o
 *    controller garante que o pai de uma resposta tenha `parent_id IS NULL`.
 *    `papel_autor` é um snapshot do papel no momento do post.
 *  - `notificacoes`: já existia mas era código morto. Ganha `hash` (id
 *    público), `link` (deep-link do sino) e o valor `comentario` no enum
 *    `tipo`.
 */
class ComentariosAulasENotificacoes extends Migration
{
    public function up()
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');

        $this->db->query(<<<'SQL'
CREATE TABLE `comentarios_aulas` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `hash` varchar(20) DEFAULT NULL,
  `aula_id` int(11) unsigned NOT NULL,
  `usuario_id` int(11) unsigned NOT NULL,
  `parent_id` int(11) unsigned DEFAULT NULL,
  `papel_autor` varchar(20) NOT NULL,
  `corpo` text NOT NULL,
  `editado_em` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `comentarios_aulas_hash_unique` (`hash`),
  KEY `comentarios_aulas_aula_id_foreign` (`aula_id`),
  KEY `comentarios_aulas_usuario_id_foreign` (`usuario_id`),
  KEY `comentarios_aulas_parent_id_foreign` (`parent_id`),
  KEY `idx_coment_aula_parent_created` (`aula_id`,`parent_id`,`created_at`),
  CONSTRAINT `comentarios_aulas_aula_id_foreign` FOREIGN KEY (`aula_id`) REFERENCES `materiais` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `comentarios_aulas_usuario_id_foreign` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `comentarios_aulas_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `comentarios_aulas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci
SQL);

        $this->db->query("ALTER TABLE `notificacoes` MODIFY COLUMN `tipo` enum('info','alerta','certidicado','evento','comentario') NOT NULL");
        $this->db->query("ALTER TABLE `notificacoes` ADD COLUMN `link` varchar(255) DEFAULT NULL AFTER `mensagem`");
        $this->db->query("ALTER TABLE `notificacoes` ADD COLUMN `hash` varchar(20) DEFAULT NULL AFTER `id`");
        $this->db->query("ALTER TABLE `notificacoes` ADD UNIQUE KEY `notificacoes_hash_unique` (`hash`)");

        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }

    public function down()
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');

        $this->db->query("ALTER TABLE `notificacoes` DROP KEY `notificacoes_hash_unique`");
        $this->db->query("ALTER TABLE `notificacoes` DROP COLUMN `hash`");
        $this->db->query("ALTER TABLE `notificacoes` DROP COLUMN `link`");
        $this->db->query("ALTER TABLE `notificacoes` MODIFY COLUMN `tipo` enum('info','alerta','certidicado','evento') NOT NULL");

        $this->db->query("DROP TABLE IF EXISTS `comentarios_aulas`");

        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }
}
