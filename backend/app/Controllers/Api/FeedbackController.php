<?php

namespace App\Controllers\Api;

use App\Controllers\BaseController;
use App\Models\FeedbackModel;
use CodeIgniter\HTTP\ResponseInterface;

class FeedbackController extends BaseController
{
    protected FeedbackModel $model;

    public function __construct()
    {
        $this->model = new FeedbackModel();
    }

    /**
     * POST /api/feedback
     * Rota pública — registra feedback de usuário com conformidade LGPD.
     */
    public function create(): ResponseInterface
    {
        $data = $this->request->getJSON(true) ?? [];

        // aceite_lgpd deve ser explicitamente verdadeiro — nunca confiar em default
        if (empty($data['aceite_lgpd']) || $data['aceite_lgpd'] != 1) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => ['aceite_lgpd' => 'É necessário aceitar os termos de uso dos dados (LGPD).'],
            ]);
        }

        $payload = [
            'mensagem'    => $data['mensagem']   ?? '',
            'tipo'        => $data['tipo']        ?? 'sugestao',
            'nome'        => trim($data['nome']   ?? '') ?: null,
            'email'       => trim($data['email']  ?? '') ?: null,
            'aceite_lgpd' => 1,
            'finalidade'  => 'Melhoria do Orbi Maker',
            'ip_hash'     => hash('sha256', $this->request->getIPAddress()),
        ];

        if (!$this->model->validate($payload)) {
            return $this->response->setStatusCode(422)->setJSON([
                'errors' => $this->model->errors(),
            ]);
        }

        $this->model->insert($payload);

        return $this->response->setStatusCode(201)->setJSON([
            'message' => 'Feedback registrado com sucesso. Obrigado pela sua contribuição!',
        ]);
    }
}
