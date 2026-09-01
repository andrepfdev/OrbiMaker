<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\BannerModel;
use App\Services\ImageUploadService;
use App\Services\AuditService;
use CodeIgniter\HTTP\ResponseInterface;

class BannerController extends BaseController
{
    protected BannerModel $model;

    public function __construct()
    {
        $this->model = new BannerModel();
    }

    /**
     * GET /api/banners
     * Público — retorna apenas banners ativos ordenados para exibir na home.
     */
    public function index(): ResponseInterface
    {
        $banners = $this->model->ativos();

        // Monta URL pública da imagem
        foreach ($banners as &$banner) {
            $banner['imagem_url'] = $banner['imagem']
                ? '/uploads/banners/' . $banner['imagem']
                : null;
            unset($banner['id']);
        }

        return $this->response->setJSON($banners);
    }

    /**
     * GET /api/banners/todos
     * Protegido — retorna todos os banners (ativos e inativos) para o dashboard.
     */
    public function todos(): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $banners = $this->model->orderBy('ordem', 'ASC')->findAll();

        foreach ($banners as &$banner) {
            $banner['imagem_url'] = $banner['imagem']
                ? '/uploads/banners/' . $banner['imagem']
                : null;
            unset($banner['id']);
        }

        return $this->response->setJSON($banners);
    }

    /**
     * GET /api/banners/:id
     * Protegido — retorna um banner específico por hash.
     */
    public function show(string $hash): ResponseInterface
    {
        $banner = $this->model->where('hash', $hash)->first();

        if (!$banner) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Banner não encontrado.']);
        }

        $banner['imagem_url'] = $banner['imagem']
            ? '/uploads/banners/' . $banner['imagem']
            : null;
        unset($banner['id']);

        return $this->response->setJSON($banner);
    }

    /**
     * POST /api/banners/upload
     * Protegido — faz upload da imagem e retorna o nome do arquivo gerado.
     */
    public function upload(): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $arquivo = $this->request->getFile('imagem');

        if (!$arquivo) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Nenhum arquivo recebido.']);
        }

        try {
            $nomeArquivo = ImageUploadService::salvar($arquivo, 'banners');
        } catch (\RuntimeException $e) {
            return $this->response->setStatusCode(422)->setJSON(['error' => $e->getMessage()]);
        }

        return $this->response->setStatusCode(201)->setJSON([
            'imagem' => $nomeArquivo,
            'imagem_url' => '/uploads/banners/' . $nomeArquivo,
        ]);
    }

    /**
     * POST /api/banners
     * Protegido — cria um novo banner (sem imagem; use /upload antes).
     */
    public function store(): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $dados = $this->getRequestData();

        $rules = [
            'titulo_linha1' => 'required|max_length[100]',
            'titulo_destaque' => 'required|max_length[100]',
            'titulo_linha3' => 'required|max_length[100]',
        ];

        if (!$this->validate($rules)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->validator->getErrors()]);
        }

        $id = $this->model->insert([
            'badge' => $dados['badge'] ?? null,
            'titulo_linha1' => $dados['titulo_linha1'],
            'titulo_destaque' => $dados['titulo_destaque'],
            'titulo_linha3' => $dados['titulo_linha3'],
            'descricao' => $dados['descricao'] ?? null,
            'imagem' => $dados['imagem'] ?? null,
            'gradient_overlay' => $dados['gradient_overlay'] ?? 'from-black/95 to-black/35',
            'ctas' => $dados['ctas'] ?? null,
            'ordem' => $dados['ordem'] ?? 0,
            'ativo' => $dados['ativo'] ?? true,
        ]);

        AuditService::logCreate('banners', $id, $dados);

        $novo = $this->model->find($id);
        unset($novo['id']);
        return $this->response->setStatusCode(201)->setJSON($novo);
    }

    /**
     * PUT /api/banners/:id
     * Protegido — atualiza um banner existente.
     */
    public function update(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $banner = $this->model->where('hash', $hash)->first();

        if (!$banner) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Banner não encontrado.']);
        }

        $dados = $this->getRequestData();

        $rules = [
            'titulo_linha1' => 'required|max_length[100]',
            'titulo_destaque' => 'required|max_length[100]',
            'titulo_linha3' => 'required|max_length[100]',
        ];

        if (!$this->validate($rules)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->validator->getErrors()]);
        }

        $atualizacao = [
            'badge' => $dados['badge'] ?? null,
            'titulo_linha1' => $dados['titulo_linha1'],
            'titulo_destaque' => $dados['titulo_destaque'],
            'titulo_linha3' => $dados['titulo_linha3'],
            'descricao' => $dados['descricao'] ?? null,
            'imagem' => $dados['imagem'] ?? $banner['imagem'],
            'gradient_overlay' => $dados['gradient_overlay'] ?? $banner['gradient_overlay'],
            'ctas' => $dados['ctas'] ?? $banner['ctas'],
            'ordem' => $dados['ordem'] ?? $banner['ordem'],
            'ativo' => $dados['ativo'] ?? $banner['ativo'],
        ];

        $this->model->update($banner['id'], $atualizacao);

        AuditService::logUpdate('banners', $banner['id'], $banner, $atualizacao);

        $atualizado = $this->model->find($banner['id']);
        unset($atualizado['id']);
        $atualizado['imagem_url'] = $atualizado['imagem'] ? '/uploads/banners/' . $atualizado['imagem'] : null;
        return $this->response->setJSON($atualizado);
    }

    /**
     * DELETE /api/banners/:id/imagem
     * Protegido — remove apenas a imagem do banner, mantendo o registro.
     */
    public function destroyImagem(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $banner = $this->model->where('hash', $hash)->first();

        if (!$banner) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Banner não encontrado.']);
        }

        if (!$banner['imagem']) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Banner não possui imagem.']);
        }

        ImageUploadService::remover($banner['imagem'], 'banners');

        $this->model->update($banner['id'], ['imagem' => null]);

        AuditService::logUpdate('banners', $banner['id'], ['imagem' => $banner['imagem']], ['imagem' => null]);

        return $this->response->setJSON(['message' => 'Imagem removida com sucesso.']);
    }

    /**
     * DELETE /api/banners/:id
     * Protegido — remove o banner e seu arquivo de imagem do servidor.
     */
    public function destroy(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $banner = $this->model->where('hash', $hash)->first();

        if (!$banner) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Banner não encontrado.']);
        }

        if ($banner['imagem']) {
            ImageUploadService::remover($banner['imagem'], 'banners');
        }

        $this->model->delete($banner['id']);

        AuditService::logDelete('banners', $banner['id'], $banner);

        return $this->response->setJSON(['message' => 'Banner removido com sucesso.']);
    }
}
