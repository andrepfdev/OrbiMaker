<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\AreaConhecimentoModel;
use App\Services\AuditService;
use CodeIgniter\HTTP\ResponseInterface;

class AreaConhecimentoController extends BaseController
{
    private AreaConhecimentoModel $model;

    public function __construct()
    {
        $this->model = new AreaConhecimentoModel();
    }

    public function index(): ResponseInterface
    {
        $areas = $this->model->orderBy('area', 'ASC')->findAll();
        return $this->response->setJSON($areas);
    }

    public function store(): ResponseInterface
    {
        $data = $this->getRequestData();

        $payload = [
            'area'   => $data['area']   ?? '',
            'cor'    => $data['cor']    ?? null,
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

        AuditService::logCreate('Área de Conhecimento', $id, $payload);

        return $this->response->setStatusCode(201)->setJSON($record);
    }

    public function update(string $hash): ResponseInterface
    {
        $area = $this->model->where('hash', $hash)->first();
        if (!$area) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Área de conhecimento não encontrada.']);
        }

        $data = $this->getRequestData();

        $payload = array_filter([
            'area'   => $data['area']   ?? null,
            'cor'    => $data['cor']    ?? null,
            'status' => $data['status'] ?? null,
        ], fn($v) => $v !== null);

        if (!$this->model->validate(array_merge(['id' => $area['id']], $payload))) {
            return $this->response->setStatusCode(422)->setJSON([
                'error'  => 'Dados inválidos.',
                'errors' => $this->model->errors(),
            ]);
        }

        $this->model->update($area['id'], $payload);

        AuditService::logUpdate('Área de Conhecimento', $area['id'], $area, $payload);

        $atualizada = $this->model->find($area['id']);
        unset($atualizada['id']);
        return $this->response->setJSON($atualizada);
    }

    public function destroy(string $hash): ResponseInterface
    {
        $area = $this->model->where('hash', $hash)->first();
        if (!$area) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Área de conhecimento não encontrada.']);
        }

        $this->model->delete($area['id']);

        AuditService::logDelete('Área de Conhecimento', $area['id'], $area);

        return $this->response->setStatusCode(200)->setJSON(['message' => 'Área removida com sucesso.']);
    }
}
