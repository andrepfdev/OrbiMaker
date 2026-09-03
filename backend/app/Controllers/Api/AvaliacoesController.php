<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\AvaliacaoModel;
use App\Models\QuestaoModel;
use App\Models\AlternativaModel;
use App\Models\TentativaAvaliacaoModel;
use CodeIgniter\HTTP\ResponseInterface;

class AvaliacoesController extends BaseController
{
    /**
     * GET /api/missoes/:id/avaliacoes
     * Retorna a avaliação da missão com questões e alternativas (sem resposta_correta).
     */
    public function index(string $missaoHash): ResponseInterface
    {
        $db = \Config\Database::connect();

        $missao = $db->table('missoes')->where('hash', $missaoHash)->where('deleted_at IS NULL', null, false)->get()->getRowArray();
        if (!$missao) {
            return $this->response->setJSON(['avaliacao' => null]);
        }

        $avaliacao = $db->table('avaliacoes')
            ->where('missao_id', $missao['id'])
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$avaliacao) {
            return $this->response->setJSON(['avaliacao' => null]);
        }

        $avaliacao = $this->appendQuestoes($db, $avaliacao, ocultarResposta: true);

        return $this->response->setJSON(['avaliacao' => $avaliacao]);
    }

    /**
     * POST /api/missoes/:id/avaliacoes
     * Cria avaliação para o missão. Aceita questoes[] com alternativas[] opcionalmente.
     */
    public function store(string $missaoHash): ResponseInterface
    {
        $userId = $this->getAuthUserId();
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $db = \Config\Database::connect();
        $missao = $db->table('missoes')->where('hash', $missaoHash)->where('deleted_at IS NULL', null, false)->get()->getRowArray();
        if (!$missao) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Missão não encontrada.']);
        }

        $data = $this->getRequestData();

        $avaliacaoModel = new AvaliacaoModel();
        $avaliacaoData  = [
            'missao_id'      => $missao['id'],
            'titulo'         => $data['titulo'] ?? '',
            'descricao'      => $data['descricao'] ?? null,
            'nota_minima'    => $data['nota_minima'] ?? 6.0,
            'tentativas_max' => $data['tentativas_max'] ?? 1,
            'tipo'           => $data['tipo'] ?? 'quiz',
        ];

        if (!$avaliacaoModel->validate($avaliacaoData)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $avaliacaoModel->errors()]);
        }

        $avaliacaoId = $avaliacaoModel->insert($avaliacaoData, true);

        // Questões e alternativas em lote (opcional)
        if (!empty($data['questoes']) && is_array($data['questoes'])) {
            $questaoModel     = new QuestaoModel();
            $alternativaModel = new AlternativaModel();
            $ordem            = 1;

            foreach ($data['questoes'] as $q) {
                $questaoData = [
                    'avaliacao_id'    => $avaliacaoId,
                    'enunciado'       => $q['enunciado'] ?? '',
                    'tipo'            => $q['tipo'] ?? 'multipla_escolha',
                    'ordem_exibicao'  => $ordem++,
                ];

                if (!$questaoModel->validate($questaoData)) {
                    continue;
                }

                $questaoId = $questaoModel->insert($questaoData, true);

                if (!empty($q['alternativas']) && is_array($q['alternativas'])) {
                    $ordemAlt = 1;
                    foreach ($q['alternativas'] as $alt) {
                        $alternativaModel->insert([
                            'questao_id'     => $questaoId,
                            'texto'          => $alt['texto'] ?? '',
                            'correta'        => !empty($alt['correta']) ? 1 : 0,
                            'ordem_exibicao' => $ordemAlt++,
                        ]);
                    }
                }
            }
        }

        $avaliacao = $db->table('avaliacoes')->where('id', $avaliacaoId)->get()->getRowArray();
        $avaliacao = $this->appendQuestoes($db, $avaliacao, ocultarResposta: false);

        return $this->response->setStatusCode(201)->setJSON(['avaliacao' => $avaliacao]);
    }

    /**
     * GET /api/avaliacoes/:id
     * Detalha avaliação com questões e alternativas (sem resposta_correta).
     */
    public function show(string $hash): ResponseInterface
    {
        $db        = \Config\Database::connect();
        $avaliacao = $db->table('avaliacoes')
            ->where('hash', $hash)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$avaliacao) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Avaliação não encontrada.']);
        }

        $avaliacao = $this->appendQuestoes($db, $avaliacao, ocultarResposta: true);

        return $this->response->setJSON(['avaliacao' => $avaliacao]);
    }

    /**
     * GET /api/avaliacoes/:id/editar
     * Retorna avaliação com gabarito (uso exclusivo do editor).
     */
    public function showParaEditar(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $db        = \Config\Database::connect();
        $avaliacao = $db->table('avaliacoes')
            ->where('hash', $hash)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$avaliacao) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Avaliação não encontrada.']);
        }

        $avaliacao = $this->appendQuestoes($db, $avaliacao, ocultarResposta: false);

        return $this->response->setJSON(['avaliacao' => $avaliacao]);
    }

    /**
     * PUT /api/avaliacoes/:id
     */
    public function update(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $db        = \Config\Database::connect();
        $avaliacao = $db->table('avaliacoes')
            ->where('hash', $hash)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$avaliacao) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Avaliação não encontrada.']);
        }

        $data           = $this->getRequestData();
        $avaliacaoModel = new AvaliacaoModel();
        $campos         = array_filter([
            'titulo'         => $data['titulo'] ?? null,
            'descricao'      => $data['descricao'] ?? null,
            'nota_minima'    => $data['nota_minima'] ?? null,
            'tentativas_max' => $data['tentativas_max'] ?? null,
            'tipo'           => $data['tipo'] ?? null,
        ], fn($v) => $v !== null);

        if (empty($campos)) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'Nenhum campo fornecido.']);
        }

        $avaliacaoModel->skipValidation(true)->update($avaliacao['id'], $campos);

        return $this->response->setJSON(['ok' => true]);
    }

    /**
     * DELETE /api/avaliacoes/:id
     */
    public function destroy(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();
        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $role = $this->getTokenRole();
        if (! \in_array($role, ['admin', 'formador'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $avaliacaoModel = new AvaliacaoModel();
        $avaliacao = $avaliacaoModel->where('hash', $hash)->first();
        if (!$avaliacao) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Avaliação não encontrada.']);
        }

        $avaliacaoModel->delete($avaliacao['id']);

        return $this->response->setJSON(['message' => 'Avaliação removida com sucesso.']);
    }

    /**
     * POST /api/avaliacoes/:id/iniciar
     * Cria tentativa se o aluno ainda tem tentativas disponíveis.
     */
    public function iniciar(string $hash): ResponseInterface
    {
        $db     = \Config\Database::connect();
        $userId = $this->getAuthUserId();

        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $avaliacao = $db->table('avaliacoes')
            ->where('hash', $hash)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$avaliacao) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Avaliação não encontrada.']);
        }

        // Busca inscrição do usuário na jornada desta missão
        $inscricao = $db->table('inscricoes i')
            ->join('missoes m', 'm.jornada_id = i.jornada_id')
            ->where('m.id', $avaliacao['missao_id'])
            ->where('i.usuario_id', $userId)
            ->where('i.deleted_at IS NULL', null, false)
            ->select('i.id')
            ->get()
            ->getRowArray();

        if (!$inscricao) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Você não está inscrito nesta jornada.']);
        }

        $inscricaoId = (int) $inscricao['id'];

        // Conta tentativas já realizadas
        $totalTentativas = $db->table('tentativas_avaliacoes')
            ->where('inscricao_id', $inscricaoId)
            ->where('avaliacao_id', $avaliacao['id'])
            ->countAllResults();

        if ($totalTentativas >= (int) $avaliacao['tentativas_max']) {
            return $this->response->setStatusCode(422)->setJSON([
                'error'             => 'Número máximo de tentativas atingido.',
                'tentativas_usadas' => $totalTentativas,
                'tentativas_max'    => (int) $avaliacao['tentativas_max'],
            ]);
        }

        $agora          = date('Y-m-d H:i:s');
        $tentativaModel = new TentativaAvaliacaoModel();
        $tentativaId    = $tentativaModel->insert([
            'inscricao_id'     => $inscricaoId,
            'avaliacao_id'     => $avaliacao['id'],
            'tentativa_numero' => $totalTentativas + 1,
            'data_inicio'      => $agora,
        ], true);

        $tentativa = $tentativaModel->find($tentativaId);

        return $this->response->setStatusCode(201)->setJSON([
            'tentativa_hash'   => $tentativa['hash'],
            'tentativa_numero' => $totalTentativas + 1,
            'tentativas_max'   => (int) $avaliacao['tentativas_max'],
        ]);
    }

    /**
     * POST /api/avaliacoes/:id/submeter
     * Recebe { tentativa_id, respostas: [{questao_id, alternativa_id}] }
     * Corrige, salva em respostas_usuarios e atualiza tentativas_avaliacoes.
     */
    public function submeter(string $hash): ResponseInterface
    {
        $db     = \Config\Database::connect();
        $userId = $this->getAuthUserId();

        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $avaliacao = $db->table('avaliacoes')
            ->where('hash', $hash)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$avaliacao) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Avaliação não encontrada.']);
        }

        $data = $this->getRequestData();

        if (empty($data['tentativa_hash']) || empty($data['respostas'])) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'tentativa_hash e respostas são obrigatórios.']);
        }

        $tentativaHash = $data['tentativa_hash'];

        // Valida que a tentativa pertence ao usuário e ainda está em aberto
        $tentativa = $db->table('tentativas_avaliacoes ta')
            ->join('inscricoes i', 'i.id = ta.inscricao_id')
            ->where('ta.hash', $tentativaHash)
            ->where('ta.avaliacao_id', $avaliacao['id'])
            ->where('i.usuario_id', $userId)
            ->where('ta.data_fim IS NULL', null, false)
            ->select('ta.id, ta.inscricao_id')
            ->get()
            ->getRowArray();

        if (!$tentativa) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Tentativa não encontrada ou já finalizada.']);
        }

        $tentativaId = (int) $tentativa['id'];
        $inscricaoId = (int) $tentativa['inscricao_id'];

        // Carrega questões da avaliação (indexadas por hash)
        $questoes = $db->table('questoes')
            ->where('avaliacao_id', $avaliacao['id'])
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getResultArray();

        $totalQuestoes = count($questoes);
        if ($totalQuestoes === 0) {
            return $this->response->setStatusCode(422)->setJSON(['error' => 'A avaliação não possui questões.']);
        }

        $questoesMap = [];
        foreach ($questoes as $q) {
            $questoesMap[$q['hash']] = $q;
        }

        // Alternativas de todas as questões da avaliação numa query, indexadas por hash.
        $questaoIds = array_map(static fn ($q) => (int) $q['id'], $questoes);
        $altPorHash = [];
        if ($questaoIds) {
            foreach (
                $db->table('alternativas')
                    ->whereIn('questao_id', $questaoIds)
                    ->where('deleted_at IS NULL', null, false)
                    ->get()->getResultArray() as $alt
            ) {
                $altPorHash[$alt['hash']] = $alt;
            }
        }

        $agora        = date('Y-m-d H:i:s');
        $acertos      = 0;
        $resultado    = [];
        $respostaRows = [];

        foreach ($data['respostas'] as $resposta) {
            $questaoHash     = $resposta['questaoHash']     ?? '';
            $alternativaHash = $resposta['alternativaHash'] ?? '';

            if (!isset($questoesMap[$questaoHash])) {
                continue;
            }

            $questao   = $questoesMap[$questaoHash];
            $questaoId = (int) $questao['id'];

            // Verifica se a alternativa pertence à questão e é a correta
            $alternativa = $altPorHash[$alternativaHash] ?? null;
            if (!$alternativa || (int) $alternativa['questao_id'] !== $questaoId) {
                continue;
            }

            $correta = (bool) $alternativa['correta'];
            if ($correta) {
                $acertos++;
            }

            $respostaRows[] = [
                'usuario_id'             => $userId,
                'questao_id'             => $questaoId,
                'inscricao_id'           => $inscricaoId,
                'tentativa_avaliacao_id' => $tentativaId,
                'resposta_texto'         => $alternativa['texto'] ?? '',
                'alternativa_id'         => (int) $alternativa['id'],
                'correta'                => $correta ? 1 : 0,
                'data_hora_resposta'     => $agora,
                'created_at'             => $agora,
                'updated_at'             => $agora,
            ];

            $resultado[] = [
                'questaoHash'     => $questaoHash,
                'alternativaHash' => $alternativaHash,
                'correta'         => $correta,
            ];
        }

        if ($respostaRows) {
            $db->table('respostas_usuarios')->insertBatch($respostaRows);
        }

        // Calcula nota: (acertos / total_questoes) * 10
        $notaObtida = $totalQuestoes > 0 ? round(($acertos / $totalQuestoes) * 10, 2) : 0;
        $aprovado   = $notaObtida >= (float) $avaliacao['nota_minima'];

        // XP por quiz aprovado — só na 1ª aprovação desta avaliação pelo usuário
        $xpGanho = 0;
        if ($aprovado) {
            $jaAprovado = $db->table('tentativas_avaliacoes ta')
                ->join('inscricoes i', 'i.id = ta.inscricao_id')
                ->where('ta.avaliacao_id', $avaliacao['id'])
                ->where('i.usuario_id', $userId)
                ->where('ta.aprovado', 1)
                ->where('ta.id !=', $tentativaId)
                ->countAllResults();
            if ($jaAprovado === 0) {
                $xpGanho = 2;
            }
        }

        // Finaliza a tentativa
        $db->table('tentativas_avaliacoes')->where('id', $tentativaId)->update([
            'nota_obtida' => $notaObtida,
            'aprovado'    => $aprovado ? 1 : 0,
            'data_fim'    => $agora,
            'updated_at'  => $agora,
        ]);

        $xpTotal = (new \App\Models\UserModel())->addXp($userId, $xpGanho);

        return $this->response->setJSON([
            'tentativa_hash' => $tentativaHash,
            'nota_obtida'    => $notaObtida,
            'nota_minima'    => (float) $avaliacao['nota_minima'],
            'aprovado'       => $aprovado,
            'acertos'        => $acertos,
            'total'          => $totalQuestoes,
            'respostas'      => $resultado,
            'xp_ganho'       => $xpGanho,
            'xp_total'       => $xpTotal,
        ]);
    }

    /**
     * GET /api/avaliacoes/:id/resultado
     * Retorna a última tentativa do aluno autenticado.
     */
    public function resultado(string $hash): ResponseInterface
    {
        $db     = \Config\Database::connect();
        $userId = $this->getAuthUserId();

        if (!$userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $avaliacao = $db->table('avaliacoes')
            ->where('hash', $hash)
            ->where('deleted_at IS NULL', null, false)
            ->get()
            ->getRowArray();

        if (!$avaliacao) {
            return $this->response->setJSON(['tentativa' => null]);
        }

        $tentativa = $db->table('tentativas_avaliacoes ta')
            ->join('inscricoes i', 'i.id = ta.inscricao_id')
            ->where('ta.avaliacao_id', $avaliacao['id'])
            ->where('i.usuario_id', $userId)
            ->where('ta.data_fim IS NOT NULL', null, false)
            ->orderBy('ta.tentativa_numero', 'DESC')
            ->select('ta.*')
            ->limit(1)
            ->get()
            ->getRowArray();

        if (!$tentativa) {
            return $this->response->setJSON(['tentativa' => null]);
        }

        $respostas = $db->table('respostas_usuarios ru')
            ->join('questoes q',    'q.id = ru.questao_id',    'left')
            ->join('alternativas a', 'a.id = ru.alternativa_id', 'left')
            ->where('ru.tentativa_avaliacao_id', $tentativa['id'])
            ->select('q.hash AS questaoHash, a.hash AS alternativaHash, ru.correta')
            ->get()
            ->getResultArray();

        $saida = [
            'hash'             => $tentativa['hash'] ?? null,
            'tentativa_numero' => (int)   $tentativa['tentativa_numero'],
            'nota_obtida'      => (float) $tentativa['nota_obtida'],
            'nota_minima'      => (float) $avaliacao['nota_minima'],
            'aprovado'         => (bool)  $tentativa['aprovado'],
            'data_inicio'      => $tentativa['data_inicio'],
            'data_fim'         => $tentativa['data_fim'],
            'respostas'        => array_map(fn($r) => [
                'questaoHash'     => $r['questaoHash'],
                'alternativaHash' => $r['alternativaHash'],
                'correta'         => (bool) $r['correta'],
            ], $respostas),
        ];

        return $this->response->setJSON(['tentativa' => $saida]);
    }

    /**
     * Adiciona questões e alternativas à avaliação.
     * Se ocultarResposta = true, remove resposta_correta das questões.
     */
    private function appendQuestoes(\CodeIgniter\Database\BaseConnection $db, array $avaliacao, bool $ocultarResposta): array
    {
        $questoes = $db->table('questoes')
            ->where('avaliacao_id', $avaliacao['id'])
            ->where('deleted_at IS NULL', null, false)
            ->orderBy('ordem_exibicao', 'ASC')
            ->get()
            ->getResultArray();

        // Alternativas de todas as questões numa query (elimina N+1).
        $questaoIds    = array_map(static fn ($q) => (int) $q['id'], $questoes);
        $altPorQuestao = [];
        if ($questaoIds) {
            foreach (
                $db->table('alternativas')
                    ->whereIn('questao_id', $questaoIds)
                    ->where('deleted_at IS NULL', null, false)
                    ->orderBy('questao_id', 'ASC')
                    ->orderBy('ordem_exibicao', 'ASC')
                    ->get()->getResultArray() as $alt
            ) {
                $altPorQuestao[(int) $alt['questao_id']][] = $alt;
            }
        }

        foreach ($questoes as &$q) {
            if ($ocultarResposta) {
                unset($q['resposta_correta']);
            }

            $alternativas = $altPorQuestao[(int) $q['id']] ?? [];

            $alternativas = array_map(function ($alt) use ($ocultarResposta) {
                if ($ocultarResposta) {
                    unset($alt['correta']);
                }
                unset($alt['id']);
                return $alt;
            }, $alternativas);

            $q['alternativas'] = $alternativas;
            unset($q['id']);
        }

        $avaliacao['questoes']       = $questoes;
        $avaliacao['total_questoes'] = count($questoes);
        unset($avaliacao['id']);

        return $avaliacao;
    }
}
