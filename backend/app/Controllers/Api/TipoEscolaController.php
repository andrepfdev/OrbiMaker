<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\TipoEscolaModel;
use App\Services\AuditService;
use CodeIgniter\HTTP\ResponseInterface;

class TipoEscolaController extends BaseController
{
    private TipoEscolaModel $model;

    public function __construct()
    {
        $this->model = new TipoEscolaModel();
    }

    public function index(): ResponseInterface
    {
        $tipos = $this->model->orderBy('tipo', 'ASC')->findAll();
        return $this->response->setJSON($tipos);
    }

    public function store(): ResponseInterface
    {
        $data = $this->getRequestData();

        $payload = [
            'tipo'   => $data['tipo']   ?? '',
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

        AuditService::logCreate('Tipo de Escola', $id, $payload);

        return $this->response->setStatusCode(201)->setJSON($record);
    }

    public function update(string $hash): ResponseInterface
    {
        $tipo = $this->model->where('hash', $hash)->first();
        if (!$tipo) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Tipo de escola não encontrado.']);
        }

        $data = $this->getRequestData();

        $payload = array_filter([
            'tipo'   => $data['tipo']   ?? null,
            'status' => $data['status'] ?? null,
        ], fn($v) => $v !== null);

        $this->model->setValidationRule('tipo', "required|string|max_length[50]|is_unique[tipo_escolas.tipo,id,{$tipo['id']}]");

        if (!$this->model->validate(array_merge(['id' => $tipo['id']], $payload))) {
            return $this->response->setStatusCode(422)->setJSON([
                'error'  => 'Dados inválidos.',
                'errors' => $this->model->errors(),
            ]);
        }

        $this->model->update($tipo['id'], $payload);

        AuditService::logUpdate('Tipo de Escola', $tipo['id'], $tipo, $payload);

        $atualizado = $this->model->find($tipo['id']);
        unset($atualizado['id']);
        return $this->response->setJSON($atualizado);
    }

    public function destroy(string $hash): ResponseInterface
    {
        $tipo = $this->model->where('hash', $hash)->first();
        if (!$tipo) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Tipo de escola não encontrado.']);
        }

        $this->model->delete($tipo['id']);

        AuditService::logDelete('Tipo de Escola', $tipo['id'], $tipo);

        return $this->response->setStatusCode(200)->setJSON(['message' => 'Tipo de escola removido com sucesso.']);
    }
}
