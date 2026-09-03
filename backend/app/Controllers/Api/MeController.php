<?php

namespace App\Controllers\Api;

use App\Config\AnosEscolares;
use App\Controllers\BaseController;
use App\Models\UserModel;
use CodeIgniter\HTTP\ResponseInterface;

/**
 * GET /api/me — dados do usuário autenticado, incluindo XP e nível do Maker.
 * Usado pelo front para atualizar o contador de XP após concluir aula/quiz/missão.
 * PUT /api/me — atualização self-service de campos próprios do usuário (avatar_preset, ano_escolar).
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
     * PUT /api/me — o próprio usuário grava campos self-service.
     * Body: { "avatar_preset"?: "<id>" | null | "", "ano_escolar"?: "<codigo>" | null | "" }
     * Cada campo é opcional; só os presentes no corpo são gravados.
     */
    public function atualizar(): ResponseInterface
    {
        $userId = $this->getAuthUserId();
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $dados  = $this->getRequestData();
        $update = [];
        $saida  = [];

        if (array_key_exists('avatar_preset', $dados)) {
            $preset = $dados['avatar_preset'];
            if (is_string($preset)) {
                $preset = trim($preset);
            }
            if ($preset !== null && $preset !== '' && !in_array($preset, self::AVATAR_PRESETS, true)) {
                return $this->response->setStatusCode(422)->setJSON([
                    'errors' => ['avatar_preset' => 'Personagem inválido.'],
                ]);
            }
            $update['avatar_preset'] = ($preset === '') ? null : $preset;
            $saida['avatar_preset']  = $update['avatar_preset'];
        }

        if (array_key_exists('ano_escolar', $dados)) {
            $ano = $dados['ano_escolar'];
            if (is_string($ano)) {
                $ano = trim($ano);
            }
            if ($ano !== null && $ano !== '' && !AnosEscolares::isValid($ano)) {
                return $this->response->setStatusCode(422)->setJSON([
                    'errors' => ['ano_escolar' => 'Ano / série inválido.'],
                ]);
            }
            $update['ano_escolar'] = ($ano === '') ? null : $ano;
            $saida['ano_escolar']  = $update['ano_escolar'];
        }

        if ($update === []) {
            return $this->response->setStatusCode(422)->setJSON([
                'error' => 'Nenhum campo self-service informado.',
            ]);
        }

        (new UserModel())->skipValidation(true)->update($userId, $update);

        return $this->response->setJSON($saida);
    }

    public function index(): ResponseInterface
    {
        $userId = $this->getAuthUserId();
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $model = new UserModel();
        $user  = $model->select('id, hash, name, email, avatar, avatar_preset, school_id, municipio_id, ano_escolar, xp, status')->find($userId);

        if (!$user) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Usuário não encontrado.']);
        }

        $xp = (int) ($user['xp'] ?? 0);

        $municipioNome = null;
        if (!empty($user['municipio_id'])) {
            $m = db_connect()->table('municipios')->select('nome, uf')->where('id', $user['municipio_id'])->get()->getRowArray();
            $municipioNome = $m ? "{$m['nome']} — {$m['uf']}" : null;
        }

        return $this->response->setJSON([
            'id'        => (int) $user['id'],
            'hash'      => $user['hash'] ?? null,
            'name'      => $user['name'],
            'email'     => $user['email'],
            'avatar'    => $user['avatar'] ?? null,
            'avatar_preset' => $user['avatar_preset'] ?? null,
            'school_id' => $user['school_id'] ? (int) $user['school_id'] : null,
            'municipio_id'   => $user['municipio_id'] ? (int) $user['municipio_id'] : null,
            'municipio_nome' => $municipioNome,
            'ano_escolar'    => $user['ano_escolar'] ?? null,
            'role'      => $model->getRole($userId),
            'xp'        => $xp,
            'nivel'     => UserModel::nivelPorXp($xp),
        ]);
    }
}
