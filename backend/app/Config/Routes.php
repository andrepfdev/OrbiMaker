<?php

use App\Controllers\Home;
use App\Controllers\Api\AreaConhecimentoController;
use App\Controllers\Api\AlternativasController;
use App\Controllers\Api\AuditLogController;
use App\Controllers\Api\AuthController;
use App\Controllers\Api\AvaliacoesController;
use App\Controllers\Api\BannerController;
use App\Controllers\Api\BnccController;
use App\Controllers\Api\ConfiguracoesController;
use App\Controllers\Api\EscolaController;
use App\Controllers\Api\EtapaEnsinoController;
use App\Controllers\Api\EventosController;
use App\Controllers\Api\MeController;
use App\Controllers\Api\FeedbackController;
use App\Controllers\Api\InscricoesController;
use App\Controllers\Api\MateriaisController;
use App\Controllers\Api\MissoesController;
use App\Controllers\Api\NoticiasController;
use App\Controllers\Api\QuestoesController;
use App\Controllers\Api\TipoEscolaController;
use App\Controllers\Api\CertificadoController;
use App\Controllers\Api\RegioesController;
use App\Controllers\Api\JornadasController;
use App\Controllers\Api\UserController;
use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', [Home::class, 'index']);

// Rotas públicas de autenticação (com CORS)
$routes->options('api/login', [AuthController::class, 'login'], ['filter' => 'cors']);
$routes->post('api/login', [AuthController::class, 'login']);
$routes->options('api/register', [UserController::class, 'register'], ['filter' => 'cors']);
$routes->post('api/register', [UserController::class, 'register']);
$routes->options('api/auth/recuperar-senha', [AuthController::class, 'recuperarSenha'], ['filter' => 'cors']);
$routes->post('api/auth/recuperar-senha', [AuthController::class, 'recuperarSenha']);
$routes->options('api/auth/validar-token', [AuthController::class, 'validarToken'], ['filter' => 'cors']);
$routes->post('api/auth/validar-token', [AuthController::class, 'validarToken']);
$routes->options('api/auth/redefinir-senha', [AuthController::class, 'redefinirSenha'], ['filter' => 'cors']);
$routes->put('api/auth/redefinir-senha', [AuthController::class, 'redefinirSenha']);

// Rotas públicas de conteúdo (com CORS)
$routes->options('api/banners', [BannerController::class, 'index'], ['filter' => 'cors']);
$routes->get('api/banners', [BannerController::class, 'index'], ['filter' => 'cors']);

// Eventos — listagem e visualização pública
$routes->options('api/eventos', [EventosController::class, 'index'], ['filter' => 'cors']);
$routes->get('api/eventos', [EventosController::class, 'index'], ['filter' => 'cors']);
$routes->options('api/eventos/(:segment)', [EventosController::class, 'show'], ['filter' => 'cors']);
$routes->get('api/eventos/(:segment)', [EventosController::class, 'show'], ['filter' => 'cors']);

// Notícias — listagem e visualização pública
$routes->options('api/noticias', [NoticiasController::class, 'index'], ['filter' => 'cors']);
$routes->get('api/noticias', [NoticiasController::class, 'index'], ['filter' => 'cors']);
$routes->options('api/noticias/(:segment)', [NoticiasController::class, 'show'], ['filter' => 'cors']);
$routes->get('api/noticias/(:segment)', [NoticiasController::class, 'show'], ['filter' => 'cors']);

// Regiões de Orbis — resumo público (página de destino)
$routes->options('api/regioes/(:segment)/resumo', [RegioesController::class, 'resumo'], ['filter' => 'cors']);
$routes->get('api/regioes/(:segment)/resumo', [RegioesController::class, 'resumo'], ['filter' => 'cors']);

// BNCC Computação — lista de habilidades (referência pública, usada no editor de missões)
$routes->options('api/bncc', [BnccController::class, 'index'], ['filter' => 'cors']);
$routes->get('api/bncc', [BnccController::class, 'index'], ['filter' => 'cors']);

// Jornadas — listagem e visualização pública
$routes->options('api/jornadas', [JornadasController::class, 'index'], ['filter' => 'cors']);
$routes->get('api/jornadas', [JornadasController::class, 'index'], ['filter' => 'cors']);
$routes->options('api/jornadas/(:segment)', [JornadasController::class, 'show'], ['filter' => 'cors']);
$routes->get('api/jornadas/(:segment)', [JornadasController::class, 'show'], ['filter' => 'cors']);

// Etapas de ensino — leitura pública (usada em filtros sem login)
$routes->options('api/etapas-ensino', [EtapaEnsinoController::class, 'index'], ['filter' => 'cors']);
$routes->get('api/etapas-ensino', [EtapaEnsinoController::class, 'index'], ['filter' => 'cors']);

// Estatísticas públicas do portal
$routes->options('api/stats', [UserController::class, 'stats'], ['filter' => 'cors']);
$routes->get('api/stats', [UserController::class, 'stats'], ['filter' => 'cors']);

// Feedback de usuário — rota pública (LGPD)
$routes->options('api/feedback', [FeedbackController::class, 'create'], ['filter' => 'cors']);
$routes->post('api/feedback', [FeedbackController::class, 'create'], ['filter' => 'cors']);

// Configurações do município — leitura pública
$routes->options('api/configuracoes', [ConfiguracoesController::class, 'index'], ['filter' => 'cors']);
$routes->get('api/configuracoes', [ConfiguracoesController::class, 'index'], ['filter' => 'cors']);

// Certificados — verificação pública de autenticidade (sem auth)
$routes->options('api/certificados/(:segment)/verificar', [CertificadoController::class, 'verificar'], ['filter' => 'cors']);
$routes->get('api/certificados/(:segment)/verificar', [CertificadoController::class, 'verificar'], ['filter' => 'cors']);

// Formadores — listagem pública e perfil (autenticado)
$routes->options('api/formadores', [UserController::class, 'formadores'], ['filter' => 'cors']);
$routes->get('api/formadores', [UserController::class, 'formadores'], ['filter' => 'cors']);
$routes->options('api/formadores/perfil', [UserController::class, 'updatePerfilFormador'], ['filter' => 'cors']);
$routes->put('api/formadores/perfil', [UserController::class, 'updatePerfilFormador'], ['filter' => ['cors', 'jwtauth']]);

// Rotas protegidas por JWT (com CORS)
$routes->group('api', ['filter' => ['jwtauth', 'cors']], static function ($routes) {
    // Usuário autenticado (XP, nível)
    $routes->get('me', [MeController::class, 'index']);
    $routes->put('me', [MeController::class, 'atualizar']);

    // Configurações — admin/gestor
    $routes->get('admin/configuracoes/whatsapp/status', [ConfiguracoesController::class, 'whatsappStatus']);
    $routes->post('admin/configuracoes/email/teste', [ConfiguracoesController::class, 'enviarEmailTeste']);
    $routes->get('admin/configuracoes', [ConfiguracoesController::class, 'show']);
    $routes->put('admin/configuracoes', [ConfiguracoesController::class, 'update']);

    // Audit Logs
    $routes->get('audit-logs', [AuditLogController::class, 'index']);
    $routes->get('audit-logs/(:segment)', [AuditLogController::class, 'show']);

    // Banners — dashboard
    $routes->get('banners/todos', [BannerController::class, 'todos']);
    $routes->get('banners/(:segment)', [BannerController::class, 'show']);
    $routes->post('banners/upload', [BannerController::class, 'upload']);
    $routes->post('banners', [BannerController::class, 'store']);
    $routes->put('banners/(:segment)', [BannerController::class, 'update']);
    $routes->delete('banners/(:segment)/imagem', [BannerController::class, 'destroyImagem']);
    $routes->delete('banners/(:segment)', [BannerController::class, 'destroy']);

    // Users — dashboard
    $routes->get('users', [UserController::class, 'index']);
    $routes->get('users/(:segment)', [UserController::class, 'show']);
    $routes->post('users', [UserController::class, 'store']);
    $routes->put('users/(:segment)', [UserController::class, 'update']);
    $routes->put('users/(:segment)/password', [UserController::class, 'updatePassword']);
    $routes->put('users/(:segment)/perfil', [UserController::class, 'updatePerfilFormadorById']);
    $routes->delete('users/(:segment)', [UserController::class, 'destroy']);

    // Áreas de conhecimento
    $routes->get('areas-conhecimento', [AreaConhecimentoController::class, 'index']);
    $routes->post('areas-conhecimento', [AreaConhecimentoController::class, 'store']);
    $routes->put('areas-conhecimento/(:segment)', [AreaConhecimentoController::class, 'update']);
    $routes->delete('areas-conhecimento/(:segment)', [AreaConhecimentoController::class, 'destroy']);

    // Etapas de ensino (GET público — movido para rotas abertas)
    $routes->post('etapas-ensino', [EtapaEnsinoController::class, 'store']);
    $routes->put('etapas-ensino/(:segment)', [EtapaEnsinoController::class, 'update']);
    $routes->delete('etapas-ensino/(:segment)', [EtapaEnsinoController::class, 'destroy']);

    // Tipos de escola
    $routes->get('tipo-escolas', [TipoEscolaController::class, 'index']);
    $routes->post('tipo-escolas', [TipoEscolaController::class, 'store']);
    $routes->put('tipo-escolas/(:segment)', [TipoEscolaController::class, 'update']);
    $routes->delete('tipo-escolas/(:segment)', [TipoEscolaController::class, 'destroy']);

    // Escolas — CRUD protegido por JWT
    $routes->get('escolas', [EscolaController::class, 'index']);
    $routes->get('escolas/opcoes', [EscolaController::class, 'opcoes']);
    $routes->get('escolas/(:segment)', [EscolaController::class, 'show']);
    $routes->post('escolas', [EscolaController::class, 'store']);
    $routes->put('escolas/(:segment)', [EscolaController::class, 'update']);
    $routes->delete('escolas/(:segment)', [EscolaController::class, 'destroy']);

    // Notícias — CRUD
    $routes->get('admin/noticias', [NoticiasController::class, 'indexAdmin']);
    $routes->post('noticias', [NoticiasController::class, 'store']);
    $routes->put('noticias/(:segment)', [NoticiasController::class, 'update']);
    $routes->delete('noticias/(:segment)', [NoticiasController::class, 'destroy']);
    $routes->post('noticias/(:segment)/capa', [NoticiasController::class, 'uploadCapa']);
    $routes->delete('noticias/(:segment)/capa', [NoticiasController::class, 'removerCapa']);
    $routes->put('noticias/(:segment)/destaque', [NoticiasController::class, 'definirDestaque']);

    // Eventos — CRUD + inscrição
    $routes->get('admin/eventos', [EventosController::class, 'indexAdmin']);
    $routes->post('eventos', [EventosController::class, 'store']);
    $routes->put('eventos/(:segment)', [EventosController::class, 'update']);
    $routes->delete('eventos/(:segment)', [EventosController::class, 'destroy']);
    $routes->post('eventos/(:segment)/capa', [EventosController::class, 'uploadCapa']);
    $routes->delete('eventos/(:segment)/capa', [EventosController::class, 'removerCapa']);
    $routes->post('eventos/(:segment)/inscrever', [EventosController::class, 'inscrever']);
    $routes->delete('eventos/(:segment)/cancelar', [EventosController::class, 'cancelarInscricao']);
    $routes->post('eventos/(:segment)/notificar', [EventosController::class, 'notificar']);
    $routes->get('eventos/(:segment)/inscritos', [EventosController::class, 'listarInscritos']);
    $routes->put('inscritos/(:segment)/presenca', [EventosController::class, 'marcarPresenca']);
    $routes->get('minhas-inscricoes-eventos', [EventosController::class, 'minhasInscricoes']);

    // Certificados — emissão e download (autenticados)
    $routes->post('eventos/(:segment)/certificado', [CertificadoController::class, 'emitirEvento']);
    $routes->post('jornadas/(:segment)/certificado', [CertificadoController::class, 'emitirJornada']);
    $routes->get('certificados/(:segment)/download', [CertificadoController::class, 'download']);
    $routes->get('meus-certificados', [CertificadoController::class, 'meusCertificados']);

    // Inscrições e progresso
    $routes->post('jornadas/(:segment)/ingressar', [InscricoesController::class, 'ingressar']);
    $routes->post('missoes/(:segment)/concluir', [InscricoesController::class, 'concluirMissao']);
    $routes->post('aulas/(:segment)/concluir', [InscricoesController::class, 'concluirAula']);
    $routes->get('jornadas/(:segment)/relatorio-progresso', [InscricoesController::class, 'relatorioProgresso']);

    // Jornadas do formador autenticado
    $routes->get('minhas-jornadas', [JornadasController::class, 'minhasJornadas']);

    // Admin — gerenciamento de jornadas
    $routes->get('admin/jornadas', [JornadasController::class, 'indexAdmin']);
    $routes->get('admin/jornadas/(:segment)', [JornadasController::class, 'showAdmin']);
    $routes->post('jornadas', [JornadasController::class, 'store']);
    $routes->put('jornadas/(:segment)', [JornadasController::class, 'update']);
    $routes->delete('jornadas/(:segment)', [JornadasController::class, 'destroy']);
    $routes->post('jornadas/(:segment)/capa', [JornadasController::class, 'uploadCapa']);
    $routes->delete('jornadas/(:segment)/capa', [JornadasController::class, 'removerCapa']);

    // Missões — CRUD
    $routes->post('jornadas/(:segment)/missoes', [MissoesController::class, 'store']);
    $routes->put('missoes/(:segment)', [MissoesController::class, 'update']);
    $routes->delete('missoes/(:segment)', [MissoesController::class, 'destroy']);

    // Materiais — CRUD
    $routes->post('missoes/(:segment)/materiais', [MateriaisController::class, 'store']);
    $routes->post('materiais/(:segment)/arquivo', [MateriaisController::class, 'uploadArquivo']);
    $routes->put('materiais/(:segment)', [MateriaisController::class, 'update']);
    $routes->delete('materiais/(:segment)', [MateriaisController::class, 'destroy']);

    // Avaliações — CRUD + iniciar/submeter/resultado
    $routes->get('missoes/(:segment)/avaliacoes', [AvaliacoesController::class, 'index']);
    $routes->post('missoes/(:segment)/avaliacoes', [AvaliacoesController::class, 'store']);
    $routes->get('avaliacoes/(:segment)', [AvaliacoesController::class, 'show']);
    $routes->put('avaliacoes/(:segment)', [AvaliacoesController::class, 'update']);
    $routes->delete('avaliacoes/(:segment)', [AvaliacoesController::class, 'destroy']);
    $routes->get('avaliacoes/(:segment)/editar', [AvaliacoesController::class, 'showParaEditar']);
    $routes->post('avaliacoes/(:segment)/iniciar', [AvaliacoesController::class, 'iniciar']);
    $routes->post('avaliacoes/(:segment)/submeter', [AvaliacoesController::class, 'submeter']);
    $routes->get('avaliacoes/(:segment)/resultado', [AvaliacoesController::class, 'resultado']);

    // Questões — CRUD
    $routes->post('avaliacoes/(:segment)/questoes', [QuestoesController::class, 'store']);
    $routes->put('questoes/(:segment)', [QuestoesController::class, 'update']);
    $routes->delete('questoes/(:segment)', [QuestoesController::class, 'destroy']);

    // Alternativas — CRUD
    $routes->post('questoes/(:segment)/alternativas', [AlternativasController::class, 'store']);
    $routes->put('alternativas/(:segment)', [AlternativasController::class, 'update']);
    $routes->delete('alternativas/(:segment)', [AlternativasController::class, 'destroy']);
});
