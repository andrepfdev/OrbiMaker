<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\EscolaModel;
use App\Services\AuditService;
use CodeIgniter\HTTP\ResponseInterface;

class EscolaController extends BaseController
{
    protected EscolaModel $model;

    public function __construct()
    {
        $this->model = new EscolaModel();
    }

    /**
     * GET /api/escolas - Lista todas as escolas (paginado)
     */
    public function index(): ResponseInterface
    {
        $page   = (int) $this->request->getGet('page') ?: 1;
        $limit  = (int) $this->request->getGet('per_page') ?: 20;
        $status = $this->request->getGet('status');

        $builder = $this->model
            ->select('escolas.*, tipo_escolas.tipo AS tipo_nome, tipo_escolas.hash AS tipo_hash, etapa_ensino.etapa AS etapa_nome, etapa_ensino.hash AS etapa_hash, municipios.nome AS municipio_nome, municipios.hash AS municipio_hash')
            ->join('tipo_escolas', 'tipo_escolas.id = escolas.tipo_id', 'left')
            ->join('etapa_ensino', 'etapa_ensino.id = escolas.etapa_ensino_id', 'left')
            ->join('municipios', 'municipios.id = escolas.municipio_id', 'left');

        if ($status) {
            $builder = $builder->where('escolas.status', $status);
        }

        $escolas = $builder->orderBy('escolas.nome', 'ASC')->paginate($limit, 'default', $page);
        $pager   = $this->model->pager;

        foreach ($escolas as &$escola) {
            unset($escola['id']);
            $escola = $this->attachTipoHash($escola);
        }
        unset($escola);

        return $this->response->setJSON([
            'data' => $escolas,
            'meta' => [
                'current_page' => $pager->getCurrentPage(),
                'per_page'     => $pager->getPerPage(),
                'total'        => $pager->getTotal(),
                'last_page'    => $pager->getLastPage(),
            ],
        ]);
    }

    /**
     * Get apenas ID e nome das escolas (para dropdowns e filtros) - sem paginação
     */
    public function opcoes(): ResponseInterface
    {
        $escolas = $this->model
            ->select('hash, nome')
            ->where('status', 'active')
            ->orderBy('nome', 'ASC')
            ->findAll();

        return $this->response->setJSON($escolas);
    }

    /**
     * GET /api/escolas-publicas?municipio=<hash> — público, para a cascata do cadastro.
     */
    public function publicas(): ResponseInterface
    {
        $municipioHash = $this->request->getGet('municipio');
        $builder = $this->model->select('escolas.hash, escolas.nome')->where('escolas.status', 'active');

        if ($municipioHash) {
            $builder = $builder
                ->join('municipios', 'municipios.id = escolas.municipio_id')
                ->where('municipios.hash', $municipioHash);
        }

        return $this->response->setJSON($builder->orderBy('escolas.nome', 'ASC')->findAll());
    }

    /**
     * GET /api/escolas/:id - Busca escola por hash
     */
    public function show(string $hash): ResponseInterface
    {
        $escola = $this->model
            ->select('escolas.*, tipo_escolas.tipo AS tipo_nome, tipo_escolas.hash AS tipo_hash, etapa_ensino.etapa AS etapa_nome, etapa_ensino.hash AS etapa_hash, municipios.nome AS municipio_nome, municipios.hash AS municipio_hash')
            ->join('tipo_escolas', 'tipo_escolas.id = escolas.tipo_id', 'left')
            ->join('etapa_ensino', 'etapa_ensino.id = escolas.etapa_ensino_id', 'left')
            ->join('municipios', 'municipios.id = escolas.municipio_id', 'left')
            ->where('escolas.hash', $hash)
            ->first();

        if (! $escola) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Escola não encontrada.']);
        }

        unset($escola['id']);
        return $this->response->setJSON($this->attachTipoHash($escola));
    }

    /**
     * POST /api/escolas - Cria escola
     */
    public function store(): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $data = $this->getRequestData();
        
        if ($erro = $this->resolveHashToId($data, 'tipoHash', 'tipo_id', \App\Models\TipoEscolaModel::class)) {
            return $erro;
        }
        if ($erro = $this->resolveHashToId($data, 'etapaHash', 'etapa_ensino_id', \App\Models\EtapaEnsinoModel::class)) {
            return $erro;
        }
        if ($erro = $this->resolveHashToId($data, 'municipioHash', 'municipio_id', \App\Models\MunicipioModel::class)) {
            return $erro;
        }

        $mapped = $this->mapPayload($data);

        if (empty($mapped['escola_code'])) {
            $mapped['escola_code'] = $this->gerarCodigoUnico();
        }

        if (! $this->model->validate($mapped)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }

        try {
            $id = $this->model->skipValidation(true)->insert($mapped);

            if (! $id) {
                return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro ao criar escola.']);
            }

            AuditService::logCreate('escolas', $id, $mapped);

            $novaEscola = $this->model->select('escolas.*, tipo_escolas.tipo AS tipo_nome, tipo_escolas.hash AS tipo_hash, etapa_ensino.etapa AS etapa_nome, etapa_ensino.hash AS etapa_hash, municipios.nome AS municipio_nome, municipios.hash AS municipio_hash')
                ->join('tipo_escolas', 'tipo_escolas.id = escolas.tipo_id', 'left')
                ->join('etapa_ensino', 'etapa_ensino.id = escolas.etapa_ensino_id', 'left')
            ->join('municipios', 'municipios.id = escolas.municipio_id', 'left')
                ->find($id);
            unset($novaEscola['id']);
            return $this->response->setStatusCode(201)->setJSON([
                'message' => 'Escola criada com sucesso.',
                'escola'  => $this->attachTipoHash($novaEscola),
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao criar escola: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro interno ao processar criação.']);
        }
    }

    /**
     * PUT /api/escolas/:id - Atualiza escola
     */
    public function update(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $escola = $this->model->where('hash', $hash)->first();

        if (! $escola) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Escola não encontrada.']);
        }

        $data   = $this->getRequestData();

        if ($erro = $this->resolveHashToId($data, 'tipoHash', 'tipo_id', \App\Models\TipoEscolaModel::class)) {
            return $erro;
        }
        if ($erro = $this->resolveHashToId($data, 'etapaHash', 'etapa_ensino_id', \App\Models\EtapaEnsinoModel::class)) {
            return $erro;
        }
        if ($erro = $this->resolveHashToId($data, 'municipioHash', 'municipio_id', \App\Models\MunicipioModel::class)) {
            return $erro;
        }

        $mapped = $this->mapPayload($data, $escola);

        if (! $this->model->validate(['id' => $escola['id'], ...$mapped])) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }

        try {
            $this->model->skipValidation(true)->update($escola['id'], $mapped);

            AuditService::logUpdate('escolas', $escola['id'], $escola, $mapped);

            $escolaAtualizada = $this->model->select('escolas.*, tipo_escolas.tipo AS tipo_nome, tipo_escolas.hash AS tipo_hash, etapa_ensino.etapa AS etapa_nome, etapa_ensino.hash AS etapa_hash, municipios.nome AS municipio_nome, municipios.hash AS municipio_hash')
                ->join('tipo_escolas', 'tipo_escolas.id = escolas.tipo_id', 'left')
                ->join('etapa_ensino', 'etapa_ensino.id = escolas.etapa_ensino_id', 'left')
            ->join('municipios', 'municipios.id = escolas.municipio_id', 'left')
                ->find($escola['id']);
            unset($escolaAtualizada['id']);
            return $this->response->setStatusCode(200)->setJSON([
                'message' => 'Escola atualizada com sucesso.',
                'escola'  => $this->attachTipoHash($escolaAtualizada),
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao atualizar escola: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro interno ao processar atualização.']);
        }
    }

    /**
     * DELETE /api/escolas/:id - Exclui escola definitivamente
     */
    public function destroy(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $escola = $this->model->where('hash', $hash)->first();

        if (! $escola) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Escola não encontrada.']);
        }

        try {
            // Remove o vínculo de usuários com a escola antes de excluí-la
            \Config\Database::connect()->table('users')->where('school_id', $escola['id'])->update(['school_id' => null]);

            // Zera código interno e INEP para liberar os valores para reaproveitamento em
            // novas escolas. Um índice UNIQUE do MySQL/InnoDB não considera NULL como
            // duplicado, então vários registros soft-deletados podem ter esses campos nulos
            // simultaneamente sem violar a constraint.
            $this->model->skipValidation(true)->update($escola['id'], [
                'escola_code' => null,
                'inep_code'   => null,
            ]);

            $this->model->delete($escola['id']);

            AuditService::logDelete('escolas', $escola['id'], $escola);

            return $this->response->setJSON(['message' => 'Escola excluída com sucesso.']);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao remover escola: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro interno ao processar remoção.']);
        }
    }

    /**
     * Gera próximo código interno único baseado nas 3 primeiras letras do município.
     * Exemplo: "Grajaú" → prefixo "GRA" → "GRA-001", "GRA-002", ...
     */
    private function gerarCodigoUnico(): string
    {
        $db = \Config\Database::connect();

        $row = $db->table('configuracoes')->where('chave', 'municipio_nome')->get()->getRowArray();
        $nome = $row ? $row['valor'] : 'ESC';
        $semAcento = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $nome);
        $prefixo = strtoupper(substr(preg_replace('/[^A-Za-z]/', '', $semAcento), 0, 3));
        if (empty($prefixo)) {
            $prefixo = 'ESC';
        }

        $rows = $db->table('escolas')
            ->select('escola_code')
            ->like('escola_code', $prefixo . '-', 'after')
            ->get()->getResultArray();

        $maximo = 0;
        foreach ($rows as $r) {
            $parte = substr($r['escola_code'], strlen($prefixo) + 1);
            if (is_numeric($parte)) {
                $maximo = max($maximo, (int) $parte);
            }
        }

        return $prefixo . '-' . str_pad($maximo + 1, 3, '0', STR_PAD_LEFT);
    }

    /**
     * Renomeia tipo_hash/etapa_hash (vindos dos joins com tipo_escolas/etapa_ensino)
     * para tipoHash/etapaHash na resposta da API.
     */
    protected function attachTipoHash(array $escola): array
    {
        $escola['tipoHash'] = $escola['tipo_hash'] ?? null;
        $escola['etapaHash'] = $escola['etapa_hash'] ?? null;
        $escola['municipioHash'] = $escola['municipio_hash'] ?? null;
        unset($escola['tipo_hash'], $escola['etapa_hash'], $escola['municipio_hash']);
        return $escola;
    }

    /**
     * Mapeia campos do request para os campos do banco
     */
    protected function mapPayload(array $data, array $current = []): array
    {
        return [
            'nome'             => $data['nome']        ?? $current['nome']             ?? null,
            'municipio_id'     => array_key_exists('municipio_id', $data) ? $data['municipio_id'] : ($current['municipio_id'] ?? null),
            'escola_code'      => $data['codigo']      ?? $current['escola_code']       ?? null,
            'inep_code'        => isset($data['inep'])  ? ($data['inep'] ?: null)       : ($current['inep_code'] ?? null),
            'tipo_id'          => array_key_exists('tipo_id', $data) ? $data['tipo_id'] : ($current['tipo_id'] ?? null),
            'etapa_ensino_id'  => array_key_exists('etapa_ensino_id', $data) ? $data['etapa_ensino_id'] : ($current['etapa_ensino_id'] ?? null),
            'total_estudantes' => (int) ($data['totalAlunos'] ?? $current['total_estudantes'] ?? 0),
            'status'           => ($data['ativo'] ?? true) ? 'active' : 'inactive',
            'endereco'         => $data['endereco']    ?? $current['endereco']          ?? null,
            'regiao'           => $data['bairro']      ?? $current['regiao']            ?? null,
            'telefone'         => $data['telefone']    ?? $current['telefone']          ?? null,
            'gestor'           => $data['diretor']     ?? $current['gestor']            ?? null,
        ];
    }
}
