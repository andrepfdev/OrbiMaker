<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\NoticiaModel;
use App\Services\AuditService;
use App\Services\ImageUploadService;
use CodeIgniter\HTTP\ResponseInterface;

class NoticiasController extends BaseController
{
    protected NoticiaModel $model;

    public function __construct()
    {
        $this->model = new NoticiaModel();
    }

    /**
     * GET /api/noticias
     * Público — lista notícias publicadas com paginação e filtros.
     */
    public function index(): ResponseInterface
    {
        $page  = (int) ($this->request->getGet('page') ?: 1);
        $limit = (int) ($this->request->getGet('per_page') ?: 12);
        $busca = $this->request->getGet('busca');
        $tipo  = $this->request->getGet('tipo');

        $builder = $this->model->where('publicada', 1);

        if ($busca) {
            $builder = $builder->like('titulo', $busca);
        }
        if ($tipo) {
            $builder = $builder->where('tipo', $tipo);
        }

        $noticias = $builder->orderBy('data_publicacao', 'DESC')->orderBy('id', 'DESC')->paginate($limit, 'default', $page);
        $pager    = $this->model->pager;

        foreach ($noticias as &$noticia) {
            unset($noticia['id']);
            $noticia['capa_url_publica'] = $noticia['capa_url']
                ? '/uploads/noticias/' . $noticia['capa_url']
                : null;
        }
        unset($noticia);

        return $this->response->setJSON([
            'data' => $noticias,
            'meta' => [
                'current_page' => $pager->getCurrentPage(),
                'per_page'     => $pager->getPerPage(),
                'total'        => $pager->getTotal(),
                'last_page'    => $pager->getLastPage(),
            ],
        ]);
    }

    /**
     * GET /api/admin/noticias
     * Protegido — lista todas as notícias (rascunhos + publicadas).
     */
    public function indexAdmin(): ResponseInterface
    {
        $userId = $this->getAuthUserId();

        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $page  = (int) ($this->request->getGet('page') ?: 1);
        $limit = (int) ($this->request->getGet('per_page') ?: 20);
        $busca = $this->request->getGet('busca');
        $tipo  = $this->request->getGet('tipo');

        $builder = $this->model;

        if ($busca) {
            $builder = $builder->like('titulo', $busca);
        }
        if ($tipo) {
            $builder = $builder->where('tipo', $tipo);
        }

        $noticias = $builder->orderBy('created_at', 'DESC')->paginate($limit, 'default', $page);
        $pager    = $this->model->pager;

        foreach ($noticias as &$noticia) {
            unset($noticia['id']);
            $noticia['capa_url_publica'] = $noticia['capa_url']
                ? '/uploads/noticias/' . $noticia['capa_url']
                : null;
        }
        unset($noticia);

        return $this->response->setJSON([
            'data' => $noticias,
            'meta' => [
                'current_page' => $pager->getCurrentPage(),
                'per_page'     => $pager->getPerPage(),
                'total'        => $pager->getTotal(),
                'last_page'    => $pager->getLastPage(),
            ],
        ]);
    }

    /**
     * GET /api/noticias/:id
     * Público — detalhe de uma notícia publicada com links anterior/próximo.
     */
    public function show(string $hash): ResponseInterface
    {
        $noticia = $this->model->where('publicada', 1)->where('hash', $hash)->first();

        if (! $noticia) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Notícia não encontrada.']);
        }

        $noticia['capa_url_publica'] = $noticia['capa_url']
            ? '/uploads/noticias/' . $noticia['capa_url']
            : null;

        $db = \Config\Database::connect();

        $anterior = $db->table('noticias')
            ->select('hash, titulo')
            ->where('publicada', 1)
            ->where('deleted_at IS NULL', null, false)
            ->where('data_publicacao <', $noticia['data_publicacao'] ?? '9999-12-31')
            ->where('hash !=', $hash)
            ->orderBy('data_publicacao', 'DESC')
            ->orderBy('id', 'DESC')
            ->limit(1)
            ->get()->getRowArray();

        $proximo = $db->table('noticias')
            ->select('hash, titulo')
            ->where('publicada', 1)
            ->where('deleted_at IS NULL', null, false)
            ->where('data_publicacao >', $noticia['data_publicacao'] ?? '0000-01-01')
            ->where('hash !=', $hash)
            ->orderBy('data_publicacao', 'ASC')
            ->orderBy('id', 'ASC')
            ->limit(1)
            ->get()->getRowArray();

        $noticia['anterior'] = $anterior ?: null;
        $noticia['proximo']  = $proximo  ?: null;

        unset($noticia['id']);
        return $this->response->setJSON($noticia);
    }

    /**
     * POST /api/noticias
     * Protegido — cria notícia.
     */
    public function store(): ResponseInterface
    {
        $userId = $this->getAuthUserId();

        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $data               = $this->getRequestData();
        $data['criado_por'] = $userId;

        if (! $this->model->validate($data)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }

        try {
            $id = $this->model->skipValidation(true)->insert($data);

            if (! $id) {
                return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro ao criar notícia.']);
            }

            AuditService::logCreate('noticias', $id, $data);

            $nova = $this->model->find($id);
            unset($nova['id']);
            return $this->response->setStatusCode(201)->setJSON([
                'message' => 'Notícia criada com sucesso.',
                'noticia' => $nova,
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao criar notícia: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro interno ao processar criação.']);
        }
    }

    /**
     * PUT /api/noticias/:id
     * Protegido — atualiza notícia.
     */
    public function update(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();

        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $noticia = $this->model->where('hash', $hash)->first();

        if (! $noticia) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Notícia não encontrada.']);
        }

        $data           = $this->getRequestData();
        $dataToValidate = array_merge($noticia, $data);

        // Converte booleanos para int antes da validação (in_list[0,1])
        foreach (['publicada', 'destaque'] as $campo) {
            if (isset($dataToValidate[$campo]) && \is_bool($dataToValidate[$campo])) {
                $dataToValidate[$campo] = (int) $dataToValidate[$campo];
            }
        }

        if (! $this->model->validate($dataToValidate)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->model->errors()]);
        }

        try {
            $this->model->skipValidation(true)->update($noticia['id'], $data);

            AuditService::logUpdate('noticias', $noticia['id'], $noticia, $data);

            $atualizada = $this->model->find($noticia['id']);
            unset($atualizada['id']);
            $atualizada['capa_url_publica'] = $atualizada['capa_url']
                ? '/uploads/noticias/' . $atualizada['capa_url']
                : null;
            return $this->response->setJSON([
                'message' => 'Notícia atualizada com sucesso.',
                'noticia' => $atualizada,
            ]);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao atualizar notícia: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro interno ao processar atualização.']);
        }
    }

    /**
     * DELETE /api/noticias/:id
     * Protegido — remove notícia (soft delete).
     */
    public function destroy(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();

        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $noticia = $this->model->where('hash', $hash)->first();

        if (! $noticia) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Notícia não encontrada.']);
        }

        try {
            if ($noticia['capa_url']) {
                ImageUploadService::remover($noticia['capa_url'], 'noticias');
            }

            $this->model->delete($noticia['id']);

            AuditService::logDelete('noticias', $noticia['id'], $noticia);

            return $this->response->setJSON(['message' => 'Notícia removida com sucesso.']);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao remover notícia: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro interno ao processar remoção.']);
        }
    }

    /**
     * POST /api/noticias/:id/capa
     * Protegido — faz upload da imagem de capa.
     */
    public function uploadCapa(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();

        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $noticia = $this->model->where('hash', $hash)->first();

        if (! $noticia) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Notícia não encontrada.']);
        }

        $arquivo = $this->request->getFile('capa');

        if (! $arquivo || ! $arquivo->isValid()) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Nenhuma imagem enviada.']);
        }

        if ($noticia['capa_url']) {
            ImageUploadService::remover($noticia['capa_url'], 'noticias');
        }

        try {
            $nomeArquivo = ImageUploadService::salvar($arquivo, 'noticias', 1280);
        } catch (\InvalidArgumentException $e) {
            return $this->response->setStatusCode(422)->setJSON(['error' => $e->getMessage()]);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao salvar capa da notícia: {error}', ['error' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro ao processar imagem.']);
        }

        $this->model->skipValidation(true)->update($noticia['id'], ['capa_url' => $nomeArquivo]);

        return $this->response->setJSON([
            'capa_url'        => $nomeArquivo,
            'capa_url_publica' => '/uploads/noticias/' . $nomeArquivo,
        ]);
    }

    /**
     * DELETE /api/noticias/:id/capa
     * Protegido — remove a imagem de capa.
     */
    public function removerCapa(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();

        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $noticia = $this->model->where('hash', $hash)->first();

        if (! $noticia) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Notícia não encontrada.']);
        }

        if (! $noticia['capa_url']) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Esta notícia não possui capa.']);
        }

        ImageUploadService::remover($noticia['capa_url'], 'noticias');
        $this->model->skipValidation(true)->update($noticia['id'], ['capa_url' => null]);

        return $this->response->setJSON(['message' => 'Capa removida com sucesso.']);
    }

    /**
     * PUT /api/noticias/:id/destaque
     * Protegido — define esta notícia como destaque (remove destaque das demais).
     */
    public function definirDestaque(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();

        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $noticia = $this->model->where('hash', $hash)->first();

        if (! $noticia) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Notícia não encontrada.']);
        }

        $db = \Config\Database::connect();
        $db->table('noticias')->where('deleted_at IS NULL', null, false)->update(['destaque' => 0]);
        $db->table('noticias')->where('id', $noticia['id'])->update(['destaque' => 1]);

        return $this->response->setJSON(['message' => 'Destaque definido com sucesso.']);
    }
}
