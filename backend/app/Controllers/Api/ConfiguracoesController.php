<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\ConfiguracoesModel;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

class ConfiguracoesController extends BaseController
{
    private const CHAVES_PUBLICAS = ['municipio_nome', 'municipio_uf'];

    private const CHAVES_PERMITIDAS = [
        'municipio_nome', 'municipio_uf',
        'smtp_host', 'smtp_porta', 'smtp_usuario', 'smtp_senha',
        'smtp_de_nome', 'smtp_de_email', 'smtp_criptografia',
        'whatsapp_api_url', 'whatsapp_api_key', 'whatsapp_admin_token', 'whatsapp_instancia_id',
    ];

    private const MASCARA = '••••••••';

    /** GET /api/configuracoes — público, retorna apenas dados do município */
    public function index(): \CodeIgniter\HTTP\ResponseInterface
    {
        $model = new ConfiguracoesModel();
        $rows  = $model->whereIn('chave', self::CHAVES_PUBLICAS)->findAll();
        return $this->response->setJSON(ConfiguracoesModel::toMap($rows));
    }

    /** GET /api/admin/configuracoes — admin, retorna tudo (sensíveis mascarados) */
    public function show(): \CodeIgniter\HTTP\ResponseInterface
    {
        if (! $this->isAdminOuGestor()) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $model = new ConfiguracoesModel();
        $rows  = $model->findAll();

        $resultado = [];
        foreach ($rows as $row) {
            $chave = $row['chave'];
            if ($row['sensivel']) {
                $configurada = $row['valor'] !== '' && $row['valor'] !== null;
                $resultado[$chave] = '';
                $resultado[$chave . '_configurada'] = $configurada;
            } else {
                $resultado[$chave] = $row['valor'] ?? '';
            }
        }

        return $this->response->setJSON($resultado);
    }

    /** PUT /api/admin/configuracoes — admin, atualiza as chaves fornecidas */
    public function update(): \CodeIgniter\HTTP\ResponseInterface
    {
        if (! $this->isAdminOuGestor()) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $dados = $this->request->getJSON(true);
        if (empty($dados)) {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'Nenhum dado enviado.']);
        }

        $model = new ConfiguracoesModel();
        $now   = date('Y-m-d H:i:s');

        // Carrega todas as chaves permitidas de uma vez (elimina o SELECT por chave).
        $existentes = [];
        foreach ($model->whereIn('chave', self::CHAVES_PERMITIDAS)->findAll() as $linha) {
            $existentes[$linha['chave']] = $linha;
        }

        $paraAtualizar = [];
        $paraInserir   = [];
        foreach ($dados as $chave => $valor) {
            if (! in_array($chave, self::CHAVES_PERMITIDAS, true)) {
                continue;
            }

            $linha = $existentes[$chave] ?? null;
            if ($linha && $linha['sensivel'] && $valor === self::MASCARA) {
                continue; // não sobrescreve campo sensível com a máscara
            }

            if ($linha) {
                $paraAtualizar[] = ['chave' => $chave, 'valor' => (string) $valor, 'updated_at' => $now];
            } else {
                $paraInserir[] = ['chave' => $chave, 'valor' => (string) $valor, 'sensivel' => 0];
            }
        }

        if ($paraAtualizar) {
            $model->updateBatch($paraAtualizar, 'chave');
        }
        if ($paraInserir) {
            $model->insertBatch($paraInserir);
        }

        return $this->response->setStatusCode(200)->setJSON(['message' => 'Configurações salvas.']);
    }

    /** GET /api/admin/configuracoes/whatsapp/status — verifica conexão com UAZAPI */
    public function whatsappStatus(): \CodeIgniter\HTTP\ResponseInterface
    {
        if (! $this->isAdminOuGestor()) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $model = new ConfiguracoesModel();
        $rows  = $model->whereIn('chave', ['whatsapp_api_url', 'whatsapp_api_key', 'whatsapp_instancia_id'])->findAll();
        $cfg   = ConfiguracoesModel::toMap($rows);

        $url     = trim($cfg['whatsapp_api_url'] ?? '');
        $token   = trim($cfg['whatsapp_api_key'] ?? '');
        $session = trim($cfg['whatsapp_instancia_id'] ?? '');

        if ($url === '' || $token === '' || $session === '') {
            return $this->response->setJSON(['status' => 'nao_configurado']);
        }

        $endpoint = rtrim($url, '/') . '/instance/connectionState/' . urlencode($session);

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 8,
            CURLOPT_HTTPHEADER     => ["token: {$token}", 'Accept: application/json'],
        ]);

        $body    = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr !== '') {
            return $this->response->setJSON(['status' => 'erro', 'detalhe' => $curlErr]);
        }

        $data  = json_decode($body, true);
        $state = $data['state'] ?? $data['connectionState'] ?? $data['status'] ?? '';

        if ($httpCode !== 200) {
            return $this->response->setJSON(['status' => 'erro', 'detalhe' => "HTTP {$httpCode}"]);
        }

        $status = strtolower((string) $state) === 'open' ? 'conectado' : 'desconectado';
        return $this->response->setJSON(['status' => $status, 'detalhe' => $state]);
    }

    /** POST /api/admin/configuracoes/email/teste — envia e-mail de teste ao admin logado */
    public function enviarEmailTeste(): \CodeIgniter\HTTP\ResponseInterface
    {
        $payload = $this->jwtPayload();
        $role    = $payload->role ?? '';
        if (! in_array($role, ['admin'], true)) {
            return $this->response->setStatusCode(403)->setJSON(['error' => 'Acesso negado.']);
        }

        $email = $payload->email ?? '';
        if ($email === '') {
            return $this->response->setStatusCode(400)->setJSON(['error' => 'E-mail do usuário não disponível no token.']);
        }

        $service = new \App\Services\EmailService();
        if (! $service->configurado()) {
            return $this->response->setJSON(['status' => 'nao_configurado']);
        }

        try {
            $ok = $service->enviarTeste($email);
            return $this->response->setJSON($ok
                ? ['status' => 'ok', 'email' => $email]
                : ['status' => 'erro', 'detalhe' => 'Falha no envio. Verifique host, porta, usuário e senha.']);
        } catch (\Throwable $e) {
            return $this->response->setJSON(['status' => 'erro', 'detalhe' => $e->getMessage()]);
        }
    }

    private function isAdminOuGestor(): bool
    {
        $payload = $this->jwtPayload();
        $role    = $payload->role ?? '';
        return in_array($role, ['admin'], true);
    }

    /** Decodifica o JWT do header; retorna objeto vazio se inválido */
    private function jwtPayload(): object
    {
        $header = $this->request->getHeaderLine('Authorization');
        if (! str_starts_with($header, 'Bearer ')) {
            return new \stdClass();
        }

        $token  = substr($header, 7);
        $secret = env('JWT_SECRET', '');

        try {
            return JWT::decode($token, new Key($secret, 'HS256'));
        } catch (\Throwable) {
            return new \stdClass();
        }
    }
}
