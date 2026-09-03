<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Índices que faltavam para os joins e ordenações quentes do AVA:
 *
 *  - `roles_users` só tinha PK; todo endpoint faz
 *    `JOIN roles_users ru ON ru.user_id = u.id AND ru.status = 'active'`
 *    e/ou `WHERE r.name = 'aluno'` via `role_id`.
 *  - `users.school_id`: escopo do professor em /api/alunos.
 *  - `users.xp`: `ORDER BY xp DESC` do ranking (tirava filesort).
 *  - `users.deleted_at`: soft-delete filtrado em quase toda query.
 *
 * Puramente aditiva e reversível.
 */
class AddPerformanceIndexes extends Migration
{
    public function up()
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');

        $this->db->query('ALTER TABLE `roles_users` ADD KEY `roles_users_user_id_status` (`user_id`,`status`)');
        $this->db->query('ALTER TABLE `roles_users` ADD KEY `roles_users_role_id` (`role_id`)');
        $this->db->query('ALTER TABLE `users` ADD KEY `users_school_id` (`school_id`)');
        $this->db->query('ALTER TABLE `users` ADD KEY `users_deleted_at` (`deleted_at`)');
        $this->db->query('ALTER TABLE `users` ADD KEY `users_xp` (`xp`)');

        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }

    public function down()
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');

        $this->db->query('ALTER TABLE `users` DROP KEY `users_xp`');
        $this->db->query('ALTER TABLE `users` DROP KEY `users_deleted_at`');
        $this->db->query('ALTER TABLE `users` DROP KEY `users_school_id`');
        $this->db->query('ALTER TABLE `roles_users` DROP KEY `roles_users_role_id`');
        $this->db->query('ALTER TABLE `roles_users` DROP KEY `roles_users_user_id_status`');

        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }
}
