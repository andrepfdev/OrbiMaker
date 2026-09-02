<?php

namespace App\Database\Seeds;

use App\Models\UserModel;
use CodeIgniter\Database\Seeder;

/**
 * Usuário de demonstração com papel FORMADOR — pode criar e editar jornadas,
 * missões, aulas e avaliações no AVA.
 *
 *   formador@orbimaker.com.br  /  OrbiMaker@2026
 *
 * Também passa a autoria das jornadas de demonstração (OrbiCity Partes 1–3 e
 * OrbiFarm Parte 1) para este formador, para que apareçam em "Minhas Jornadas".
 * Roda depois dos seeders de jornada (ver DemoOrbiSeeder). Idempotente.
 *
 * Uso: php spark db:seed FormadorDemoSeeder   (ou via DemoOrbiSeeder)
 */
class FormadorDemoSeeder extends Seeder
{
    private const EMAIL = 'formador@orbimaker.com.br';
    private const SENHA = 'OrbiMaker@2026';

    public function run()
    {
        if (ENVIRONMENT === 'production') {
            throw new \RuntimeException('FormadorDemoSeeder não roda em produção.');
        }

        $db = $this->db;
        $formadorRoleId = (int) ($db->table('roles')->where('name', 'formador')->get()->getRowArray()['id'] ?? 3);

        // ── Usuário ──────────────────────────────────────────────────────
        $model = new UserModel();
        $existente = $model->where('email', self::EMAIL)->first();

        if ($existente) {
            $userId = (int) $existente['id'];
            $db->table('users')->where('id', $userId)->update(['xp' => 0, 'status' => 'active']);
        } else {
            $model->skipValidation(false)->insert([
                'name'     => 'Formador Demonstração',
                'email'    => self::EMAIL,
                'password' => self::SENHA,
                'status'   => 'active',
            ]);
            $userId = (int) $model->getInsertID();
        }

        // ── Papel: exatamente um roles_users ativo = formador ────────────
        // getRole() usa a primeira linha ativa; garantimos que seja "formador".
        $db->table('roles_users')->where('user_id', $userId)->delete();
        $db->table('roles_users')->insert([
            'user_id'     => $userId,
            'role_id'     => $formadorRoleId,
            'assigned_by' => $userId,
            'status'      => 'active',
        ]);

        // ── Autoria das jornadas de demonstração ─────────────────────────
        $slugs = [
            'orbicity', 'orbicity-parte-2', 'orbicity-parte-3', 'orbifarm-parte-1',
            'fundamentos-eletronica', 'fundamentos-programacao', 'fundamentos-scratch',
        ];
        $db->table('jornadas')->whereIn('slug', $slugs)->update(['criado_por' => $userId]);
        $afetadas = $db->affectedRows();

        echo "FormadorDemoSeeder: " . self::EMAIL . " / " . self::SENHA
            . " (formador) — {$afetadas} jornada(s) de demonstração agora sob esta autoria.\n";
    }
}
