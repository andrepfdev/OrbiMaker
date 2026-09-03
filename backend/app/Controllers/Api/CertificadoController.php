<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\CertificadoModel;
use App\Models\EventoModel;
use App\Models\InscricaoEventoModel;
use App\Models\InscricaoModel;
use App\Models\JornadaModel;
use App\Services\AuditService;
use App\Services\CertificadoPdfService;
use CodeIgniter\HTTP\ResponseInterface;

class CertificadoController extends BaseController
{
    protected CertificadoModel $model;

    public function __construct()
    {
        $this->model = new CertificadoModel();
    }

    /**
     * POST /api/eventos/:id/certificado
     * Emite ou retorna o certificado de um evento para o usuário autenticado.
     * Pré-condição: inscrição existe e presente = 1.
     */
    public function emitirEvento(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();
        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $eventoModel = new EventoModel();
        $evento = $eventoModel->where('hash', $hash)->first();

        if (! $evento) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Evento não encontrado.']);
        }

        if (! $evento['certificado']) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Este evento não emite certificado.']);
        }

        $inscricaoModel = new InscricaoEventoModel();
        $inscricao = $inscricaoModel
            ->where('evento_id', $evento['id'])
            ->where('usuario_id', $userId)
            ->first();

        if (! $inscricao) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Você não está inscrito neste evento.']);
        }

        if (! $inscricao['presente']) {
            return $this->response->setStatusCode(403)->setJSON([
                'error' => 'Certificado disponível apenas para participantes com presença confirmada.',
            ]);
        }

        // Idempotência: retorna certificado existente
        $existente = $this->model
            ->where('inscricao_evento_id', $inscricao['id'])
            ->first();

        if ($existente) {
            return $this->response->setJSON($this->formatarResposta($existente))->setStatusCode(200);
        }

        $codigo = bin2hex(random_bytes(16));

        $dados = [
            'tipo'               => 'evento',
            'inscricao_evento_id' => $inscricao['id'],
            'usuario_id'         => $userId,
            'evento_id'          => $evento['id'],
            'codigo_certificado' => $codigo,
            'carga_horaria'      => $evento['carga_horaria'] ?? null,
            'data_emissao'       => date('Y-m-d H:i:s'),
        ];

        if (! $this->model->insert($dados)) {
            log_message('error', 'Erro ao inserir certificado de evento: {e}', ['e' => implode(', ', $this->model->errors())]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro ao emitir certificado.']);
        }

        $certificado = $this->model->find($this->model->getInsertID());

        AuditService::logCreate('certificados', $certificado['id'], [
            'tipo'               => 'evento',
            'usuario_id'         => $userId,
            'evento_id'          => $evento['id'],
            'codigo_certificado' => $codigo,
            'carga_horaria'      => $evento['carga_horaria'] ?? null,
        ]);

        return $this->response->setJSON($this->formatarResposta($certificado))->setStatusCode(201);
    }

    /**
     * POST /api/jornadas/:id/certificado
     * Emite ou retorna o certificado de conclusão de jornada.
     * Pré-condição: percentual_conclusao = 100.
     */
    public function emitirJornada(string $hash): ResponseInterface
    {
        $userId = $this->getAuthUserId();
        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $jornadaModel = new JornadaModel();
        $jornada = $jornadaModel->where('hash', $hash)->first();

        if (! $jornada) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Jornada não encontrada.']);
        }

        $inscricaoModel = new InscricaoModel();
        $inscricao = $inscricaoModel
            ->where('jornada_id', $jornada['id'])
            ->where('usuario_id', $userId)
            ->first();

        if (! $inscricao) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Você não está inscrito nesta jornada.']);
        }

        if ((int) $inscricao['percentual_conclusao'] < 100) {
            return $this->response->setStatusCode(403)->setJSON([
                'error' => 'Certificado disponível apenas após conclusão de 100% da jornada.',
                'percentual' => (int) $inscricao['percentual_conclusao'],
            ]);
        }

        // Idempotência
        $existente = $this->model
            ->where('inscricao_id', $inscricao['id'])
            ->first();

        if ($existente) {
            return $this->response->setJSON($this->formatarResposta($existente))->setStatusCode(200);
        }

        $codigo = bin2hex(random_bytes(16));

        $cargaHoraria = $this->extrairCargaHoraria($jornada['duracao'] ?? null);

        $dados = [
            'tipo'               => 'jornada',
            'inscricao_id'       => $inscricao['id'],
            'usuario_id'         => $userId,
            'jornada_id'          => $jornada['id'],
            'codigo_certificado' => $codigo,
            'carga_horaria'      => $cargaHoraria,
            'data_emissao'       => date('Y-m-d H:i:s'),
        ];

        if (! $this->model->insert($dados)) {
            log_message('error', 'Erro ao inserir certificado de jornada: {e}', ['e' => implode(', ', $this->model->errors())]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro ao emitir certificado.']);
        }

        $certificado = $this->model->find($this->model->getInsertID());

        AuditService::logCreate('certificados', $certificado['id'], [
            'tipo'               => 'jornada',
            'usuario_id'         => $userId,
            'jornada_id'          => $jornada['id'],
            'codigo_certificado' => $codigo,
            'carga_horaria'      => $cargaHoraria,
        ]);

        return $this->response->setJSON($this->formatarResposta($certificado))->setStatusCode(201);
    }

    /**
     * GET /api/certificados/:codigo/download
     * Gera e serve o PDF do certificado para o dono do certificado.
     */
    public function download(string $codigo): ResponseInterface
    {
        $userId = $this->getAuthUserId();
        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $certificado = $this->model->where('codigo_certificado', $codigo)->first();

        if (! $certificado) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Certificado não encontrado.']);
        }

        if ((int) $certificado['usuario_id'] !== $userId) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $dados = $this->montarDadosPdf($certificado);

        try {
            $pdf = CertificadoPdfService::gerarPdf($dados);
        } catch (\Exception $e) {
            log_message('error', 'Erro ao gerar PDF: {e}', ['e' => $e->getMessage()]);
            return $this->response->setStatusCode(500)->setJSON(['error' => 'Erro ao gerar o PDF do certificado.']);
        }

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="certificado-' . $codigo . '.pdf"')
            ->setHeader('Content-Length', (string) strlen($pdf))
            ->setHeader('Cache-Control', 'private, max-age=3600')
            ->setBody($pdf);
    }

    /**
     * GET /api/certificados/:codigo/verificar
     * Verificação pública de autenticidade. Sem autenticação.
     */
    public function verificar(string $codigo): ResponseInterface
    {
        $certificado = $this->model->where('codigo_certificado', $codigo)->first();

        if (! $certificado) {
            return $this->response->setJSON(['valido' => false]);
        }

        $db   = \Config\Database::connect();
        $user = $db->table('users')->select('name')->where('id', $certificado['usuario_id'])->get()->getRowArray();

        // Exibe apenas o primeiro e o último nome (privacidade LGPD)
        $nomeExibido = $this->nomeResumido($user['name'] ?? '');

        $titulo = '';
        if ($certificado['tipo'] === 'evento' && $certificado['evento_id']) {
            $evento = $db->table('eventos')->select('titulo')->where('id', $certificado['evento_id'])->get()->getRowArray();
            $titulo = $evento['titulo'] ?? '';
        } elseif ($certificado['tipo'] === 'jornada' && $certificado['jornada_id']) {
            $jornada = $db->table('jornadas')->select('titulo')->where('id', $certificado['jornada_id'])->get()->getRowArray();
            $titulo = $jornada['titulo'] ?? '';
        }

        return $this->response->setJSON([
            'valido'        => true,
            'tipo'          => $certificado['tipo'],
            'nome'          => $nomeExibido,
            'titulo'        => $titulo,
            'carga_horaria' => $certificado['carga_horaria'] ? (int) $certificado['carga_horaria'] : null,
            'data_emissao'  => $certificado['data_emissao'],
        ]);
    }

    /**
     * GET /api/meus-certificados
     * Lista todos os certificados do usuário autenticado.
     */
    public function meusCertificados(): ResponseInterface
    {
        $userId = $this->getAuthUserId();
        if (! $userId) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Não autenticado.']);
        }

        $db = \Config\Database::connect();

        $certificados = $db->table('certificados c')
            ->select([
                'c.id',
                'c.hash',
                'c.tipo',
                'c.codigo_certificado',
                'c.carga_horaria',
                'c.data_emissao',
                'e.titulo AS titulo_evento',
                't.titulo AS titulo_jornada',
            ])
            ->join('eventos e', 'e.id = c.evento_id', 'left')
            ->join('jornadas t', 't.id = c.jornada_id', 'left')
            ->where('c.usuario_id', $userId)
            ->where('c.deleted_at IS NULL', null, false)
            ->orderBy('c.data_emissao', 'DESC')
            ->get()
            ->getResultArray();

        $resultado = array_map(function ($cert) {
            return [
                'hash'               => $cert['hash'],
                'tipo'               => $cert['tipo'],
                'codigo_certificado' => $cert['codigo_certificado'],
                'titulo'             => $cert['tipo'] === 'evento' ? $cert['titulo_evento'] : $cert['titulo_jornada'],
                'carga_horaria'      => $cert['carga_horaria'] ? (int) $cert['carga_horaria'] : null,
                'data_emissao'       => $cert['data_emissao'],
                'download_url'       => '/api/certificados/' . $cert['codigo_certificado'] . '/download',
            ];
        }, $certificados);

        return $this->response->setJSON($resultado);
    }

    // -------------------------------------------------------------------------
    // Helpers privados
    // -------------------------------------------------------------------------

    private function formatarResposta(array $certificado): array
    {
        return [
            'hash'               => $certificado['hash'] ?? null,
            'codigo_certificado' => $certificado['codigo_certificado'],
            'tipo'               => $certificado['tipo'],
            'carga_horaria'      => $certificado['carga_horaria'] ? (int) $certificado['carga_horaria'] : null,
            'data_emissao'       => $certificado['data_emissao'],
            'download_url'       => '/api/certificados/' . $certificado['codigo_certificado'] . '/download',
        ];
    }

    private function montarDadosPdf(array $certificado): array
    {
        $db   = \Config\Database::connect();
        $user = $db->table('users')->select('name, municipio_id')->where('id', $certificado['usuario_id'])->get()->getRowArray();

        $titulo = '';
        if ($certificado['tipo'] === 'evento' && $certificado['evento_id']) {
            $evento = $db->table('eventos')->select('titulo')->where('id', $certificado['evento_id'])->get()->getRowArray();
            $titulo = $evento['titulo'] ?? '';
        } elseif ($certificado['tipo'] === 'jornada' && $certificado['jornada_id']) {
            $jornada = $db->table('jornadas')->select('titulo')->where('id', $certificado['jornada_id'])->get()->getRowArray();
            $titulo = $jornada['titulo'] ?? '';
        }

        $configs = $this->buscarConfiguracoes([
            'municipio_nome',
            'municipio_uf',
            'secretaria_nome',
            'certificado_assinante1_nome',
            'certificado_assinante1_cargo',
            'certificado_assinante2_nome',
            'certificado_assinante2_cargo',
        ]);

        $dataFormatada = '';
        if ($certificado['data_emissao']) {
            $ts = strtotime($certificado['data_emissao']);
            $meses = ['janeiro','fevereiro','março','abril','maio','junho','julho','agosto','setembro','outubro','novembro','dezembro'];
            $dataFormatada = date('d', $ts) . ' de ' . $meses[(int) date('n', $ts) - 1] . ' de ' . date('Y', $ts);
        }

        // Identidade do município: prefere o município do usuário (multi-tenant),
        // caindo para as configurações globais quando o usuário não tem vínculo.
        $municipioNome = $configs['municipio_nome'] ?? 'Grajaú';
        $municipioUf   = $configs['municipio_uf'] ?? 'MA';
        $secretaria    = $configs['secretaria_nome'] ?? 'Secretaria Municipal de Educação';

        if (! empty($user['municipio_id'])) {
            $m = $db->table('municipios')
                ->select('nome, uf, secretaria')
                ->where('id', $user['municipio_id'])
                ->get()->getRowArray();
            if ($m) {
                $municipioNome = $m['nome'];
                $municipioUf   = $m['uf'];
                $secretaria    = $m['secretaria'] ?: $secretaria;
            }
        }

        $municipio = $municipioNome . ' — ' . $municipioUf;

        return [
            'nomeParticipante'    => $user['name'] ?? 'Participante',
            'titulo'              => $titulo,
            'tipo'                => $certificado['tipo'],
            'cargaHoraria'        => $certificado['carga_horaria'],
            'dataEmissaoFormatada' => $dataFormatada,
            'codigoCertificado'   => $certificado['codigo_certificado'],
            'urlVerificacao'      => rtrim(getenv('FRONTEND_URL') ?: base_url(), '/') . '/certificado/' . $certificado['codigo_certificado'],
            'municipio'           => $municipio,
            'municipioUf'         => $municipioUf,
            'secretaria'          => $secretaria,
            'assinante1Nome'      => $configs['certificado_assinante1_nome'] ?? null,
            'assinante1Cargo'     => $configs['certificado_assinante1_cargo'] ?? null,
            'assinante2Nome'      => $configs['certificado_assinante2_nome'] ?? null,
            'assinante2Cargo'     => $configs['certificado_assinante2_cargo'] ?? null,
        ];
    }

    private function buscarConfiguracoes(array $chaves): array
    {
        $db   = \Config\Database::connect();
        $rows = $db->table('configuracoes')->whereIn('chave', $chaves)->get()->getResultArray();

        $map = [];
        foreach ($rows as $row) {
            $map[$row['chave']] = $row['valor'];
        }
        return $map;
    }

    private function nomeResumido(string $nomeCompleto): string
    {
        $partes = explode(' ', trim($nomeCompleto));
        if (count($partes) <= 2) {
            return $nomeCompleto;
        }
        return $partes[0] . ' ' . end($partes);
    }

    /**
     * Extrai a carga horária em horas inteiras de um campo duracao livre.
     * Exemplos: "2h" → 2, "8 horas" → 8, "1h30" → 1, "15 min" → null, "8" → 8
     */
    private function extrairCargaHoraria(?string $duracao): ?int
    {
        if (empty($duracao)) {
            return null;
        }
        // "2h", "2 h", "2 horas", "2hora"
        if (preg_match('/(\d+)\s*h/i', $duracao, $m)) {
            return ((int) $m[1]) ?: null;
        }
        // Número puro sem unidade — assume horas
        if (preg_match('/^\s*(\d+)\s*$/', $duracao, $m)) {
            return ((int) $m[1]) ?: null;
        }
        return null;
    }
}
