<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\TrilhaModel;
use App\Services\ImageUploadService;
use CodeIgniter\HTTP\ResponseInterface;

class TrilhasController extends BaseController
{
    /**
     * GET /api/trilhas
     * Público — lista trilhas publicadas com contagem de módulos e aulas.
     * Se houver JWT válido, inclui o percentual de progresso do usuário.
     */
    public function index(): ResponseInterface
    {
        $db     = \Config\Database::connect();
        $userId = $this->getAuthUserId();

        $limit  = (int)   ($this->request->getGet('per_page') ?? 0);
        $etapa  = (string)($this->request->getGet('etapa') ?? '');
        $termo  = (string)($this->request->getGet('termo') ?? '');
        $regiao = (string)($this->request->getGet('regiao') ?? '');

        $builder = $db->table('trilhas t')
            ->select('t.id, t.hash, t.titulo, t.descricao, t.slug, t.area_color, t.regiao, t.nivel, t.publicada, t.restrita, t.duracao, t.capa_url, t.criado_por, ac.area, ae.etapa, u.name AS formador_nome')
            ->join('area_conhecimento ac', 'ac.id = t.area_conhecimento_id', 'left')
            ->join('etapa_ensino ae', 'ae.id = t.etapa_ensino_id', 'left')
            ->join('users u', 'u.id = t.criado_por', 'left')
            ->where('t.publicada', 1)
            ->orderBy('t.created_at', 'DESC');

        if ($etapa !== '') {
            $builder->where('ae.etapa', $etapa);
        }
        if ($regiao !== '') {
            $builder->where('t.regiao', $regiao);
        }
        if ($termo !== '') {
            $builder->groupStart()
                ->like('t.titulo', $termo)
                ->orLike('t.descricao', $termo)
                ->groupEnd();
        }
        if ($limit > 0) {
            $builder->limit($limit);
        }

        $trilhas = $builder->get()->getResultArray();

        // Carrega contagens de módulos e aulas em 2 queries agregadas (elimina N+1)
        $modulosMap = [];
        foreach ($db->table('modulos')->select('trilha_id, COUNT(*) AS total')->where('deleted_at IS NULL', null, false)->groupBy('trilha_id')->get()->getResultArray() as $row) {
            $modulosMap[(int) $row['trilha_id']] = (int) $row['total'];
        }

        $aulasMap = [];
        foreach ($db->table('materiais mat')->select('m.trilha_id, COUNT(mat.id) AS total')->join('modulos m', 'm.id = mat.modulo_id')->where('m.deleted_at IS NULL', null, false)->groupBy('m.trilha_id')->get()->getResultArray() as $row) {
            $aulasMap[(int) $row['trilha_id']] = (int) $row['total'];
        }

        // Pré-carrega progresso do usuário (se autenticado)
        $progressoMap = [];
        if ($userId) {
            $inscricoes = $db->table('inscricoes')
                ->select('trilha_id, percentual_conclusao')
                ->where('usuario_id', $userId)
                ->where('deleted_at IS NULL', null, false)
                ->where('trilha_id IS NOT NULL', null, false)
                ->get()
                ->getResultArray();

            foreach ($inscricoes as $i) {
                $progressoMap[(int) $i['trilha_id']] = (int) $i['percentual_conclusao'];
            }
        }

        $resultado = [];
        foreach ($trilhas as $t) {
            $trilhaId = (int) $t['id'];

            $resultado[] = [
                'hash'       => $t['hash'],
                'slug'       => $t['slug'] ?? '',
                'titulo'     => $t['titulo'],
                'descricao'  => $t['descricao'] ?? '',
                'regiao'     => $t['regiao'] ?? null,
                'nivel'      => $t['nivel'] ?? null,
                'area'       => $t['area'] ?? '',
                'areaColor'  => $t['area_color'] ?: 'blue',
                'etapa'      => $t['etapa'] ?? '',
                'formador'   => $t['formador_nome'] ?? '',
                'formadorId' => $t['criado_por'] ? ($this->getUserHash($db, (int) $t['criado_por'])) : null,
                'duracao'    => $t['duracao'] ?? '',
                'publicada'  => (bool) $t['publicada'],
                'restrita'   => (bool) $t['restrita'],
                'capa'       => $t['capa_url'] ? '/uploads/trilhas/' . $t['capa_url'] : null,
                'totalModulos' => $modulosMap[$trilhaId] ?? 0,
                'totalAulas'   => $aulasMap[$trilhaId] ?? 0,
                'progresso'    => $progressoMap[$trilhaId] ?? 0,
                'modulos'    => [],
            ];
        }

        return $this->response->setJSON($resultado);
    }

    /**
     * GET /api/trilhas/:id
     * Público — retorna trilha completa com módulos e materiais aninhados.
     * Se houver JWT válido, inclui o progresso do usuário por módulo.
     */
    public function show(string $hash): ResponseInterface
    {
        $db = \Config\Database::connect();

        $trilha = $db->table('trilhas t')
            ->select('t.*, ac.area, ae.etapa, u.name AS formador_nome')
            ->join('area_conhecimento ac', 'ac.id = t.area_conhecimento_id', 'left')
            ->join('etapa_ensino ae', 'ae.id = t.etapa_ensino_id', 'left')
            ->join('users u', 'u.id = t.criado_por', 'left')
            ->where('t.hash', $hash)
            ->get()
            ->getRowArray();

        if (!$trilha) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Trilha não encontrada.']);
        }

        $id = (int) $trilha['id'];

        // Lê JWT opcional — retorna null se ausente ou inválido
        $userId = $this->getAuthUserId();

        // Pré-carrega inscrição, módulos e aulas concluídas pelo usuário (se autenticado)
        $modulosConcluidos = [];
        $aulasConcluidas   = [];
        if ($userId) {
            $inscricao = $db->table('inscricoes')
                ->where('usuario_id', $userId)
                ->where('trilha_id', $id)
                ->where('deleted_at IS NULL', null, false)
                ->get()
                ->getRowArray();

            if ($inscricao) {
                $inscricaoId = (int) $inscricao['id'];

                $progModulos = $db->table('progresso_modulos')
                    ->where('inscricao_id', $inscricaoId)
                    ->where('concluido', 1)
                    ->get()
                    ->getResultArray();

                foreach ($progModulos as $p) {
                    $modulosConcluidos[(int) $p['modulo_id']] = true;
                }

                $progAulas = $db->table('progresso_aulas')
                    ->where('inscricao_id', $inscricaoId)
                    ->where('concluida', 1)
                    ->get()
                    ->getResultArray();

                foreach ($progAulas as $p) {
                    $aulasConcluidas[(int) $p['aula_id']] = true;
                }
            }
        }

        $modulos = $db->table('modulos')
            ->where('trilha_id', $id)
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('ordem_exibicao', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($modulos as &$modulo) {
            $moduloId  = (int) $modulo['id'];
            $concluido = isset($modulosConcluidos[$moduloId]);

            $materiais = $db->table('materiais')
                ->where('modulo_id', $moduloId)
                ->orderBy('ordem_exibicao', 'ASC')
                ->get()
                ->getResultArray();

            $aulas = [];
            foreach ($materiais as $m) {
                $aulaId  = (int) $m['id'];
                $aulas[] = [
                    'hash'         => $m['hash'] ?? null,
                    'titulo'       => $m['titulo'],
                    'tipo'         => $m['tipo'],
                    'duracao'      => $m['duracao'] ?? '—',
                    'videoUrl'     => $m['tipo'] === 'video' ? $m['url'] : null,
                    'conteudoHtml' => $m['conteudo_html'] ?? null,
                    'url'          => $m['url'],
                    'arquivos'     => [],
                    'concluida'    => isset($aulasConcluidas[$aulaId]),
                ];
            }

            // Avaliação do módulo (resumo — questões carregadas sob demanda)
            $avaliacaoRow = $db->table('avaliacoes')
                ->where('modulo_id', $moduloId)
                ->where('deleted_at IS NULL', null, false)
                ->get()
                ->getRowArray();

            $avaliacao = null;
            if ($avaliacaoRow) {
                $totalQuestoes = $db->table('questoes')
                    ->where('avaliacao_id', $avaliacaoRow['id'])
                    ->where('deleted_at IS NULL', null, false)
                    ->countAllResults();

                $avaliacao = [
                    'hash'           => $avaliacaoRow['hash'] ?? null,
                    'titulo'         => $avaliacaoRow['titulo'],
                    'nota_minima'    => (float) $avaliacaoRow['nota_minima'],
                    'tentativas_max' => (int) $avaliacaoRow['tentativas_max'],
                    'tipo'           => $avaliacaoRow['tipo'],
                    'total_questoes' => $totalQuestoes,
                ];
            }

            $bnccCodigos = array_values(array_filter(array_map(
                'trim',
                explode(',', (string) ($modulo['bncc_codigos'] ?? ''))
            )));

            $modulo = [
                'hash'         => $modulo['hash'],
                'titulo'       => $modulo['titulo'],
                'descricao'    => $modulo['descricao'] ?? '',
                'objetivo'     => $modulo['objetivo'] ?? null,
                'bnccCodigos'  => $bnccCodigos,
                'xp'           => (int) ($modulo['xp'] ?? 0),
                'concluido'    => $concluido,
                'aulas'        => $aulas,
                'avaliacao'    => $avaliacao,
            ];
        }
        unset($modulo);

        $resposta = [
            'hash'       => $trilha['hash'],
            'slug'       => $trilha['slug'] ?? '',
            'titulo'     => $trilha['titulo'],
            'descricao'  => $trilha['descricao'] ?? '',
            'regiao'     => $trilha['regiao'] ?? null,
            'nivel'      => $trilha['nivel'] ?? null,
            'area'       => $trilha['area'] ?? '',
            'areaColor'  => $trilha['area_color'] ?: 'blue',
            'etapa'      => $trilha['etapa'] ?? '',
            'formador'   => $trilha['formador_nome'] ?? '',
            'formadorId' => $trilha['criado_por'] ? $this->getUserHash($db, (int) $trilha['criado_por']) : null,
            'duracao'    => $trilha['duracao'] ?? '',
            'publicada'  => (bool) $trilha['publicada'],
            'restrita'   => (bool) $trilha['restrita'],
            'capa'       => $trilha['capa_url'] ? '/uploads/trilhas/' . $trilha['capa_url'] : null,
            'modulos'    => $modulos,
        ];

        return $this->response->setJSON($resposta);
    }

    /**
     * GET /api/admin/trilhas/:id
     * Protegido — retorna trilha completa com módulos e materiais em formato bruto para edição.
     */
    public function showAdmin(string $hash): ResponseInterface
    {
        $db = \Config\Database::connect();

        $trilha = $db->table('trilhas')
            ->select('trilhas.*, area_conhecimento.hash AS area_hash, etapa_ensino.hash AS etapa_hash, users.hash AS criado_hash')
            ->join('area_conhecimento', 'area_conhecimento.id = trilhas.area_conhecimento_id', 'left')
            ->join('etapa_ensino', 'etapa_ensino.id = trilhas.etapa_ensino_id', 'left')
            ->join('users', 'users.id = trilhas.criado_por', 'left')
            ->where('trilhas.hash', $hash)
            ->get()
            ->getRowArray();

        if (!$trilha) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Trilha não encontrada.']);
        }

        $modulos = $db->table('modulos')
            ->where('trilha_id', $trilha['id'])
            ->where('deleted_at', null)
            ->orderBy('ordem_exibicao', 'ASC')
            ->get()
            ->getResultArray();

        foreach ($modulos as &$modulo) {
            $moduloId = $modulo['id'];
            unset($modulo['id'], $modulo['trilha_id']);
            $modulo['ordem_exibicao'] = (int) $modulo['ordem_exibicao'];

            $materiais = $db->table('materiais')
                ->where('modulo_id', $moduloId)
                ->orderBy('ordem_exibicao', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($materiais as &$mat) {
                unset($mat['id'], $mat['modulo_id']);
                $mat['ordem_exibicao'] = (int) $mat['ordem_exibicao'];
            }
            unset($mat);

            $modulo['materiais'] = $materiais;

            // Avaliação do módulo (resumo)
            $avaliacaoRow = $db->table('avaliacoes')
                ->where('modulo_id', $moduloId)
                ->where('deleted_at IS NULL', null, false)
                ->get()
                ->getRowArray();

            $avaliacao = null;
            if ($avaliacaoRow) {
                $totalQuestoes = $db->table('questoes')
                    ->where('avaliacao_id', $avaliacaoRow['id'])
                    ->where('deleted_at IS NULL', null, false)
                    ->countAllResults();

                $avaliacao = [
                    'hash'           => $avaliacaoRow['hash'] ?? null,
                    'titulo'         => $avaliacaoRow['titulo'],
                    'nota_minima'    => (float) $avaliacaoRow['nota_minima'],
                    'tentativas_max' => (int) $avaliacaoRow['tentativas_max'],
                    'tipo'           => $avaliacaoRow['tipo'],
                    'total_questoes' => $totalQuestoes,
                ];
            }
            $modulo['avaliacao'] = $avaliacao;
        }
        unset($modulo);

        $trilha['area_conhecimento_id'] = (int) $trilha['area_conhecimento_id'];
        $trilha['etapa_ensino_id']     = (int) $trilha['etapa_ensino_id'];
        $trilha['criado_por']          = (int) $trilha['criado_por'];
        $trilha['publicada']           = (bool) $trilha['publicada'];
        $trilha['restrita']            = (bool) $trilha['restrita'];
        $trilha['capa_url']            = $trilha['capa_url']
            ? '/uploads/trilhas/' . $trilha['capa_url']
            : null;
        $trilha['areaHash']             = $trilha['area_hash'] ?? null;
        $trilha['etapaHash']            = $trilha['etapa_hash'] ?? null;
        $trilha['criadoHash']           = $trilha['criado_hash'] ?? null;
        $trilha['modulos']             = $modulos;
        unset($trilha['id'], $trilha['area_hash'], $trilha['etapa_hash'], $trilha['criado_hash']);

        return $this->response->setJSON($trilha);
    }

    /**
     * GET /api/admin/trilhas
     * Protegido — lista TODAS as trilhas (publicadas e rascunhos) para o dashboard.
     */
    public function indexAdmin(): ResponseInterface
    {
        $db = \Config\Database::connect();

        $trilhas = $db->table('trilhas t')
            ->select('t.id, t.hash, t.titulo, t.descricao, t.slug, t.area_color, t.publicada, t.restrita,
                      t.duracao, t.capa_url, t.criado_por,
                      t.area_conhecimento_id, t.etapa_ensino_id,
                      ac.area, ae.etapa, u.name AS formador_nome')
            ->join('area_conhecimento ac', 'ac.id = t.area_conhecimento_id', 'left')
            ->join('etapa_ensino ae', 'ae.id = t.etapa_ensino_id', 'left')
            ->join('users u', 'u.id = t.criado_por', 'left')
            ->orderBy('t.id', 'DESC')
            ->get()
            ->getResultArray();

        $resultado = [];
        foreach ($trilhas as $t) {
            $trilhaId = (int) $t['id'];

            $totalModulos = $db->table('modulos')
                ->where('trilha_id', $trilhaId)
                ->where('deleted_at', null)
                ->countAllResults();

            $totalAulas = $db->table('materiais m')
                ->join('modulos mo', 'mo.id = m.modulo_id')
                ->where('mo.trilha_id', $trilhaId)
                ->where('mo.deleted_at', null)
                ->countAllResults();

            $totalInscritos = $db->table('inscricoes')
                ->where('trilha_id', $trilhaId)
                ->where('deleted_at', null)
                ->countAllResults();

            $progressoMedio = 0;
            if ($totalInscritos > 0) {
                $row = $db->table('inscricoes')
                    ->selectAvg('percentual_conclusao', 'media')
                    ->where('trilha_id', $trilhaId)
                    ->where('deleted_at', null)
                    ->get()->getRow();
                $progressoMedio = (int) round((float) ($row->media ?? 0));
            }

            $resultado[] = [
                'hash'                => $t['hash'],
                'slug'                => $t['slug'] ?? '',
                'titulo'              => $t['titulo'],
                'descricao'           => $t['descricao'] ?? '',
                'area'                => $t['area'] ?? '',
                'areaColor'           => $t['area_color'] ?: 'blue',
                'etapa'               => $t['etapa'] ?? '',
                'formador'            => $t['formador_nome'] ?? '',
                'formadorId'          => $t['criado_por'] ? $this->getUserHash($db, (int) $t['criado_por']) : null,
                'duracao'             => $t['duracao'] ?? '',
                'publicada'           => (bool) $t['publicada'],
                'restrita'            => (bool) $t['restrita'],
                'capa_url'            => $t['capa_url'] ? '/uploads/trilhas/' . $t['capa_url'] : null,
                'totalModulos'        => $totalModulos,
                'totalAulas'          => $totalAulas,
                'totalInscritos'      => $totalInscritos,
                'progressoMedio'      => $progressoMedio,
                'area_conhecimento_id' => (int) $t['area_conhecimento_id'],
                'etapa_ensino_id'     => (int) $t['etapa_ensino_id'],
            ];
        }

        return $this->response->setJSON($resultado);
    }

    /**
     * POST /api/trilhas
     * Protegido — cria uma nova trilha. Criado_por extraído do JWT.
     */
    public function store(): ResponseInterface
    {
        $userId = $this->getAuthUserId();

        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $dados  = $this->getRequestData();
        $model  = new TrilhaModel();

        if ($erro = $this->resolveHashToId($dados, 'areaHash', 'area_conhecimento_id', \App\Models\AreaConhecimentoModel::class)) {
            return $erro;
        }
        if ($erro = $this->resolveHashToId($dados, 'etapaHash', 'etapa_ensino_id', \App\Models\EtapaEnsinoModel::class)) {
            return $erro;
        }

        $validationData = [
            'titulo'               => $dados['titulo'] ?? null,
            'descricao'            => $dados['descricao'] ?? null,
            'area_conhecimento_id' => $dados['area_conhecimento_id'] ?? null,
            'etapa_ensino_id'      => $dados['etapa_ensino_id'] ?? null,
        ];

        if (!$model->validate($validationData)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $model->errors()]);
        }

        $slug = $this->gerarSlug($validationData['titulo']);
        $db   = \Config\Database::connect();
        $base = $slug;
        $i    = 1;
        while ($db->table('trilhas')->where('slug', $slug)->countAllResults() > 0) {
            $slug = $base . '-' . $i++;
        }

        $id = $model->insert([
            'titulo'               => $validationData['titulo'],
            'descricao'            => $validationData['descricao'],
            'area_conhecimento_id' => $validationData['area_conhecimento_id'],
            'etapa_ensino_id'      => $validationData['etapa_ensino_id'],
            'criado_por'           => $userId,
            'slug'                 => $slug,
            'area_color'           => $dados['area_color'] ?? 'blue',
            'publicada'            => $dados['publicada'] ?? false,
            'restrita'             => $dados['restrita'] ?? false,
            'duracao'              => $dados['duracao'] ?? null,
        ]);

        $nova = $model->find($id);
        unset($nova['id']);
        return $this->response->setStatusCode(201)->setJSON($nova);
    }

    /**
     * PUT /api/trilhas/:id
     * Protegido — atualiza dados da trilha.
     */
    public function update(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $model  = new TrilhaModel();
        $trilha = $model->where('hash', $hash)->first();

        if (!$trilha) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Trilha não encontrada.']);
        }

        $dados = $this->getRequestData();

        if ($erro = $this->resolveHashToId($dados, 'areaHash', 'area_conhecimento_id', \App\Models\AreaConhecimentoModel::class)) {
            return $erro;
        }
        if ($erro = $this->resolveHashToId($dados, 'etapaHash', 'etapa_ensino_id', \App\Models\EtapaEnsinoModel::class)) {
            return $erro;
        }

        $validationData = [
            'titulo'               => $dados['titulo'] ?? $trilha['titulo'],
            'descricao'            => $dados['descricao'] ?? $trilha['descricao'],
            'area_conhecimento_id' => $dados['area_conhecimento_id'] ?? $trilha['area_conhecimento_id'],
            'etapa_ensino_id'      => $dados['etapa_ensino_id'] ?? $trilha['etapa_ensino_id'],
        ];

        // Em atualizações parciais os FKs podem estar nulos no registro existente;
        // validamos apenas os campos textuais obrigatórios e deixamos os numéricos opcionais.
        $model->setValidationRules([
            'titulo'               => 'required|string|max_length[255]',
            'descricao'            => 'permit_empty|string',
            'area_conhecimento_id' => 'permit_empty|integer',
            'etapa_ensino_id'      => 'permit_empty|integer',
        ]);

        if (!$model->validate($validationData)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $model->errors()]);
        }

        $areaId   = $validationData['area_conhecimento_id'] ?: null;
        $etapaId  = $validationData['etapa_ensino_id'] ?: null;

        $model->update($trilha['id'], [
            'titulo'               => $validationData['titulo'],
            'descricao'            => $validationData['descricao'],
            'area_conhecimento_id' => $areaId,
            'etapa_ensino_id'      => $etapaId,
            'area_color'           => $dados['area_color'] ?? $trilha['area_color'],
            'publicada'            => $dados['publicada'] ?? $trilha['publicada'],
            'restrita'             => $dados['restrita'] ?? $trilha['restrita'],
            'duracao'              => $dados['duracao'] ?? $trilha['duracao'],
        ]);

        $atualizada = $model->find($trilha['id']);
        unset($atualizada['id']);
        $atualizada['capa_url'] = $atualizada['capa_url'] ? '/uploads/trilhas/' . $atualizada['capa_url'] : null;
        return $this->response->setJSON($atualizada);
    }

    /**
     * DELETE /api/trilhas/:id
     * Protegido — remove a trilha.
     */
    public function destroy(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $model  = new TrilhaModel();
        $trilha = $model->where('hash', $hash)->first();

        if (!$trilha) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Trilha não encontrada.']);
        }

        if ($trilha['capa_url']) {
            ImageUploadService::remover($trilha['capa_url'], 'trilhas');
        }

        $model->delete($trilha['id']);

        return $this->response->setJSON(['message' => 'Trilha removida com sucesso.']);
    }

    /**
     * POST /api/trilhas/:id/capa
     * Protegido — faz upload da imagem de capa e atualiza capa_url.
     */
    public function uploadCapa(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $model  = new TrilhaModel();
        $trilha = $model->where('hash', $hash)->first();

        if (!$trilha) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Trilha não encontrada.']);
        }

        $arquivo = $this->request->getFile('capa');

        if (!$arquivo) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Nenhum arquivo recebido.']);
        }

        // Remove capa anterior se existir
        if ($trilha['capa_url']) {
            ImageUploadService::remover($trilha['capa_url'], 'trilhas');
        }

        try {
            $nomeArquivo = ImageUploadService::salvar($arquivo, 'trilhas', 1280);
        } catch (\RuntimeException $e) {
            return $this->response->setStatusCode(422)->setJSON(['error' => $e->getMessage()]);
        }

        $model->update($trilha['id'], ['capa_url' => $nomeArquivo]);

        return $this->response->setJSON([
            'capa_url'    => $nomeArquivo,
            'capa_url_publica' => '/uploads/trilhas/' . $nomeArquivo,
        ]);
    }

    /**
     * DELETE /api/trilhas/:id/capa
     * Protegido — remove a imagem de capa da trilha.
     */
    public function removerCapa(string $hash): ResponseInterface
    {
        $model  = new TrilhaModel();
        $trilha = $model->where('hash', $hash)->first();

        if (!$trilha) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Trilha não encontrada.']);
        }

        if ($trilha['capa_url']) {
            ImageUploadService::remover($trilha['capa_url'], 'trilhas');
            $model->update($trilha['id'], ['capa_url' => null]);
        }

        return $this->response->setJSON(['message' => 'Capa removida com sucesso.']);
    }

    private function gerarSlug(string $texto): string
    {
        $texto = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $texto) ?: $texto;
        $texto = strtolower(trim($texto));
        $texto = preg_replace('/[^a-z0-9]+/', '-', $texto);
        return trim($texto, '-');
    }

    /**
     * GET /api/minhas-trilhas
     * Protegido — lista trilhas criadas pelo usuário autenticado (formador).
     */
    public function minhasTrilhas(): ResponseInterface
    {
        $db     = \Config\Database::connect();
        $userId = $this->getAuthUserId();

        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $trilhas = $db->table('trilhas t')
            ->select('t.id, t.hash, t.titulo, t.descricao, t.slug, t.area_color, t.publicada, t.restrita, t.duracao, t.capa_url, t.criado_por, ac.area, ae.etapa, u.name AS formador_nome')
            ->join('area_conhecimento ac', 'ac.id = t.area_conhecimento_id', 'left')
            ->join('etapa_ensino ae', 'ae.id = t.etapa_ensino_id', 'left')
            ->join('users u', 'u.id = t.criado_por', 'left')
            ->where('t.criado_por', $userId)
            ->orderBy('t.updated_at', 'DESC')
            ->get()
            ->getResultArray();

        // Carrega contagens em 2 queries agregadas para as trilhas do formador (elimina N+1)
        $trilhaIds = array_column($trilhas, 'id');
        $modulosMap = [];
        $aulasMap   = [];
        if (!empty($trilhaIds)) {
            foreach ($db->table('modulos')->select('trilha_id, COUNT(*) AS total')->whereIn('trilha_id', $trilhaIds)->where('deleted_at IS NULL', null, false)->groupBy('trilha_id')->get()->getResultArray() as $row) {
                $modulosMap[(int) $row['trilha_id']] = (int) $row['total'];
            }
            foreach ($db->table('materiais mat')->select('m.trilha_id, COUNT(mat.id) AS total')->join('modulos m', 'm.id = mat.modulo_id')->whereIn('m.trilha_id', $trilhaIds)->where('m.deleted_at IS NULL', null, false)->groupBy('m.trilha_id')->get()->getResultArray() as $row) {
                $aulasMap[(int) $row['trilha_id']] = (int) $row['total'];
            }
        }

        $resultado = [];
        foreach ($trilhas as $t) {
            $trilhaId = (int) $t['id'];

            $resultado[] = [
                'hash'         => $t['hash'],
                'slug'         => $t['slug'] ?? '',
                'titulo'       => $t['titulo'],
                'descricao'    => $t['descricao'] ?? '',
                'area'         => $t['area'] ?? '',
                'areaColor'    => $t['area_color'] ?: 'blue',
                'etapa'        => $t['etapa'] ?? '',
                'formador'     => $t['formador_nome'] ?? '',
                'formadorId'   => $t['criado_por'] ? $this->getUserHash($db, (int) $t['criado_por']) : null,
                'duracao'      => $t['duracao'] ?? '',
                'publicada'    => (bool) $t['publicada'],
                'restrita'     => (bool) $t['restrita'],
                'capa'         => $t['capa_url'] ? '/uploads/trilhas/' . $t['capa_url'] : null,
                'totalModulos' => $modulosMap[$trilhaId] ?? 0,
                'totalAulas'   => $aulasMap[$trilhaId] ?? 0,
                'progresso'    => 0,
                'modulos'      => [],
            ];
        }

        return $this->response->setJSON($resultado);
    }

    /**
     * Helper: retorna o hash de um usuário pelo ID numérico.
     */
    private function getUserHash(\CodeIgniter\Database\BaseConnection $db, int $userId): ?string
    {
        $user = $db->table('users')->select('hash')->where('id', $userId)->get()->getRowArray();
        return $user ? ($user['hash'] ?? null) : null;
    }
}
