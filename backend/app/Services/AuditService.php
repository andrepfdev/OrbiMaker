<?php

namespace App\Services;

use App\Models\AuditLogModel;

class AuditService
{
    /**
     * Registra uma ação de auditoria.
     *
     * @param string     $acao       'create' | 'update' | 'delete'
     * @param string     $entidade   Nome da tabela afetada. Ex: 'jornadas'
     * @param int        $entidadeId ID do registro afetado
     * @param array|null $antes      Estado anterior do registro (update/delete)
     * @param array|null $depois     Estado novo do registro (create/update)
     */
    public static function log(
        string $acao,
        string $entidade,
        int $entidadeId,
        ?array $antes = null,
        ?array $depois = null
    ): void {
        $request = service('request');

        // Extrai o usuário do token JWT decodificado pelo filtro JWTAuth
        $usuarioId = $request->user->sub ?? null;

        model(AuditLogModel::class)->insert([
            'usuario_id' => $usuarioId,
            'acao' => $acao,
            'entidade' => $entidade,
            'entidade_id' => $entidadeId,
            'dados_antes' => $antes !== null ? json_encode($antes, JSON_UNESCAPED_UNICODE) : null,
            'dados_depois' => $depois !== null ? json_encode($depois, JSON_UNESCAPED_UNICODE) : null,
            'ip' => $request->getIPAddress(),
            'user_agent' => $request->getUserAgent()->getAgentString(),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Atalho para log de criação.
     */
    public static function logCreate(string $entidade, int $entidadeId, array $dados): void
    {
        self::log('create', $entidade, $entidadeId, null, $dados);
    }

    /**
     * Atalho para log de atualização.
     * Registra apenas os campos que realmente mudaram.
     */
    public static function logUpdate(string $entidade, int $entidadeId, array $antes, array $depois): void
    {
        // Remove campos de auditoria e sistema que não interessam para o diff
        unset($antes['created_at'], $antes['updated_at'], $antes['deleted_at']);
        unset($depois['created_at'], $depois['updated_at'], $depois['deleted_at']);

        // Serializa campos que contêm arrays aninhados para evitar erro "Array to string conversion"
        $flattenForDiff = function (array $data): array {
            foreach ($data as $key => $value) {
                if (is_array($value)) {
                    $data[$key] = json_encode($value, JSON_UNESCAPED_UNICODE);
                }
            }
            return $data;
        };

        $antesFlat = $flattenForDiff($antes);
        $depoisFlat = $flattenForDiff($depois);

        $camposAlterados = array_keys(array_diff_assoc($depoisFlat, $antesFlat));

        $antesReduzido = array_intersect_key($antes, array_flip($camposAlterados));
        $depoisReduzido = array_intersect_key($depois, array_flip($camposAlterados));

        if (empty($camposAlterados)) {
            return; // nada mudou, não loga
        }

        self::log('update', $entidade, $entidadeId, $antesReduzido, $depoisReduzido);
    }

    /**
     * Atalho para log de exclusão.
     */
    public static function logDelete(string $entidade, int $entidadeId, array $dados): void
    {
        self::log('delete', $entidade, $entidadeId, $dados, null);
    }

    /**
     * Renomeia a Entidade para um nome mais amigável no log.
     * Observe que a Entidade é o nome da tabela, e não do Model. Ex: 'jornadas' e não 'JornadaModel'.
     * Ex: 'jornadas' => 'Jornada', 'usuarios' => 'Usuário'
     */
    // public static function formatarEntidade(string $entidade): string
    // {       
    //     $mapaEntidades = [
    //         'alternativas' => 'Alternativa',
    //         'area_conhecimento' => 'Área de Conhecimento',
    //         'avaliacoes' => 'Avaliação',
    //         'banners' => 'Banner',
    //         'certificados' => 'Certificado',
    //         'escolas' => 'Escola',
    //         'etapa_ensino' => 'Etapa de Ensino',
    //         'eventos' => 'Evento',
    //         'inscricoes' => 'Inscrição',
    //         'inscricoes_eventos' => 'Inscrição em Evento',
    //         'materiais' => 'Material',
    //         'missoes' => 'Missão',
    //         'notificacoes' => 'Notificação',
    //         'progresso_missoes' => 'Progresso em Missão',
    //         'questoes' => 'Questão',
    //         'respostas_usuarios' => 'Resposta de Usuário',
    //         'tipo_escolas' => 'Tipo de Escola',
    //         'jornadas' => 'Jornada',
    //         'users' => 'Usuário',
    //         // Adicione outras entidades conforme necessário
    //     ];

    //     return $mapaEntidades[$entidade] ?? ucfirst($entidade);
    // }    
}
