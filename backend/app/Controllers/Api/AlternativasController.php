<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\AlternativaModel;
use CodeIgniter\HTTP\ResponseInterface;

class AlternativasController extends BaseController
{
    /**
     * POST /api/questoes/:id/alternativas
     * Cria alternativa. Garante que apenas 1 alternativa por questão tem correta=true.
     */
    public function store(string $questaoHash): ResponseInterface
    {
        $userId = $this->getAuthUserId();
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $db = \Config\Database::connect();
        $questao = $db->table('questoes')
            ->where('hash', $questaoHash)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$questao) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Questão não encontrada.']);
        }

        $data             = $this->getRequestData();
        $alternativaModel = new AlternativaModel();
        $correta          = !empty($data['correta']) ? 1 : 0;

        // Garante unicidade de resposta correta
        if ($correta) {
            $db->table('alternativas')
                ->where('questao_id', $questao['id'])
                ->where('deleted_at IS NULL', null, false)
                ->update(['correta' => 0]);
        }

        $maxOrdem = $db->table('alternativas')
            ->selectMax('ordem_exibicao', 'max_ordem')
            ->where('questao_id', $questao['id'])
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        $altId = $alternativaModel->insert([
            'questao_id'     => $questao['id'],
            'texto'          => $data['texto'] ?? '',
            'correta'        => $correta,
            'ordem_exibicao' => (int) ($maxOrdem['max_ordem'] ?? 0) + 1,
        ], true);

        $alt = $alternativaModel->find($altId);
        unset($alt['id']);
        return $this->response->setStatusCode(201)->setJSON(['alternativa' => $alt]);
    }

    /**
     * PUT /api/alternativas/:id
     */
    public function update(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $alternativaModel = new AlternativaModel();
        $alternativa      = $alternativaModel->where('hash', $hash)->first();

        if (!$alternativa) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Alternativa não encontrada.']);
        }

        $data   = $this->getRequestData();
        $campos = [];

        if (isset($data['texto'])) {
            $campos['texto'] = $data['texto'];
        }
        if (isset($data['ordem_exibicao'])) {
            $campos['ordem_exibicao'] = (int) $data['ordem_exibicao'];
        }
        if (isset($data['correta'])) {
            $correta = !empty($data['correta']) ? 1 : 0;
            // Se marcando como correta, desmarca as outras da mesma questão
            if ($correta) {
                $db = \Config\Database::connect();
                $db->table('alternativas')
                    ->where('questao_id', $alternativa['questao_id'])
                    ->where('id !=', $alternativa['id'])
                    ->where('deleted_at IS NULL', null, false)
                    ->update(['correta' => 0]);
            }
            $campos['correta'] = $correta;
        }

        if (empty($campos)) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Nenhum campo fornecido.']);
        }

        $alternativaModel->skipValidation(true)->update($alternativa['id'], $campos);

        return $this->response->setJSON(['ok' => true]);
    }

    /**
     * DELETE /api/alternativas/:id
     */
    public function destroy(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $alternativaModel = new AlternativaModel();
        $alternativa = $alternativaModel->where('hash', $hash)->first();
        if (!$alternativa) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Alternativa não encontrada.']);
        }

        $alternativaModel->delete($alternativa['id']);

        return $this->response->setStatusCode(204)->setBody('');
    }
}
