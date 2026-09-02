<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\MissaoModel;
use CodeIgniter\HTTP\ResponseInterface;

class MissoesController extends BaseController
{
    private MissaoModel $model;

    public function __construct()
    {
        $this->model = new MissaoModel();
    }

    /**
     * Normaliza os códigos BNCC de um payload de missão.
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
     * POST /api/jornadas/:jornadaId/missoes
     * Cria uma missão na jornada. ordem_exibicao é calculado automaticamente.
     */
    public function store(string $jornadaHash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $dados = $this->getRequestData();

        $db = \Config\Database::connect();

        $jornada = $db->table('jornadas')->where('hash', $jornadaHash)->get()->getRowArray();
        if (!$jornada) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Jornada não encontrada.']);
        }

        $jornadaId = $jornada['id'];

        if (!isset($dados['ordem_exibicao'])) {
            $count = $db->table('missoes')
                ->where('jornada_id', $jornadaId)
                ->where('deleted_at IS NULL', null, false)
                ->countAllResults();
            $dados['ordem_exibicao'] = $count + 1;
        }

        $inserir = [
            'jornada_id'      => $jornadaId,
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
                'error'  => 'Falha ao criar missão.',
                'errors' => $this->model->errors(),
            ]);
        }

        $db = \Config\Database::connect();
        $row = $db->table('missoes')
            ->where('id', $id)
            ->get()
            ->getRowArray();

        unset($row['id']);

        return $this->response->setStatusCode(201)->setJSON($row);
    }

    /**
     * PUT /api/missoes/:id
     * Atualiza título, descrição, ordem ou status de uma missão.
     */
    public function update(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $missao = $this->model->where('hash', $hash)->first();

        if (!$missao) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Missão não encontrada.']);
        }

        $dados = $this->getRequestData();

        $bnccNormalizado = $this->normalizeBncc($dados);

        $validationData = [
            'jornada_id'      => $missao['jornada_id'],
            'titulo'         => $dados['titulo'] ?? $missao['titulo'],
            'descricao'      => $dados['descricao'] ?? $missao['descricao'],
            'objetivo'       => array_key_exists('objetivo', $dados) ? $dados['objetivo'] : $missao['objetivo'],
            'bncc_codigos'   => $bnccNormalizado ?? $missao['bncc_codigos'],
            'xp'             => isset($dados['xp']) ? max(0, (int) $dados['xp']) : (int) $missao['xp'],
            'ordem_exibicao' => $dados['ordem_exibicao'] ?? $missao['ordem_exibicao'],
            'status'         => $dados['status'] ?? $missao['status'],
        ];

        if (!$this->model->validate($validationData)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }

        $this->model->skipValidation(true)->update($missao['id'], [
            'titulo'         => $validationData['titulo'],
            'descricao'      => $validationData['descricao'],
            'objetivo'       => $validationData['objetivo'],
            'bncc_codigos'   => $validationData['bncc_codigos'],
            'xp'             => $validationData['xp'],
            'ordem_exibicao' => $validationData['ordem_exibicao'],
            'status'         => $validationData['status'],
        ]);

        $db  = \Config\Database::connect();
        $row = $db->table('missoes')->where('id', $missao['id'])->get()->getRowArray();
        unset($row['id']);

        return $this->response->setJSON($row);
    }

    /**
     * DELETE /api/missoes/:id
     * Soft delete da missão.
     */
    public function destroy(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $missao = $this->model->where('hash', $hash)->first();

        if (!$missao) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Missão não encontrada.']);
        }

        $this->model->delete($missao['id']);

        return $this->response->setJSON(['message' => 'Missão removida com sucesso.']);
    }
}
