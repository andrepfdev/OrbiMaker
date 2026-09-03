<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run()
    {
        $data = [
            [
                'name' => 'admin',
                'description' => 'Administrador do sistema com acesso total.',
                'acess_level' => 10,
            ],
            [
                'name' => 'professor',
                'description' => 'Usuário comum com acesso limitado.',
                'acess_level' => 1,
            ],
            [
                'name' => 'formador',
                'description' => 'Usuário com acesso para formar outros usuários.',
                'acess_level' => 5, 
            ],
            [
                'name' => 'gestor',
                'description' => 'Gestor de um município: acompanha professores e alunos pelo dashboard.',
                'acess_level' => 7,
            ],
            [
                'name' => 'aluno',
                'description' => 'Estudante vinculado a uma escola: faz as jornadas.',
                'acess_level' => 1,
            ],

        ];

        foreach ($data as $role) {
            $this->db->table('roles')->insert($role);
        }
    }
}
