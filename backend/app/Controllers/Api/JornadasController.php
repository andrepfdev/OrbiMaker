<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\JornadaModel;
use App\Services\ImageUploadService;
use CodeIgniter\HTTP\ResponseInterface;

class JornadasController extends BaseController
{
    /**
     * GET /api/jornadas
     * Público — lista jornadas publicadas com contagem de missões e aulas.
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

        $builder = $db->table('jornadas t')
            ->select('t.id, t.hash, t.titulo, t.descricao, t.slug, t.area_color, t.regiao, t.nivel, t.publicada, t.restrita, t.duracao, t.capa_url, t.criado_por, ac.area, ae.etapa, u.name AS formador_nome, u.hash AS formador_hash')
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

        $jornadas = $builder->get()->getResultArray();

        // Carrega contagens de missões e aulas em 2 queries agregadas (elimina N+1)
        $missoesMap = [];
        foreach ($db->table('missoes')->select('jornada_id, COUNT(*) AS total')->where('deleted_at IS NULL', null, false)->groupBy('jornada_id')->get()->getResultArray() as $row) {
            $missoesMap[(int) $row['jornada_id']] = (int) $row['total'];
        }

        $aulasMap = [];
        foreach ($db->table('materiais mat')->select('m.jornada_id, COUNT(mat.id) AS total')->join('missoes m', 'm.id = mat.missao_id')->where('m.deleted_at IS NULL', null, false)->groupBy('m.jornada_id')->get()->getResultArray() as $row) {
            $aulasMap[(int) $row['jornada_id']] = (int) $row['total'];
        }

        // Pré-carrega progresso do usuário (se autenticado)
        $progressoMap = [];
        if ($userId) {
            $inscricoes = $db->table('inscricoes')
                ->select('jornada_id, percentual_conclusao')
                ->where('usuario_id', $userId)
                ->where('deleted_at IS NULL', null, false)
                ->where('jornada_id IS NOT NULL', null, false)
                ->get()
                ->getResultArray();

            foreach ($inscricoes as $i) {
                $progressoMap[(int) $i['jornada_id']] = (int) $i['percentual_conclusao'];
            }
        }

        $resultado = [];
        foreach ($jornadas as $t) {
            $jornadaId = (int) $t['id'];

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
                'formadorId' => $t['formador_hash'] ?? null,
                'duracao'    => $t['duracao'] ?? '',
                'publicada'  => (bool) $t['publicada'],
                'restrita'   => (bool) $t['restrita'],
                'capa'       => $t['capa_url'] ? '/uploads/jornadas/' . $t['capa_url'] : null,
                'totalMissoes' => $missoesMap[$jornadaId] ?? 0,
                'totalAulas'   => $aulasMap[$jornadaId] ?? 0,
                'progresso'    => $progressoMap[$jornadaId] ?? 0,
                'missoes'    => [],
            ];
        }

        return $this->response->setJSON($resultado);
    }

    /**
     * GET /api/jornadas/:id
     * Público — retorna jornada completa com missões e materiais aninhados.
     * Se houver JWT válido, inclui o progresso do usuário por missão.
     */
    public function show(string $hash): ResponseInterface
    {
        $db = \Config\Database::connect();

        $jornada = $db->table('jornadas t')
            ->select('t.*, ac.area, ae.etapa, u.name AS formador_nome')
            ->join('area_conhecimento ac', 'ac.id = t.area_conhecimento_id', 'left')
            ->join('etapa_ensino ae', 'ae.id = t.etapa_ensino_id', 'left')
            ->join('users u', 'u.id = t.criado_por', 'left')
            ->where('t.hash', $hash)
            ->get()
            ->getRowArray();

        if (!$jornada) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Jornada não encontrada.']);
        }

        $id = (int) $jornada['id'];

        // Lê JWT opcional — retorna null se ausente ou inválido
        $userId = $this->getAuthUserId();

        // Pré-carrega inscrição, missões e aulas concluídas pelo usuário (se autenticado)
        $missoesConcluidos = [];
        $aulasConcluidas   = [];
        if ($userId) {
            $inscricao = $db->table('inscricoes')
                ->where('usuario_id', $userId)
                ->where('jornada_id', $id)
                ->where('deleted_at IS NULL', null, false)
                ->get()
                ->getRowArray();

            if ($inscricao) {
                $inscricaoId = (int) $inscricao['id'];

                $progMissoes = $db->table('progresso_missoes')
                    ->where('inscricao_id', $inscricaoId)
                    ->where('concluido', 1)
                    ->get()
                    ->getResultArray();

                foreach ($progMissoes as $p) {
                    $missoesConcluidos[(int) $p['missao_id']] = true;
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

        $missoes = $db->table('missoes')
            ->where('jornada_id', $id)
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('ordem_exibicao', 'ASC')
            ->get()
            ->getResultArray();

        // Materiais, avaliações e contagem de questões de TODAS as missões em 3 queries (elimina N+1).
        $missaoIds           = array_map(static fn ($m) => (int) $m['id'], $missoes);
        $materiaisPorMissao  = [];
        $avaliacaoPorMissao  = [];
        $questoesPorAvaliacao = [];

        if ($missaoIds) {
            foreach (
                $db->table('materiais')
                    ->whereIn('missao_id', $missaoIds)
                    ->orderBy('missao_id', 'ASC')
                    ->orderBy('ordem_exibicao', 'ASC')
                    ->get()->getResultArray() as $m
            ) {
                $materiaisPorMissao[(int) $m['missao_id']][] = $m;
            }

            $avals = $db->table('avaliacoes')
                ->whereIn('missao_id', $missaoIds)
                ->where('deleted_at IS NULL', null, false)
                ->get()->getResultArray();
            foreach ($avals as $a) {
                $avaliacaoPorMissao[(int) $a['missao_id']] = $a;
            }

            $avalIds = array_map(static fn ($a) => (int) $a['id'], $avals);
            if ($avalIds) {
                foreach (
                    $db->table('questoes')
                        ->select('avaliacao_id, COUNT(*) AS n')
                        ->whereIn('avaliacao_id', $avalIds)
                        ->where('deleted_at IS NULL', null, false)
                        ->groupBy('avaliacao_id')
                        ->get()->getResultArray() as $q
                ) {
                    $questoesPorAvaliacao[(int) $q['avaliacao_id']] = (int) $q['n'];
                }
            }
        }

        foreach ($missoes as &$missao) {
            $missaoId  = (int) $missao['id'];
            $concluido = isset($missoesConcluidos[$missaoId]);

            $materiais = $materiaisPorMissao[$missaoId] ?? [];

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

            // Avaliação da missão (resumo — questões carregadas sob demanda)
            $avaliacaoRow = $avaliacaoPorMissao[$missaoId] ?? null;

            $avaliacao = null;
            if ($avaliacaoRow) {
                $totalQuestoes = $questoesPorAvaliacao[(int) $avaliacaoRow['id']] ?? 0;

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
                explode(',', (string) ($missao['bncc_codigos'] ?? ''))
            )));

            $missao = [
                'hash'         => $missao['hash'],
                'titulo'       => $missao['titulo'],
                'descricao'    => $missao['descricao'] ?? '',
                'objetivo'     => $missao['objetivo'] ?? null,
                'bnccCodigos'  => $bnccCodigos,
                'xp'           => (int) ($missao['xp'] ?? 0),
                'concluido'    => $concluido,
                'aulas'        => $aulas,
                'avaliacao'    => $avaliacao,
            ];
        }
        unset($missao);

        $resposta = [
            'hash'       => $jornada['hash'],
            'slug'       => $jornada['slug'] ?? '',
            'titulo'     => $jornada['titulo'],
            'descricao'  => $jornada['descricao'] ?? '',
            'regiao'     => $jornada['regiao'] ?? null,
            'nivel'      => $jornada['nivel'] ?? null,
            'area'       => $jornada['area'] ?? '',
            'areaColor'  => $jornada['area_color'] ?: 'blue',
            'etapa'      => $jornada['etapa'] ?? '',
            'formador'   => $jornada['formador_nome'] ?? '',
            'formadorId' => $jornada['criado_por'] ? $this->getUserHash($db, (int) $jornada['criado_por']) : null,
            'duracao'    => $jornada['duracao'] ?? '',
            'publicada'  => (bool) $jornada['publicada'],
            'restrita'   => (bool) $jornada['restrita'],
            'capa'       => $jornada['capa_url'] ? '/uploads/jornadas/' . $jornada['capa_url'] : null,
            'missoes'    => $missoes,
        ];

        return $this->response->setJSON($resposta);
    }

    /**
     * GET /api/admin/jornadas/:id
     * Protegido — retorna jornada completa com missões e materiais em formato bruto para edição.
     */
    public function showAdmin(string $hash): ResponseInterface
    {
        $db = \Config\Database::connect();

        $jornada = $db->table('jornadas')
            ->select('jornadas.*, area_conhecimento.hash AS area_hash, etapa_ensino.hash AS etapa_hash, users.hash AS criado_hash')
            ->join('area_conhecimento', 'area_conhecimento.id = jornadas.area_conhecimento_id', 'left')
            ->join('etapa_ensino', 'etapa_ensino.id = jornadas.etapa_ensino_id', 'left')
            ->join('users', 'users.id = jornadas.criado_por', 'left')
            ->where('jornadas.hash', $hash)
            ->get()
            ->getRowArray();

        if (!$jornada) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Jornada não encontrada.']);
        }

        $missoes = $db->table('missoes')
            ->where('jornada_id', $jornada['id'])
            ->where('deleted_at', null)
            ->orderBy('ordem_exibicao', 'ASC')
            ->get()
            ->getResultArray();

        // Materiais + avaliações + contagem de questões de todas as missões em 3 queries.
        $missaoIds           = array_map(static fn ($m) => (int) $m['id'], $missoes);
        $materiaisPorMissao  = [];
        $avaliacaoPorMissao  = [];
        $questoesPorAvaliacao = [];
        if ($missaoIds) {
            foreach (
                $db->table('materiais')->whereIn('missao_id', $missaoIds)
                    ->orderBy('missao_id', 'ASC')->orderBy('ordem_exibicao', 'ASC')
                    ->get()->getResultArray() as $m
            ) {
                $materiaisPorMissao[(int) $m['missao_id']][] = $m;
            }
            $avals = $db->table('avaliacoes')->whereIn('missao_id', $missaoIds)
                ->where('deleted_at IS NULL', null, false)->get()->getResultArray();
            foreach ($avals as $a) {
                $avaliacaoPorMissao[(int) $a['missao_id']] = $a;
            }
            $avalIds = array_map(static fn ($a) => (int) $a['id'], $avals);
            if ($avalIds) {
                foreach (
                    $db->table('questoes')->select('avaliacao_id, COUNT(*) AS n')
                        ->whereIn('avaliacao_id', $avalIds)->where('deleted_at IS NULL', null, false)
                        ->groupBy('avaliacao_id')->get()->getResultArray() as $q
                ) {
                    $questoesPorAvaliacao[(int) $q['avaliacao_id']] = (int) $q['n'];
                }
            }
        }

        foreach ($missoes as &$missao) {
            $missaoId = $missao['id'];
            unset($missao['id'], $missao['jornada_id']);
            $missao['ordem_exibicao'] = (int) $missao['ordem_exibicao'];

            $materiais = $materiaisPorMissao[(int) $missaoId] ?? [];

            foreach ($materiais as &$mat) {
                unset($mat['id'], $mat['missao_id']);
                $mat['ordem_exibicao'] = (int) $mat['ordem_exibicao'];
            }
            unset($mat);

            $missao['materiais'] = $materiais;

            // Avaliação da missão (resumo)
            $avaliacaoRow = $avaliacaoPorMissao[(int) $missaoId] ?? null;

            $avaliacao = null;
            if ($avaliacaoRow) {
                $totalQuestoes = $questoesPorAvaliacao[(int) $avaliacaoRow['id']] ?? 0;

                $avaliacao = [
                    'hash'           => $avaliacaoRow['hash'] ?? null,
                    'titulo'         => $avaliacaoRow['titulo'],
                    'nota_minima'    => (float) $avaliacaoRow['nota_minima'],
                    'tentativas_max' => (int) $avaliacaoRow['tentativas_max'],
                    'tipo'           => $avaliacaoRow['tipo'],
                    'total_questoes' => $totalQuestoes,
                ];
            }
            $missao['avaliacao'] = $avaliacao;
        }
        unset($missao);

        $jornada['area_conhecimento_id'] = (int) $jornada['area_conhecimento_id'];
        $jornada['etapa_ensino_id']     = (int) $jornada['etapa_ensino_id'];
        $jornada['criado_por']          = (int) $jornada['criado_por'];
        $jornada['publicada']           = (bool) $jornada['publicada'];
        $jornada['restrita']            = (bool) $jornada['restrita'];
        $jornada['capa_url']            = $jornada['capa_url']
            ? '/uploads/jornadas/' . $jornada['capa_url']
            : null;
        $jornada['areaHash']             = $jornada['area_hash'] ?? null;
        $jornada['etapaHash']            = $jornada['etapa_hash'] ?? null;
        $jornada['criadoHash']           = $jornada['criado_hash'] ?? null;
        $jornada['missoes']             = $missoes;
        unset($jornada['id'], $jornada['area_hash'], $jornada['etapa_hash'], $jornada['criado_hash']);

        return $this->response->setJSON($jornada);
    }

    /**
     * GET /api/admin/jornadas
     * Protegido — lista TODAS as jornadas (publicadas e rascunhos) para o dashboard.
     */
    public function indexAdmin(): ResponseInterface
    {
        $db = \Config\Database::connect();

        $jornadas = $db->table('jornadas t')
            ->select('t.id, t.hash, t.titulo, t.descricao, t.slug, t.area_color, t.publicada, t.restrita,
                      t.duracao, t.capa_url, t.criado_por,
                      t.area_conhecimento_id, t.etapa_ensino_id,
                      ac.area, ae.etapa, u.name AS formador_nome, u.hash AS formador_hash')
            ->join('area_conhecimento ac', 'ac.id = t.area_conhecimento_id', 'left')
            ->join('etapa_ensino ae', 'ae.id = t.etapa_ensino_id', 'left')
            ->join('users u', 'u.id = t.criado_por', 'left')
            ->orderBy('t.id', 'DESC')
            ->get()
            ->getResultArray();

        // Contagens de todas as jornadas em 3 queries agregadas (elimina N+1).
        $jornadaIds  = array_column($jornadas, 'id');
        $missoesMap  = [];
        $aulasMap    = [];
        $inscritoMap = [];
        if ($jornadaIds) {
            foreach ($db->table('missoes')->select('jornada_id, COUNT(*) AS n')->whereIn('jornada_id', $jornadaIds)->where('deleted_at IS NULL', null, false)->groupBy('jornada_id')->get()->getResultArray() as $row) {
                $missoesMap[(int) $row['jornada_id']] = (int) $row['n'];
            }
            foreach ($db->table('materiais mat')->select('m.jornada_id, COUNT(mat.id) AS n')->join('missoes m', 'm.id = mat.missao_id')->whereIn('m.jornada_id', $jornadaIds)->where('m.deleted_at IS NULL', null, false)->groupBy('m.jornada_id')->get()->getResultArray() as $row) {
                $aulasMap[(int) $row['jornada_id']] = (int) $row['n'];
            }
            foreach ($db->table('inscricoes')->select('jornada_id, COUNT(*) AS n, AVG(percentual_conclusao) AS media')->whereIn('jornada_id', $jornadaIds)->where('deleted_at IS NULL', null, false)->groupBy('jornada_id')->get()->getResultArray() as $row) {
                $inscritoMap[(int) $row['jornada_id']] = ['n' => (int) $row['n'], 'media' => (int) round((float) ($row['media'] ?? 0))];
            }
        }

        $resultado = [];
        foreach ($jornadas as $t) {
            $jornadaId      = (int) $t['id'];
            $totalMissoes   = $missoesMap[$jornadaId] ?? 0;
            $totalAulas     = $aulasMap[$jornadaId] ?? 0;
            $totalInscritos = $inscritoMap[$jornadaId]['n'] ?? 0;
            $progressoMedio = $inscritoMap[$jornadaId]['media'] ?? 0;

            $resultado[] = [
                'hash'                => $t['hash'],
                'slug'                => $t['slug'] ?? '',
                'titulo'              => $t['titulo'],
                'descricao'           => $t['descricao'] ?? '',
                'area'                => $t['area'] ?? '',
                'areaColor'           => $t['area_color'] ?: 'blue',
                'etapa'               => $t['etapa'] ?? '',
                'formador'            => $t['formador_nome'] ?? '',
                'formadorId'          => $t['formador_hash'] ?? null,
                'duracao'             => $t['duracao'] ?? '',
                'publicada'           => (bool) $t['publicada'],
                'restrita'            => (bool) $t['restrita'],
                'capa_url'            => $t['capa_url'] ? '/uploads/jornadas/' . $t['capa_url'] : null,
                'totalMissoes'        => $totalMissoes,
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
     * POST /api/jornadas
     * Protegido — cria uma nova jornada. Criado_por extraído do JWT.
     */
    public function store(): ResponseInterface
    {
        $userId = $this->getAuthUserId();

        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $dados  = $this->getRequestData();
        $model  = new JornadaModel();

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
        while ($db->table('jornadas')->where('slug', $slug)->countAllResults() > 0) {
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
     * PUT /api/jornadas/:id
     * Protegido — atualiza dados da jornada.
     */
    public function update(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $model  = new JornadaModel();
        $jornada = $model->where('hash', $hash)->first();

        if (!$jornada) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Jornada não encontrada.']);
        }

        $dados = $this->getRequestData();

        if ($erro = $this->resolveHashToId($dados, 'areaHash', 'area_conhecimento_id', \App\Models\AreaConhecimentoModel::class)) {
            return $erro;
        }
        if ($erro = $this->resolveHashToId($dados, 'etapaHash', 'etapa_ensino_id', \App\Models\EtapaEnsinoModel::class)) {
            return $erro;
        }

        $validationData = [
            'titulo'               => $dados['titulo'] ?? $jornada['titulo'],
            'descricao'            => $dados['descricao'] ?? $jornada['descricao'],
            'area_conhecimento_id' => $dados['area_conhecimento_id'] ?? $jornada['area_conhecimento_id'],
            'etapa_ensino_id'      => $dados['etapa_ensino_id'] ?? $jornada['etapa_ensino_id'],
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

        $model->update($jornada['id'], [
            'titulo'               => $validationData['titulo'],
            'descricao'            => $validationData['descricao'],
            'area_conhecimento_id' => $areaId,
            'etapa_ensino_id'      => $etapaId,
            'area_color'           => $dados['area_color'] ?? $jornada['area_color'],
            'publicada'            => $dados['publicada'] ?? $jornada['publicada'],
            'restrita'             => $dados['restrita'] ?? $jornada['restrita'],
            'duracao'              => $dados['duracao'] ?? $jornada['duracao'],
        ]);

        $atualizada = $model->find($jornada['id']);
        unset($atualizada['id']);
        $atualizada['capa_url'] = $atualizada['capa_url'] ? '/uploads/jornadas/' . $atualizada['capa_url'] : null;
        return $this->response->setJSON($atualizada);
    }

    /**
     * DELETE /api/jornadas/:id
     * Protegido — remove a jornada.
     */
    public function destroy(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $model  = new JornadaModel();
        $jornada = $model->where('hash', $hash)->first();

        if (!$jornada) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Jornada não encontrada.']);
        }

        if ($jornada['capa_url']) {
            ImageUploadService::remover($jornada['capa_url'], 'jornadas');
        }

        $model->delete($jornada['id']);

        return $this->response->setJSON(['message' => 'Jornada removida com sucesso.']);
    }

    /**
     * POST /api/jornadas/:id/capa
     * Protegido — faz upload da imagem de capa e atualiza capa_url.
     */
    public function uploadCapa(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $model  = new JornadaModel();
        $jornada = $model->where('hash', $hash)->first();

        if (!$jornada) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Jornada não encontrada.']);
        }

        $arquivo = $this->request->getFile('capa');

        if (!$arquivo) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Nenhum arquivo recebido.']);
        }

        // Remove capa anterior se existir
        if ($jornada['capa_url']) {
            ImageUploadService::remover($jornada['capa_url'], 'jornadas');
        }

        try {
            $nomeArquivo = ImageUploadService::salvar($arquivo, 'jornadas', 1280);
        } catch (\RuntimeException $e) {
            return $this->response->setStatusCode(422)->setJSON(['error' => $e->getMessage()]);
        }

        $model->update($jornada['id'], ['capa_url' => $nomeArquivo]);

        return $this->response->setJSON([
            'capa_url'    => $nomeArquivo,
            'capa_url_publica' => '/uploads/jornadas/' . $nomeArquivo,
        ]);
    }

    /**
     * DELETE /api/jornadas/:id/capa
     * Protegido — remove a imagem de capa da jornada.
     */
    public function removerCapa(string $hash): ResponseInterface
    {
        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $model  = new JornadaModel();
        $jornada = $model->where('hash', $hash)->first();

        if (!$jornada) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Jornada não encontrada.']);
        }

        if ($jornada['capa_url']) {
            ImageUploadService::remover($jornada['capa_url'], 'jornadas');
            $model->update($jornada['id'], ['capa_url' => null]);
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
     * GET /api/minhas-jornadas
     * Protegido — lista jornadas criadas pelo usuário autenticado (formador).
     */
    public function minhasJornadas(): ResponseInterface
    {
        $db     = \Config\Database::connect();
        $userId = $this->getAuthUserId();

        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $jornadas = $db->table('jornadas t')
            ->select('t.id, t.hash, t.titulo, t.descricao, t.slug, t.area_color, t.publicada, t.restrita, t.duracao, t.capa_url, t.criado_por, ac.area, ae.etapa, u.name AS formador_nome, u.hash AS formador_hash')
            ->join('area_conhecimento ac', 'ac.id = t.area_conhecimento_id', 'left')
            ->join('etapa_ensino ae', 'ae.id = t.etapa_ensino_id', 'left')
            ->join('users u', 'u.id = t.criado_por', 'left')
            ->where('t.criado_por', $userId)
            ->orderBy('t.updated_at', 'DESC')
            ->get()
            ->getResultArray();

        // Carrega contagens em 2 queries agregadas para as jornadas do formador (elimina N+1)
        $jornadaIds = array_column($jornadas, 'id');
        $missoesMap = [];
        $aulasMap   = [];
        if (!empty($jornadaIds)) {
            foreach ($db->table('missoes')->select('jornada_id, COUNT(*) AS total')->whereIn('jornada_id', $jornadaIds)->where('deleted_at IS NULL', null, false)->groupBy('jornada_id')->get()->getResultArray() as $row) {
                $missoesMap[(int) $row['jornada_id']] = (int) $row['total'];
            }
            foreach ($db->table('materiais mat')->select('m.jornada_id, COUNT(mat.id) AS total')->join('missoes m', 'm.id = mat.missao_id')->whereIn('m.jornada_id', $jornadaIds)->where('m.deleted_at IS NULL', null, false)->groupBy('m.jornada_id')->get()->getResultArray() as $row) {
                $aulasMap[(int) $row['jornada_id']] = (int) $row['total'];
            }
        }

        $resultado = [];
        foreach ($jornadas as $t) {
            $jornadaId = (int) $t['id'];

            $resultado[] = [
                'hash'         => $t['hash'],
                'slug'         => $t['slug'] ?? '',
                'titulo'       => $t['titulo'],
                'descricao'    => $t['descricao'] ?? '',
                'area'         => $t['area'] ?? '',
                'areaColor'    => $t['area_color'] ?: 'blue',
                'etapa'        => $t['etapa'] ?? '',
                'formador'     => $t['formador_nome'] ?? '',
                'formadorId'   => $t['formador_hash'] ?? null,
                'duracao'      => $t['duracao'] ?? '',
                'publicada'    => (bool) $t['publicada'],
                'restrita'     => (bool) $t['restrita'],
                'capa'         => $t['capa_url'] ? '/uploads/jornadas/' . $t['capa_url'] : null,
                'totalMissoes' => $missoesMap[$jornadaId] ?? 0,
                'totalAulas'   => $aulasMap[$jornadaId] ?? 0,
                'progresso'    => 0,
                'missoes'      => [],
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
