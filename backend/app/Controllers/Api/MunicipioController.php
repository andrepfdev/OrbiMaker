<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\MunicipioModel;
use App\Services\AuditService;
use CodeIgniter\HTTP\ResponseInterface;

class MunicipioController extends BaseController
{
    private MunicipioModel $model;

    public function __construct()
    {
        $this->model = new MunicipioModel();
    }

    /** GET /api/municipios — público: lista para a cascata do cadastro. */
    public function index(): ResponseInterface
    {
        $rows = $this->model
            ->select('hash, nome, uf')
            ->where('status', 'active')
            ->orderBy('nome', 'ASC')
            ->findAll();

        return $this->response->setJSON($rows);
    }

    /** GET /api/admin/municipios — admin: lista completa. */
    public function indexAdmin(): ResponseInterface
    {
        $rows = $this->model->orderBy('nome', 'ASC')->findAll();
        foreach ($rows as &$r) {
            unset($r['id']);
        }

        return $this->response->setJSON($rows);
    }

    public function show(string $hash): ResponseInterface
    {
        $m = $this->model->where('hash', $hash)->first();
        if (! $m) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Município não encontrado.']);
        }
        unset($m['id']);

        return $this->response->setJSON($m);
    }

    public function store(): ResponseInterface
    {
        $data = $this->getRequestData();
        $mapped = [
            'nome'       => trim($data['nome'] ?? ''),
            'uf'         => strtoupper(trim($data['uf'] ?? '')),
            'secretaria' => trim($data['secretaria'] ?? '') ?: null,
            'status'     => ($data['ativo'] ?? true) ? 'active' : 'inactive',
        ];

        if (! $this->model->insert($mapped)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }

        $id = $this->model->getInsertID();
        AuditService::logCreate('municipios', (int) $id, $mapped);

        $novo = $this->model->find($id);
        unset($novo['id']);

        return $this->response->setStatusCode(201)->setJSON(['message' => 'Município criado.', 'municipio' => $novo]);
    }

    public function update(string $hash): ResponseInterface
    {
        $m = $this->model->where('hash', $hash)->first();
        if (! $m) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Município não encontrado.']);
        }

        $data = $this->getRequestData();
        $mapped = [
            'nome'       => array_key_exists('nome', $data) ? trim($data['nome']) : $m['nome'],
            'uf'         => array_key_exists('uf', $data) ? strtoupper(trim($data['uf'])) : $m['uf'],
            'secretaria' => array_key_exists('secretaria', $data) ? (trim($data['secretaria']) ?: null) : $m['secretaria'],
            'status'     => array_key_exists('ativo', $data) ? (($data['ativo'] ? 'active' : 'inactive')) : $m['status'],
        ];

        if (! $this->model->update($m['id'], $mapped)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }

        AuditService::logUpdate('municipios', (int) $m['id'], $m, $mapped);

        $atual = $this->model->find($m['id']);
        unset($atual['id']);

        return $this->response->setJSON(['message' => 'Município atualizado.', 'municipio' => $atual]);
    }

    public function destroy(string $hash): ResponseInterface
    {
        $m = $this->model->where('hash', $hash)->first();
        if (! $m) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Município não encontrado.']);
        }

        $temEscolas = \Config\Database::connect()->table('escolas')
            ->where('municipio_id', $m['id'])->where('deleted_at', null)->countAllResults();
        if ($temEscolas > 0) {
            return $this->response->setStatusCode(409)->setJSON(['error' => 'Há escolas vinculadas a este município.']);
        }

        $this->model->delete($m['id']);
        AuditService::logDelete('municipios', (int) $m['id'], $m);

        return $this->response->setJSON(['message' => 'Município removido.']);
    }
}
