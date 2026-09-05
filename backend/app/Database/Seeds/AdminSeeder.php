<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;
use App\Models\UserModel;

class AdminSeeder extends Seeder
{
    public function run()
    {
        $model = new UserModel();

        // Evita duplicata se rodar o seeder mais de uma vez
        if ($model->where('email', 'admin@orbimaker.com.br')->countAllResults() > 0) {
            echo "Administrador já existe, seeder ignorado.\n";
            return;
        }

        $model->skipValidation(false)->insert([
            'name'     => 'Administrador OrbiMaker',
            'email'    => 'admin@orbimaker.com.br',
            'password' => 'OrbiMaker@2026',   // hash gerado pelo beforeInsert do model
            'status'   => 'active',
        ]);

        $userId = $model->getInsertID();

        // Vincula a role admin (id=1 conforme RoleSeeder)
        // assigned_by = próprio usuário (auto-atribuição do sistema)
        $this->db->table('roles_users')->insert([
            'user_id'     => $userId,
            'role_id'     => 1, // admin
            'assigned_by' => $userId,
            'status'      => 'active',
        ]);

        echo "Administrador criado: admin@orbimaker.com.br / OrbiMaker@2026\n";
    }
}
