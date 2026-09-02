<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * GET /api/me — dados do usuário autenticado, incluindo XP e nível do Maker.
 * Usado pelo front para atualizar o contador de XP após concluir aula/quiz/missão.
 * PUT /api/me — atualização self-service de campos próprios do usuário (hoje: avatar_preset).
 */
class MeController extends BaseController
{
    /** Personagens disponíveis (ver web/src/data/avatares.ts). */
    private const AVATAR_PRESETS = [
        'menina_acenando',
        'menino_arduino',
        'professor_bracos_cruzados',
        'professora_tablet',
    ];

    /**
     * PUT /api/me — o próprio usuário grava a escolha do personagem.
     * Body: { "avatar_preset": "<id>" | null | "" }
     */
    public function atualizar(): ResponseInterface
    {
        $userId = $this->getAuthUserId();
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $dados  = $this->getRequestData();
        $preset = $dados['avatar_preset'] ?? null;
        if (is_string($preset)) {
            $preset = trim($preset);
        }

        if ($preset !== null && $preset !== '' && !in_array($preset, self::AVATAR_PRESETS, true)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => ['avatar_preset' => 'Personagem inválido.'],
            ]);
        }

        $valor = ($preset === '' ) ? null : $preset;
        (new UserModel())->skipValidation(true)->update($userId, ['avatar_preset' => $valor]);

        return $this->response->setJSON(['avatar_preset' => $valor]);
    }

    public function index(): ResponseInterface
    {
        $userId = $this->getAuthUserId();
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $model = new UserModel();
        $user  = $model->select('id, hash, name, email, avatar, avatar_preset, school_id, xp, status')->find($userId);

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
            'avatar_preset' => $user['avatar_preset'] ?? null,
            'school_id' => $user['school_id'] ? (int) $user['school_id'] : null,
            'role'      => $model->getRole($userId),
            'xp'        => $xp,
            'nivel'     => UserModel::nivelPorXp($xp),
        ]);
    }
}
