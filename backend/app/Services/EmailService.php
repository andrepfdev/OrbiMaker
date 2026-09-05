<?php

namespace App\Services;

use App\Models\ConfiguracoesModel;

class EmailService
{
    private array $cfg;

    public function __construct()
    {
        $rows = (new ConfiguracoesModel())
            ->whereIn('chave', [
                'smtp_host', 'smtp_porta', 'smtp_usuario', 'smtp_senha',
                'smtp_de_nome', 'smtp_de_email', 'smtp_criptografia',
            ])->findAll();
        $this->cfg = ConfiguracoesModel::toMap($rows);
    }

    /** Há host SMTP configurado? */
    public function configurado(): bool
    {
        return trim($this->cfg['smtp_host'] ?? '') !== '';
    }

    /** Instância de e-mail do CI4 já inicializada com a config SMTP do banco */
    private function montarEmail(): \CodeIgniter\Email\Email
    {
        $crypto = $this->cfg['smtp_criptografia'] ?? 'tls';

        $email = \Config\Services::email();
        $email->initialize([
            'protocol'   => 'smtp',
            'SMTPHost'   => $this->cfg['smtp_host'] ?? '',
            'SMTPUser'   => $this->cfg['smtp_usuario'] ?? '',
            'SMTPPass'   => $this->cfg['smtp_senha'] ?? '',
            'SMTPPort'   => (int) ($this->cfg['smtp_porta'] ?? 587),
            'SMTPCrypto' => $crypto === 'none' ? '' : $crypto,
            'mailType'   => 'html',
            'charset'    => 'UTF-8',
        ]);

        return $email;
    }

    /** Remetente configurado (com fallback para env) */
    private function remetente(): array
    {
        return [
            'email' => ($this->cfg['smtp_de_email'] ?? '') ?: env('BREVO_FROM_EMAIL', 'noreply@orbimaker.com.br'),
            'nome'  => ($this->cfg['smtp_de_nome'] ?? '')  ?: env('BREVO_FROM_NAME', 'Orbi Maker'),
        ];
    }

    /** Dispara o e-mail e registra debug em caso de falha */
    private function enviar(string $para, string $assunto, string $html): bool
    {
        $mail = $this->montarEmail();
        $r    = $this->remetente();

        $mail->setFrom($r['email'], $r['nome']);
        $mail->setTo($para);
        $mail->setSubject($assunto);
        $mail->setMessage($html);

        if ($mail->send(false)) {
            log_message('info', 'E-mail enviado para: ' . $para . ' (' . $assunto . ')');
            return true;
        }

        log_message('error', 'Falha ao enviar e-mail para ' . $para . ': ' . $mail->printDebugger(['headers']));
        return false;
    }

    /** E-mail de recuperação de senha */
    public function enviarRecuperacaoSenha(string $email, string $nome, string $token): bool
    {
        $link = env('APP_URL', 'http://localhost:8080') . '/resetar-senha?token=' . $token;
        return $this->enviar($email, 'Recuperação de Senha - Orbi Maker', $this->getHtmlRecuperacao($nome, $link));
    }

    /** E-mail de boas-vindas com senha temporária */
    public function enviarBoasVindas(string $email, string $nome, string $senhaTemporaria): bool
    {
        $link = env('APP_URL', 'http://localhost:8080') . '/login';
        return $this->enviar(
            $email,
            'Bem-vindo ao Orbi Maker - Suas Credenciais de Acesso',
            $this->getHtmlBoasVindas($nome, $email, $senhaTemporaria, $link),
        );
    }

    /** E-mail de teste de configuração SMTP */
    public function enviarTeste(string $email): bool
    {
        return $this->enviar($email, 'Teste de configuração SMTP - AVA', $this->getHtmlTeste());
    }

    /**
     * Template HTML para e-mail de recuperação
     */
    protected function getHtmlRecuperacao(string $nome, string $link): string
    {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #1e40af; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
        .content { background: #f9fafb; padding: 30px; border: 1px solid #e5e7eb; }
        .button { display: inline-block; background: #1e40af; color: white; padding: 12px 30px; text-decoration: none; border-radius: 6px; margin: 20px 0; }
        .footer { background: #f3f4f6; padding: 20px; text-align: center; font-size: 12px; border-radius: 0 0 8px 8px; }
        .warning { background: #fef3c7; border-left: 4px solid #f59e0b; padding: 12px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Orbi Maker</h1>
            <p>Recuperação de Senha</p>
        </div>
        <div class="content">
            <p>Olá <strong>{$nome}</strong>,</p>
            <p>Você solicitou a recuperação de senha no Orbi Maker.</p>
            <p style="text-align: center;">
                <a href="{$link}" class="button">Redefinir Senha</a>
            </p>
            <p>Ou copie e cole o link abaixo no seu navegador:</p>
            <p style="word-break: break-all; background: #fff; padding: 10px; border: 1px solid #e5e7eb; border-radius: 4px;">{$link}</p>
            <div class="warning">
                <strong>⚠️ Importante:</strong> Este link é válido por 1 hora.
            </div>
            <p>Se você não solicitou esta recuperação, ignore este e-mail.</p>
        </div>
        <div class="footer">
            <p>Equipe Orbi Maker - Plataforma de Educação</p>
            <p>Este é um e-mail automático, por favor não responda.</p>
        </div>
    </div>
</body>
</html>
HTML;
    }

    /**
     * Template HTML para e-mail de boas-vindas
     */
    protected function getHtmlBoasVindas(string $nome, string $email, string $senha, string $link): string
    {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #059669; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
        .content { background: #f9fafb; padding: 30px; border: 1px solid #e5e7eb; }
        .credentials { background: #fff; border: 2px solid #059669; border-radius: 8px; padding: 20px; margin: 20px 0; }
        .credential-item { margin: 10px 0; }
        .credential-label { font-weight: bold; color: #059669; }
        .button { display: inline-block; background: #059669; color: white; padding: 12px 30px; text-decoration: none; border-radius: 6px; margin: 20px 0; }
        .footer { background: #f3f4f6; padding: 20px; text-align: center; font-size: 12px; border-radius: 0 0 8px 8px; }
        .alert { background: #dbeafe; border-left: 4px solid #2563eb; padding: 12px; margin: 20px 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Bem-vindo(a) ao Orbi Maker!</h1>
        </div>
        <div class="content">
            <p>Olá <strong>{$nome}</strong>,</p>
            <p>É um prazer tê-lo(a) conosco! Seu cadastro foi realizado com sucesso.</p>

            <div class="credentials">
                <h3 style="margin-top: 0; color: #059669;">📋 Suas Credenciais de Acesso</h3>
                <div class="credential-item">
                    <span class="credential-label">E-mail:</span><br>
                    {$email}
                </div>
                <div class="credential-item">
                    <span class="credential-label">Senha temporária:</span><br>
                    <code style="background: #f3f4f6; padding: 4px 8px; border-radius: 4px; font-size: 16px;">{$senha}</code>
                </div>
            </div>

            <p style="text-align: center;">
                <a href="{$link}" class="button">Acessar Sistema</a>
            </p>

            <div class="alert">
                <strong>🔒 Importante:</strong> Por segurança, altere sua senha após o primeiro login.
            </div>
        </div>
        <div class="footer">
            <p>Equipe Orbi Maker - Plataforma de Educação</p>
            <p>Este é um e-mail automático, por favor não responda.</p>
        </div>
    </div>
</body>
</html>
HTML;
    }

    /**
     * Template HTML para e-mail de teste de configuração
     */
    protected function getHtmlTeste(): string
    {
        return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <style>
        body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
        .container { max-width: 600px; margin: 0 auto; padding: 20px; }
        .header { background: #02643A; color: white; padding: 20px; text-align: center; border-radius: 8px 8px 0 0; }
        .content { background: #f9fafb; padding: 30px; border: 1px solid #e5e7eb; }
        .ok { background: #d1fae5; border-left: 4px solid #059669; padding: 12px; margin: 20px 0; }
        .footer { background: #f3f4f6; padding: 20px; text-align: center; font-size: 12px; border-radius: 0 0 8px 8px; }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <h1>Orbi Maker</h1>
            <p>Teste de Configuração SMTP</p>
        </div>
        <div class="content">
            <div class="ok">
                <strong>✅ Sucesso!</strong> Se você está lendo este e-mail, o envio via SMTP está funcionando corretamente.
            </div>
            <p>Este é um e-mail automático de teste enviado a partir das configurações do painel administrativo.</p>
        </div>
        <div class="footer">
            <p>Equipe Orbi Maker - Plataforma de Educação</p>
            <p>Este é um e-mail automático, por favor não responda.</p>
        </div>
    </div>
</body>
</html>
HTML;
    }
}
