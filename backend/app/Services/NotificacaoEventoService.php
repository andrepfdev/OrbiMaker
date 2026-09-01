<?php

namespace App\Services;

use App\Models\EventoModel;

/**
 * Orquestra o disparo de notificações de eventos para professores.
 *
 * ⚠️ WHATSAPP RATE LIMITING:
 * Entre cada envio via WhatsApp há um sleep(rand(10, 20)) obrigatório.
 * O intervalo aleatório (10–20s) simula comportamento humano e reduz o risco
 * de bloqueio do número pelo WhatsApp/operadora.
 * Nunca usar intervalo fixo ou inferior a 10s sem autorização explícita.
 */
class NotificacaoEventoService
{
    private EmailService    $emailService;
    private WhatsAppService $whatsappService;

    public function __construct()
    {
        $this->emailService    = new EmailService();
        $this->whatsappService = new WhatsAppService();
    }

    /**
     * Dispara notificações para professores sobre um evento.
     *
     * @param int    $eventoId      ID do evento
     * @param string $canal         'email' | 'whatsapp' | 'ambos'
     * @param string $destinatarios 'todos' | 'inscritos'
     * @param int    $disparadoPor  ID do usuário que acionou o disparo
     *
     * @return array { total, enviados, falhas, log_id }
     * @throws \RuntimeException se o evento não existir ou não estiver publicado
     */
    public function disparar(int $eventoId, string $canal, string $destinatarios, int $disparadoPor): array
    {
        $db = \Config\Database::connect();

        // Carrega e valida evento
        $evento = (new EventoModel())->find($eventoId);
        if (! $evento) {
            throw new \RuntimeException('Evento não encontrado.', 404);
        }
        if ($evento['status'] !== 'publicado') {
            throw new \RuntimeException('O evento precisa estar publicado para notificar.', 422);
        }

        // Valida configuração do canal antes de iniciar
        if (($canal === 'email' || $canal === 'ambos') && ! $this->emailService->configurado()) {
            throw new \RuntimeException('SMTP não configurado. Configure o e-mail em Configurações antes de disparar.', 422);
        }
        if (($canal === 'whatsapp' || $canal === 'ambos') && ! $this->whatsappService->configurado()) {
            throw new \RuntimeException('WhatsApp não configurado. Configure a integração UAZAPI em Configurações antes de disparar.', 422);
        }

        // Busca professores conforme escopo
        $professores = $this->buscarProfessores($db, $eventoId, $destinatarios);

        $total   = count($professores);
        $enviados = 0;
        $falhas  = 0;

        // Cria registro de log
        $logId = $db->table('disparo_logs')->insert([
            'evento_id'           => $eventoId,
            'disparado_por'       => $disparadoPor,
            'canal'               => $canal,
            'destinatarios'       => $destinatarios,
            'total_destinatarios' => $total,
            'total_enviados'      => 0,
            'total_falhas'        => 0,
            'status'              => 'em_andamento',
            'created_at'          => date('Y-m-d H:i:s'),
            'updated_at'          => date('Y-m-d H:i:s'),
        ]);
        $logId = $db->insertID();

        // Dispara para cada professor
        foreach ($professores as $professor) {
            $ok = false;

            if ($canal === 'email' || $canal === 'ambos') {
                $ok = $this->emailService->enviarNotificacaoEvento(
                    $professor['email'],
                    $professor['name'],
                    $evento
                ) || $ok;
            }

            if (($canal === 'whatsapp' || $canal === 'ambos') && ! empty($professor['whatsapp'])) {
                $mensagem = $this->montarMensagemWhatsApp($professor['name'], $evento);
                $ok = $this->whatsappService->enviarMensagem($professor['whatsapp'], $mensagem) || $ok;
                // ⚠️ Intervalo aleatório (10–20s) para simular comportamento humano e evitar bloqueio
                sleep(rand(10, 20));
            }

            $ok ? $enviados++ : $falhas++;
        }

        // Atualiza log com resultado
        $db->table('disparo_logs')->where('id', $logId)->update([
            'total_enviados' => $enviados,
            'total_falhas'   => $falhas,
            'status'         => 'concluido',
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        AuditService::logCreate('disparo_logs', $logId, [
            'evento_id'      => $eventoId,
            'canal'          => $canal,
            'destinatarios'  => $destinatarios,
            'total'          => $total,
            'enviados'       => $enviados,
            'falhas'         => $falhas,
        ]);

        return [
            'total'    => $total,
            'enviados' => $enviados,
            'falhas'   => $falhas,
            'log_id'   => $logId,
        ];
    }

    private function buscarProfessores(\CodeIgniter\Database\BaseConnection $db, int $eventoId, string $destinatarios): array
    {
        $builder = $db->table('users u')
            ->select('u.id, u.name, u.email, u.whatsapp')
            ->join('roles_users ru', 'ru.user_id = u.id AND ru.status = "active"')
            ->where('ru.role_id', 2) // professor
            ->where('u.status', 'active')
            ->where('u.deleted_at IS NULL', null, false);

        if ($destinatarios === 'inscritos') {
            $builder->join('inscricoes_eventos ie', "ie.evento_id = {$eventoId} AND ie.usuario_id = u.id AND ie.deleted_at IS NULL");
        }

        return $builder->get()->getResultArray();
    }

    private function montarMensagemWhatsApp(string $nome, array $evento): string
    {
        $titulo     = $evento['titulo']       ?? 'Evento SEMED AVA';
        $local      = $evento['local']        ?? 'A definir';
        $modalidade = ucfirst($evento['modalidade'] ?? 'presencial');
        $cargaHor   = isset($evento['carga_horaria']) ? $evento['carga_horaria'] . 'h' : '—';
        $dataInicio = isset($evento['data_inicio'])
            ? (new \DateTime($evento['data_inicio']))->format('d/m/Y \à\s H:i')
            : '—';
        $appUrl = env('APP_URL', 'http://localhost:8080');
        $link   = rtrim($appUrl, '/') . '/eventos/' . ($evento['id'] ?? '');

        return <<<MSG
📚 *AVA SEMED Grajaú*

Olá {$nome}!

Um novo evento está disponível para inscrição:

*{$titulo}*
📅 {$dataInicio}
📍 {$local}
🎓 {$modalidade} | ⏱ {$cargaHor}

Acesse para se inscrever:
{$link}
MSG;
    }
}
