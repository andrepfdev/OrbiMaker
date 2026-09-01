<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\MaterialModel;
use App\Services\DocumentUploadService;
use CodeIgniter\HTTP\ResponseInterface;

class MateriaisController extends BaseController
{
    private MaterialModel $model;

    public function __construct()
    {
        $this->model = new MaterialModel();
    }

    /**
     * POST /api/modulos/:moduloId/materiais
     * Cria um material (aula) no módulo. ordem_exibicao é calculado automaticamente.
     */
    public function store(string $moduloHash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $dados = $this->getRequestData();

        $db = \Config\Database::connect();

        $modulo = $db->table('modulos')
            ->where('hash', $moduloHash)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$modulo) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Módulo não encontrado.']);
        }

        $moduloId = $modulo['id'];

        if (!isset($dados['ordem_exibicao'])) {
            $count = $db->table('materiais')
                ->where('modulo_id', $moduloId)
                ->countAllResults();
            $dados['ordem_exibicao'] = $count + 1;
        }

        $inserir = [
            'modulo_id'      => $moduloId,
            'titulo'         => $dados['titulo'] ?? '',
            'descricao'      => $dados['descricao'] ?? null,
            'tipo'           => $dados['tipo'] ?? '',
            'url'            => $dados['url'] ?? null,
            'conteudo_html'  => $dados['conteudo_html'] ?? null,
            'duracao'        => $dados['duracao'] ?? null,
            'ordem_exibicao' => $dados['ordem_exibicao'],
        ];

        if (!$this->model->validate($inserir)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }

        $id = $this->model->insert($inserir);

        $novo = $this->model->find($id);
        unset($novo['id']);
        return $this->response->setStatusCode(201)->setJSON($novo);
    }

    /**
     * PUT /api/materiais/:id
     * Atualiza um material existente.
     */
    public function update(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $material = $this->model->where('hash', $hash)->first();

        if (!$material) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Material não encontrado.']);
        }

        $dados = $this->getRequestData();

        $validationData = [
            'modulo_id'      => $material['modulo_id'],
            'titulo'         => $dados['titulo'] ?? $material['titulo'],
            'descricao'      => $dados['descricao'] ?? $material['descricao'],
            'tipo'           => $dados['tipo'] ?? $material['tipo'],
            'url'            => $dados['url'] ?? $material['url'],
            'ordem_exibicao' => $dados['ordem_exibicao'] ?? $material['ordem_exibicao'],
        ];

        if (!$this->model->validate($validationData)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }

        $this->model->update($material['id'], [
            'titulo'         => $validationData['titulo'],
            'descricao'      => $validationData['descricao'],
            'tipo'           => $validationData['tipo'],
            'url'            => $validationData['url'],
            'conteudo_html'  => $dados['conteudo_html'] ?? $material['conteudo_html'],
            'duracao'        => $dados['duracao'] ?? $material['duracao'],
            'ordem_exibicao' => $validationData['ordem_exibicao'],
        ]);

        $atualizado = $this->model->find($material['id']);
        unset($atualizado['id']);
        return $this->response->setJSON($atualizado);
    }

    /**
     * POST /api/materiais/:id/arquivo
     * Faz upload de um documento (PDF, DOCX, PPTX) e atualiza o campo url.
     */
    public function uploadArquivo(string $hash): ResponseInterface
    {
        $material = $this->model->where('hash', $hash)->first();

        if (!$material) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Material não encontrado.']);
        }

        $arquivo = $this->request->getFile('arquivo');

        if (!$arquivo) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Nenhum arquivo recebido.']);
        }

        if ($material['url'] && str_starts_with($material['url'], '/uploads/materiais/')) {
            DocumentUploadService::remover(basename($material['url']), 'materiais');
        }

        try {
            $nomeArquivo = DocumentUploadService::salvar($arquivo, 'materiais');
        } catch (\RuntimeException $e) {
            return $this->response->setStatusCode(422)->setJSON(['error' => $e->getMessage()]);
        }

        $url = '/uploads/materiais/' . $nomeArquivo;
        $this->model->update($material['id'], ['url' => $url]);

        return $this->response->setJSON(['url' => $url]);
    }

    /**
     * DELETE /api/materiais/:id
     * Remove o material e o arquivo associado (se existir).
     */
    public function destroy(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $material = $this->model->where('hash', $hash)->first();

        if (!$material) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Material não encontrado.']);
        }

        if ($material['url'] && str_starts_with($material['url'], '/uploads/materiais/')) {
            DocumentUploadService::remover(basename($material['url']), 'materiais');
        }

        $this->model->delete($material['id']);

        return $this->response->setJSON(['message' => 'Material removido com sucesso.']);
    }
}
