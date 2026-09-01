<?php

namespace App\Controllers;

use CodeIgniter\Controller;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Psr\Log\LoggerInterface;

/**
 * BaseController provides a convenient place for loading components
 * and performing functions that are needed by all your controllers.
 *
 * Extend this class in any new controllers:
 * ```
 *     class Home extends BaseController
 * ```
 *
 * For security, be sure to declare any new methods as protected or private.
 */
abstract class BaseController extends Controller
{
    /**
     * Be sure to declare properties for any property fetch you initialized.
     * The creation of dynamic property is deprecated in PHP 8.2.
     */

    // protected $session;

    /**
     * Lê o corpo da requisição como JSON (produção) ou POST data (testes CI4 FeatureTest).
     * André Pereira - 20-04-2026
     */
    protected function getRequestData(): array
    {
        $data = $this->request->getJSON(true) ?? $this->request->getPost() ?? [];

        return $this->normalizeBooleans($data);
    }

    /**
     * Converte booleanos nativos (JSON true/false) para 0/1 antes de chegar
     * na validação do Model. Campos como "certificado", "publicada" e
     * "destaque" usam regra `integer|in_list[0,1]`, que falha com um
     * booleano `true` literal mas aceita 0/1.
     */
    private function normalizeBooleans(array $data): array
    {
        foreach ($data as $key => $value) {
            if (is_bool($value)) {
                $data[$key] = $value ? 1 : 0;
            } elseif (is_array($value)) {
                $data[$key] = $this->normalizeBooleans($value);
            }
        }

        return $data;
    }

    /**
     * Converte um campo `xxxHash` recebido do frontend (hash público de uma entidade)
     * no `xxx_id` interno esperado pelo Model, removendo o campo hash de $data.
     * Retorna uma resposta de erro (422) se o hash não corresponder a nenhum registro, ou null se tudo certo.
     */
    protected function resolveHashToId(array &$data, string $hashField, string $idField, string $modelClass): ?ResponseInterface
    {
        if (! array_key_exists($hashField, $data)) {
            return null;
        }

        $hash = $data[$hashField];
        unset($data[$hashField]);

        if (empty($hash)) {
            $data[$idField] = null;
            return null;
        }

        $registro = (new $modelClass())->where('hash', $hash)->first();
        if (! $registro) {
            return $this->response->setStatusCode(422)->setJSON(['errors' => [$hashField => 'Registro não encontrado.']]);
        }

        $data[$idField] = $registro['id'];
        return null;
    }

    /**
     * Extrai o user_id do token JWT do header Authorization.
     * Retorna null se ausente, expirado ou inválido (uso em rotas públicas opcionais).
     */
    protected function getAuthUserId(): ?int
    {
        $header = $this->request->getHeaderLine('Authorization');
        if (!$header || !str_starts_with($header, 'Bearer ')) {
            return null;
        }
        $token = substr($header, 7);
        try {
            $config  = new \Config\JWT();
            $decoded = JWT::decode($token, new Key($config->secret, 'HS256'));
            return isset($decoded->sub) ? (int) $decoded->sub : null;
        } catch (\Exception) {
            return null;
        }
    }

    /**
     * Extrai a role do usuário autenticado a partir do token JWT.
     * Retorna string vazia se o token for inválido ou ausente.
     */
    protected function getTokenRole(): string
    {
        $header = $this->request->getHeaderLine('Authorization');
        if (preg_match('/Bearer\s+(.*)$/i', $header, $matches)) {
            try {
                $config  = new \Config\JWT();
                $decoded = JWT::decode($matches[1], new Key($config->secret, 'HS256'));
                return $decoded->role ?? '';
            } catch (\Exception) {
                return '';
            }
        }
        return '';
    }

    /**
     * @return void
     */
    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        // Load here all helpers you want to be available in your controllers that extend BaseController.
        // Caution: Do not put the this below the parent::initController() call below.
        // $this->helpers = ['form', 'url'];

        // Caution: Do not edit this line.
        parent::initController($request, $response, $logger);

        // Preload any models, libraries, etc, here.
        // $this->session = service('session');
    }
}
