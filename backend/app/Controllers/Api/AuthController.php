<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\UserModel;
use App\Services\EmailService;
use Firebase\JWT\JWT;
use Config\JWT as JWTConfig;
use CodeIgniter\HTTP\ResponseInterface;

class AuthController extends BaseController
{
    public function login(): ResponseInterface
    {
        $body  = $this->getRequestData();

        $rules = [
            'email'    => 'required|valid_email',
            'password' => 'required|min_length[8]',
        ];

        $messages = [
            'email' => [
                'required'    => 'O campo email é obrigatório.',
                'valid_email' => 'O campo email deve conter um endereço de email válido.',
            ],
            'password' => [
                'required'   => 'O campo senha é obrigatório.',
                'min_length' => 'A senha deve ter pelo menos 8 caracteres.',
            ],
        ];

        if (! $this->validateData($body, $rules, $messages)) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->validator->getErrors()]);
        }
        $model = new UserModel();
        $user  = $model->where('email', $body['email'])->first();

        if (! $user || ! password_verify($body['password'], $user['password'])) {
            return $this->response->setStatusCode(401)->setJSON(['error' => 'Credenciais inválidas.']);
        }

        // Verifica se usuário está ativo
        if ($user['status'] !== 'active') {
            return $this->response->setStatusCode(403)->setJSON([
                'error' => 'Usuário inativo. Entre em contato com o administrador.',
            ]);
        }

        // Verifica se o município (tenant) do usuário está ativo e não foi removido.
        // MunicipioModel aplica o filtro de soft delete, então um município removido
        // retorna null e o login é bloqueado da mesma forma que um município inativo.
        $m = null;
        if (! empty($user['municipio_id'])) {
            $m = (new \App\Models\MunicipioModel())->find($user['municipio_id']);
            if (! $m || $m['status'] !== 'active') {
                return $this->response->setStatusCode(403)->setJSON([
                    'error' => 'Município desativado.',
                ]);
            }
        }

        $role = $model->getRole($user['id']);

        $config  = new JWTConfig();
        $payload = [
            'iss'  => base_url(),
            'iat'  => time(),
            'exp'  => time() + $config->ttl,
            'sub'  => $user['id'],
            'role' => $role,
        ];

        $token = JWT::encode($payload, $config->secret, 'HS256');

        unset($user['password'], $user['id']);
        $user['role'] = $role;
        $user['hash'] = $user['hash'] ?? null;

        $user['municipio_nome'] = $m ? "{$m['nome']} — {$m['uf']}" : null;

        return $this->response->setJSON(['token' => $token, 'user' => $user]);
    }

    /**
     * POST /api/auth/recuperar-senha - Solicita recuperação de senha
     */
    public function recuperarSenha(): ResponseInterface
    {
        $body = $this->getRequestData();

        if (! $this->validateData($body, ['email' => 'required|valid_email'], [
            'email' => [
                'required'    => 'O campo email é obrigatório.',
                'valid_email' => 'O campo email deve conter um endereço válido.',
            ],
        ])) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => $this->validator->getErrors()]);
        }

        $model = new UserModel();
        $user = $model->where('email', $body['email'])->first();

        // Por segurança, não informar se o usuário existe ou não
        if (! $user) {
            return $this->response->setJSON([
                'message' => 'Se o e-mail estiver cadastrado, você receberá as instruções de recuperação.',
            ]);
        }

        // Verifica se usuário está ativo
        if ($user['status'] !== 'active') {
            return $this->response->setStatusCode(403)->setJSON([
                'error' => 'Usuário inativo. Entre em contato com o administrador.',
            ]);
        }

        // Gera token de 6 dígitos (protegido por rate limiting no nginx: 5r/min)
        $token = (string) random_int(100000, 999999);
        $expiresAt = date('Y-m-d H:i:s', strtotime('+1 hour'));

        // Salva token e data de expiração
        $model->update($user['id'], [
            'recovery_token' => $token,
            'recovery_token_expires_at' => $expiresAt,
        ]);

        // Envia e-mail via SMTP configurado
        try {
            $emailService = new EmailService();
            $enviado = $emailService->enviarRecuperacaoSenha($user['email'], $user['name'], (string) $token);

            if (! $enviado) {
                log_message('error', 'Falha ao enviar e-mail de recuperação para: ' . $user['email']);
            }
        } catch (\Throwable $e) {
            log_message('error', 'Erro ao instanciar serviço de e-mail: {error}', ['error' => $e->getMessage()]);
        }

        return $this->response->setJSON([
            'message' => 'Se o e-mail estiver cadastrado, você receberá as instruções de recuperação.',
        ]);
    }

    /**
     * POST /api/auth/validar-token - Valida token de recuperação
     */
    public function validarToken(): ResponseInterface
    {
        $body = $this->getRequestData();

        if (empty($body['token'])) {
            return $this->response->setStatusCode(422)->setJSON([
                'error' => 'O token é obrigatório.',
            ]);
        }

        $model = new UserModel();
        $user = $model->where('recovery_token', $body['token'])->first();

        if (! $user) {
            return $this->response->setStatusCode(404)->setJSON([
                'error' => 'Token inválido.',
            ]);
        }

        // Verifica se token expirou
        if (isset($user['recovery_token_expires_at']) && strtotime($user['recovery_token_expires_at']) < time()) {
            return $this->response->setStatusCode(400)->setJSON([
                'error' => 'Token expirado. Solicite uma nova recuperação.',
            ]);
        }

        return $this->response->setJSON([
            'valid' => true,
            'email' => $user['email'],
        ]);
    }

    /**
     * PUT /api/auth/redefinir-senha - Redefine senha com token
     */
    public function redefinirSenha(): ResponseInterface
    {
        $body = $this->getRequestData();

        if (empty($body['token']) || empty($body['password'])) {
            return $this->response->setStatusCode(422)->setJSON([
                'error' => 'Token e nova senha são obrigatórios.',
            ]);
        }

        if (strlen($body['password']) < 8) {
            return $this->response->setStatusCode(422)->setJSON([
                'error' => 'A senha deve ter pelo menos 8 caracteres.',
            ]);
        }

        $model = new UserModel();
        $user = $model->where('recovery_token', $body['token'])->first();

        if (! $user) {
            return $this->response->setStatusCode(404)->setJSON([
                'error' => 'Token inválido.',
            ]);
        }

        // Verifica se token expirou
        if (isset($user['recovery_token_expires_at']) && strtotime($user['recovery_token_expires_at']) < time()) {
            return $this->response->setStatusCode(400)->setJSON([
                'error' => 'Token expirado. Solicite uma nova recuperação.',
            ]);
        }

        // Atualiza senha
        $model->update($user['id'], [
            'password' => $body['password'],
            'recovery_token' => null,
            'recovery_token_expires_at' => null,
        ]);

        return $this->response->setJSON([
            'message' => 'Senha redefinida com sucesso.',
        ]);
    }
}
