<?php

namespace App\Services;

use App\Models\ConfiguracoesModel;

/**
 * Serviço de envio de mensagens via WhatsApp (UAZAPI).
 *
 * ⚠️ RATE LIMITING OBRIGATÓRIO:
 * Entre cada chamada a enviarMensagem(), o código consumidor DEVE aguardar
 * um intervalo aleatório mínimo de 10 segundos — ex: sleep(rand(10, 20)) —
 * para simular comportamento humano e evitar bloqueio do número pela
 * operadora/WhatsApp por disparo em massa.
 */
class WhatsAppService
{
    private string $apiUrl       = '';
    private string $apiKey       = '';
    private string $instanciaId  = '';

    public function __construct()
    {
        $rows = (new ConfiguracoesModel())
            ->whereIn('chave', ['whatsapp_api_url', 'whatsapp_api_key', 'whatsapp_instancia_id'])
            ->findAll();

        $cfg = ConfiguracoesModel::toMap($rows);

        $this->apiUrl      = trim($cfg['whatsapp_api_url']      ?? '');
        $this->apiKey      = trim($cfg['whatsapp_api_key']      ?? '');
        $this->instanciaId = trim($cfg['whatsapp_instancia_id'] ?? '');
    }

    /** Verifica se as configurações mínimas estão presentes */
    public function configurado(): bool
    {
        return $this->apiUrl !== '' && $this->instanciaId !== '';
    }

    /**
     * Envia mensagem de texto via UAZAPI.
     *
     * ⚠️ Chame sleep(rand(10, 20)) entre envios consecutivos para não bloquear o número.
     *
     * @param string $numero   Número no formato 11912345678 (sem +55, sem traço)
     * @param string $mensagem Texto a enviar (suporta *negrito* e _itálico_ do WhatsApp)
     */
    public function enviarMensagem(string $numero, string $mensagem): bool
    {
        if (! $this->configurado()) {
            log_message('warning', 'WhatsAppService: API não configurada.');
            return false;
        }

        $numero = preg_replace('/\D/', '', $numero);
        if (strlen($numero) < 10) {
            log_message('warning', "WhatsAppService: número inválido ({$numero}).");
            return false;
        }

        // Garante prefixo 55 (Brasil)
        if (! str_starts_with($numero, '55')) {
            $numero = '55' . $numero;
        }

        $endpoint = rtrim($this->apiUrl, '/') . '/message/sendText/' . $this->instanciaId;

        $payload = json_encode(['number' => $numero, 'text' => $mensagem]);

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Authorization: ' . $this->apiKey,
            ],
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $erro     = curl_error($ch);
        curl_close($ch);

        if ($erro) {
            log_message('error', "WhatsAppService: curl error para {$numero}: {$erro}");
            return false;
        }

        if ($httpCode < 200 || $httpCode >= 300) {
            log_message('error', "WhatsAppService: HTTP {$httpCode} para {$numero}: {$response}");
            return false;
        }

        log_message('info', "WhatsAppService: mensagem enviada para {$numero}");
        return true;
    }
}
