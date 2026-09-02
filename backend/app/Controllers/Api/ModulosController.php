<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\ModuloModel;
use CodeIgniter\HTTP\ResponseInterface;

class ModulosController extends BaseController
{
    private ModuloModel $model;

    public function __construct()
    {
        $this->model = new ModuloModel();
    }

    /**
     * Normaliza os códigos BNCC de um payload de módulo.
     * Aceita `bnccCodigos` (array) ou `bncc_codigos` (array | string csv).
     * Retorna a string csv normalizada ('' = limpar) ou null quando o campo
     * não foi informado (o chamador mantém o valor atual).
     */
    private function normalizeBncc(array $dados): ?string
    {
        if (array_key_exists('bnccCodigos', $dados)) {
            $codes = $dados['bnccCodigos'];
        } elseif (array_key_exists('bncc_codigos', $dados)) {
            $codes = $dados['bncc_codigos'];
        } else {
            return null;
        }

        if (!is_array($codes)) {
            $codes = explode(',', (string) $codes);
        }

        $codes = array_values(array_unique(array_filter(array_map(
            static fn ($c) => strtoupper(trim((string) $c)),
            $codes
        ), static fn ($c) => $c !== '')));

        return implode(',', $codes);
    }

    /**
     * POST /api/trilhas/:trilhaId/modulos
     * Cria um módulo na trilha. ordem_exibicao é calculado automaticamente.
     */
    public function store(string $trilhaHash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $dados = $this->getRequestData();

        $db = \Config\Database::connect();

        $trilha = $db->table('trilhas')->where('hash', $trilhaHash)->get()->getRowArray();
        if (!$trilha) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Trilha não encontrada.']);
        }

        $trilhaId = $trilha['id'];

        if (!isset($dados['ordem_exibicao'])) {
            $count = $db->table('modulos')
                ->where('trilha_id', $trilhaId)
                ->where('deleted_at IS NULL', null, false)
                ->countAllResults();
            $dados['ordem_exibicao'] = $count + 1;
        }

        $inserir = [
            'trilha_id'      => $trilhaId,
            'titulo'         => $dados['titulo'] ?? '',
            'descricao'      => $dados['descricao'] ?? null,
            'objetivo'       => $dados['objetivo'] ?? null,
            'bncc_codigos'   => $this->normalizeBncc($dados) ?? '',
            'xp'             => isset($dados['xp']) ? max(0, (int) $dados['xp']) : 3,
            'ordem_exibicao' => $dados['ordem_exibicao'],
            'status'         => $dados['status'] ?? 'active',
        ];

        if (!$this->model->validate($inserir)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }

        $id = $this->model->skipValidation(true)->insert($inserir);

        if (! $id) {
            return $this->response->setStatusCode(500)->setJSON([
                'error'  => 'Falha ao criar módulo.',
                'errors' => $this->model->errors(),
            ]);
        }

        $db = \Config\Database::connect();
        $row = $db->table('modulos')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        unset($row['id']);

        return $this->response->setStatusCode(201)->setJSON($row);
    }

    /**
     * PUT /api/modulos/:id
     * Atualiza título, descrição, ordem ou status de um módulo.
     */
    public function update(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $modulo = $this->model->where('hash', $hash)->first();

        if (!$modulo) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Módulo não encontrado.']);
        }

        $dados = $this->getRequestData();

        $bnccNormalizado = $this->normalizeBncc($dados);

        $validationData = [
            'trilha_id'      => $modulo['trilha_id'],
            'titulo'         => $dados['titulo'] ?? $modulo['titulo'],
            'descricao'      => $dados['descricao'] ?? $modulo['descricao'],
            'objetivo'       => array_key_exists('objetivo', $dados) ? $dados['objetivo'] : $modulo['objetivo'],
            'bncc_codigos'   => $bnccNormalizado ?? $modulo['bncc_codigos'],
            'xp'             => isset($dados['xp']) ? max(0, (int) $dados['xp']) : (int) $modulo['xp'],
            'ordem_exibicao' => $dados['ordem_exibicao'] ?? $modulo['ordem_exibicao'],
            'status'         => $dados['status'] ?? $modulo['status'],
        ];

        if (!$this->model->validate($validationData)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }

        $this->model->skipValidation(true)->update($modulo['id'], [
            'titulo'         => $validationData['titulo'],
            'descricao'      => $validationData['descricao'],
            'objetivo'       => $validationData['objetivo'],
            'bncc_codigos'   => $validationData['bncc_codigos'],
            'xp'             => $validationData['xp'],
            'ordem_exibicao' => $validationData['ordem_exibicao'],
            'status'         => $validationData['status'],
        ]);

        $db  = \Config\Database::connect();
        $row = $db->table('modulos')->where('id', $modulo['id'])->get()->getRowArray();
        unset($row['id']);

        return $this->response->setJSON($row);
    }

    /**
     * DELETE /api/modulos/:id
     * Soft delete do módulo.
     */
    public function destroy(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $modulo = $this->model->where('hash', $hash)->first();

        if (!$modulo) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Módulo não encontrado.']);
        }

        $this->model->delete($modulo['id']);

        return $this->response->setJSON(['message' => 'Módulo removido com sucesso.']);
    }
}
