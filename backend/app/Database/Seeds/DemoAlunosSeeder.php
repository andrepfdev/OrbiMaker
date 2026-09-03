<?php

namespace App\Database\Seeds;

use App\Models\EscolaModel;
use App\Models\MunicipioModel;
use App\Models\UserModel;
use CodeIgniter\Database\Seeder;

/**
 * Demonstração do multi-tenant: uma escola em Grajaú, o professor demo
 * vinculado a ela, e alguns alunos para a tela "Meus alunos".
 *
 *   aluno@orbimaker.com.br / OrbiMaker@2026   (6º ano)
 *   +2 alunos de apoio
 *
 * Idempotente. Não roda em produção.
 */
class DemoAlunosSeeder extends Seeder
{
    private const SENHA = 'OrbiMaker@2026';

    public function run()
    {
        if (ENVIRONMENT === 'production') {
            throw new \RuntimeException('DemoAlunosSeeder não roda em produção.');
        }

        $db = $this->db;

        // Município (Grajaú, id 1) — cria se ainda não existir.
        $municipioId = (int) ($db->table('municipios')->get()->getRowArray()['id'] ?? 0);
        if (!$municipioId) {
            (new MunicipioModel())->insert([
                'nome' => 'Grajaú', 'uf' => 'MA',
                'secretaria' => 'Secretaria Municipal de Educação de Grajaú', 'status' => 'active',
            ]);
            $municipioId = (int) $db->insertID();
        }

        // Escola demo em Grajaú.
        $escolaModel = new EscolaModel();
        $escola = $escolaModel->where('nome', 'EMEF Orbis')->first();
        if (!$escola) {
            $tipoId  = $db->table('tipo_escolas')->select('id')->get()->getRowArray()['id'] ?? null;
            $etapaId = $db->table('etapa_ensino')->where('etapa', 'Ensino Fundamental')->get()->getRowArray()['id']
                ?? $db->table('etapa_ensino')->select('id')->get()->getRowArray()['id'] ?? null;
            $escolaModel->insert([
                'nome'             => 'EMEF Orbis',
                'municipio_id'     => $municipioId,
                'tipo_id'          => $tipoId,
                'etapa_ensino_id'  => $etapaId,
                'total_estudantes' => 320,
                'status'           => 'active',
            ]);
            $escolaId = (int) $escolaModel->getInsertID();
        } else {
            $escolaId = (int) $escola['id'];
            $db->table('escolas')->where('id', $escolaId)->update(['municipio_id' => $municipioId]);
        }

        // Professor demo passa a ser desta escola/município.
        $db->table('users')->where('email', 'professor@orbimaker.com.br')
            ->update(['school_id' => $escolaId, 'municipio_id' => $municipioId]);

        // Alunos demo.
        $userModel   = new UserModel();
        $roleAlunoId = (int) ($db->table('roles')->where('name', 'aluno')->get()->getRowArray()['id'] ?? 0);

        $alunos = [
            ['nome' => 'Aluno Demonstração', 'email' => 'aluno@orbimaker.com.br', 'ano' => 'ef6'],
            ['nome' => 'Beatriz Nunes',      'email' => 'beatriz.aluno@orbimaker.com.br', 'ano' => 'ef6'],
            ['nome' => 'Caio Ribeiro',       'email' => 'caio.aluno@orbimaker.com.br', 'ano' => 'ef7'],
        ];

        foreach ($alunos as $a) {
            $existente = $userModel->where('email', $a['email'])->first();
            if ($existente) {
                $db->table('users')->where('id', $existente['id'])->update([
                    'school_id' => $escolaId, 'municipio_id' => $municipioId, 'ano_escolar' => $a['ano'], 'status' => 'active',
                ]);
                $userId = (int) $existente['id'];
            } else {
                $userModel->skipValidation(false)->insert([
                    'name'        => $a['nome'],
                    'email'       => $a['email'],
                    'password'    => self::SENHA,
                    'status'      => 'active',
                    'school_id'   => $escolaId,
                    'municipio_id' => $municipioId,
                    'ano_escolar' => $a['ano'],
                ]);
                $userId = (int) $userModel->getInsertID();
            }

            $db->table('roles_users')->where('user_id', $userId)->delete();
            $db->table('roles_users')->insert([
                'user_id' => $userId, 'role_id' => $roleAlunoId, 'assigned_by' => $userId, 'status' => 'active',
            ]);
        }

        // Gestor demo do município (dashboard only).
        $roleGestorId = (int) ($db->table('roles')->where('name', 'gestor')->get()->getRowArray()['id'] ?? 0);
        $gestor = $userModel->where('email', 'gestor@orbimaker.com.br')->first();
        if ($gestor) {
            $db->table('users')->where('id', $gestor['id'])->update(['municipio_id' => $municipioId, 'status' => 'active']);
            $gestorId = (int) $gestor['id'];
        } else {
            $userModel->skipValidation(false)->insert([
                'name' => 'Gestor Demonstração', 'email' => 'gestor@orbimaker.com.br',
                'password' => self::SENHA, 'status' => 'active', 'municipio_id' => $municipioId,
            ]);
            $gestorId = (int) $userModel->getInsertID();
        }
        $db->table('roles_users')->where('user_id', $gestorId)->delete();
        $db->table('roles_users')->insert([
            'user_id' => $gestorId, 'role_id' => $roleGestorId, 'assigned_by' => $gestorId, 'status' => 'active',
        ]);

        echo "DemoAlunosSeeder: escola 'EMEF Orbis' (Grajaú) + professor + gestor + 3 alunos. Logins: aluno@ / gestor@orbimaker.com.br / " . self::SENHA . "\n";
    }
}
