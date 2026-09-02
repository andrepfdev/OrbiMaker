<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * GET /api/me — dados do usuário autenticado, incluindo XP e nível do Maker.
 * Usado pelo front para atualizar o contador de XP após concluir aula/quiz/missão.
 */
class MeController extends BaseController
{
    public function index(): ResponseInterface
    {
        $userId = $this->getAuthUserId();
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $model = new UserModel();
        $user  = $model->select('id, hash, name, email, avatar, school_id, xp, status')->find($userId);

        if (!$user) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Usuário não encontrado.']);
        }

        $xp = (int) ($user['xp'] ?? 0);

        return $this->response->setJSON([
            'id'        => (int) $user['id'],
            'hash'      => $user['hash'] ?? null,
            'name'      => $user['name'],
            'email'     => $user['email'],
            'avatar'    => $user['avatar'] ?? null,
            'school_id' => $user['school_id'] ? (int) $user['school_id'] : null,
            'role'      => $model->getRole($userId),
            'xp'        => $xp,
            'nivel'     => UserModel::nivelPorXp($xp),
        ]);
    }
}
