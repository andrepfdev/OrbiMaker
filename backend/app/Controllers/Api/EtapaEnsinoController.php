<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\EtapaEnsinoModel;
use App\Services\AuditService;
use CodeIgniter\HTTP\ResponseInterface;

class EtapaEnsinoController extends BaseController
{
    private EtapaEnsinoModel $model;

    public function __construct()
    {
        $this->model = new EtapaEnsinoModel();
    }

    public function index(): ResponseInterface
    {
        $etapas = $this->model->orderBy('etapa', 'ASC')->findAll();
        return $this->response->setJSON($etapas);
    }

    public function store(): ResponseInterface
    {
        $data = $this->getRequestData();

        $payload = [
            'etapa'  => $data['etapa']  ?? '',
            'status' => $data['status'] ?? 'active',
        ];

        if (!$this->model->validate($payload)) {
            return $this->response->setStatusCode(422)->setJSON([
                'error'  => 'Dados inválidos.',
                'errors' => $this->model->errors(),
            ]);
        }

        $id = $this->model->insert($payload);
        $record = $this->model->find($id);
        unset($record['id']);

        AuditService::logCreate('Etapa de Ensino', $id, $payload);

        return $this->response->setStatusCode(201)->setJSON($record);
    }

    public function update(string $hash): ResponseInterface
    {
        $etapa = $this->model->where('hash', $hash)->first();
        if (!$etapa) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Etapa de ensino não encontrada.']);
        }

        $data = $this->getRequestData();

        $payload = array_filter([
            'etapa'  => $data['etapa']  ?? null,
            'status' => $data['status'] ?? null,
        ], fn($v) => $v !== null);

        if (!$this->model->validate(array_merge(['id' => $etapa['id']], $payload))) {
            return $this->response->setStatusCode(422)->setJSON([
                'error'  => 'Dados inválidos.',
                'errors' => $this->model->errors(),
            ]);
        }

        $this->model->update($etapa['id'], $payload);

        AuditService::logUpdate('Etapa de Ensino', $etapa['id'], $etapa, $payload);

        $atualizada = $this->model->find($etapa['id']);
        unset($atualizada['id']);
        return $this->response->setJSON($atualizada);
    }

    public function destroy(string $hash): ResponseInterface
    {
        $etapa = $this->model->where('hash', $hash)->first();
        if (!$etapa) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Etapa de ensino não encontrada.']);
        }

        $this->model->delete($etapa['id']);

        AuditService::logDelete('Etapa de Ensino', $etapa['id'], $etapa);

        return $this->response->setStatusCode(200)->setJSON(['message' => 'Etapa removida com sucesso.']);
    }
}
