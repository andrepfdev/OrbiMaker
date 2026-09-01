<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\QuestaoModel;
use App\Models\AlternativaModel;
use CodeIgniter\HTTP\ResponseInterface;

class QuestoesController extends BaseController
{
    /**
     * POST /api/avaliacoes/:id/questoes
     * Cria questão com alternativas[] aninhadas.
     */
    public function store(string $avaliacaoHash): ResponseInterface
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

        $avaliacao = $db->table('avaliacoes')
            ->where('hash', $avaliacaoHash)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$avaliacao) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Avaliação não encontrada.']);
        }

        $data = $this->getRequestData();

        // Calcula próxima ordem_exibicao
        $maxOrdem = $db->table('questoes')
            ->selectMax('ordem_exibicao', 'max_ordem')
            ->where('avaliacao_id', $avaliacao['id'])
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        $ordemExibicao = (int) ($maxOrdem['max_ordem'] ?? 0) + 1;

        $questaoModel = new QuestaoModel();
        $questaoData  = [
            'avaliacao_id'   => $avaliacao['id'],
            'enunciado'      => $data['enunciado'] ?? '',
            'tipo'           => $data['tipo'] ?? 'multipla_escolha',
            'ordem_exibicao' => $data['ordem_exibicao'] ?? $ordemExibicao,
        ];

        if (!$questaoModel->validate($questaoData)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $questaoModel->errors()]);
        }

        $questaoId = $questaoModel->insert($questaoData, true);

        // Alternativas aninhadas
        $alternativaModel = new AlternativaModel();
        if (!empty($data['alternativas']) && is_array($data['alternativas'])) {
            $ordemAlt = 1;
            foreach ($data['alternativas'] as $alt) {
                $alternativaModel->insert([
                    'questao_id'     => $questaoId,
                    'texto'          => $alt['texto'] ?? '',
                    'correta'        => !empty($alt['correta']) ? 1 : 0,
                    'ordem_exibicao' => $ordemAlt++,
                ]);
            }
        }

        $questao                 = $questaoModel->find($questaoId);
        $alts                    = $alternativaModel->where('questao_id', $questaoId)->findAll();
        $questao['alternativas'] = array_map(function ($a) { unset($a['id']); return $a; }, $alts);
        unset($questao['id']);

        return $this->response->setStatusCode(201)->setJSON(['questao' => $questao]);
    }

    /**
     * PUT /api/questoes/:id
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

        $questaoModel = new QuestaoModel();
        $questao = $questaoModel->where('hash', $hash)->first();
        if (!$questao) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Questão não encontrada.']);
        }

        $data   = $this->getRequestData();
        $campos = array_filter([
            'enunciado'      => $data['enunciado'] ?? null,
            'tipo'           => $data['tipo'] ?? null,
            'ordem_exibicao' => $data['ordem_exibicao'] ?? null,
        ], fn($v) => $v !== null);

        if (empty($campos)) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Nenhum campo fornecido.']);
        }

        $questaoModel->skipValidation(true)->update($questao['id'], $campos);

        return $this->response->setJSON(['ok' => true]);
    }

    /**
     * DELETE /api/questoes/:id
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

        $questaoModel = new QuestaoModel();
        $questao = $questaoModel->where('hash', $hash)->first();
        if (!$questao) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Questão não encontrada.']);
        }

        $questaoModel->delete($questao['id']);

        return $this->response->setStatusCode(204)->setBody('');
    }
}
