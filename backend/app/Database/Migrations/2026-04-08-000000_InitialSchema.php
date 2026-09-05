<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Schema inicial consolidado do Orbi Maker.
 *
 * Este arquivo substitui as ~54 migrations incrementais anteriores (os Create
 * de cada tabela mais dezenas de Add, Make, Remove e Cleanup). Ele representa o
 * estado final do banco já com a nomenclatura da metodologia: uma Jornada contém
 * Missoes (antigas "trilha" e "módulo"). Tabelas: jornadas, missoes,
 * progresso_missoes; colunas jornada_id e missao_id.
 *
 * Gerado a partir do `SHOW CREATE TABLE` do schema em produção de
 * desenvolvimento (2026-09-02), portanto é fiel byte a byte ao que já existia.
 *
 * Para recriar do zero: `php spark migrate:refresh && php spark db:seed MainSeeder`.
 */
class InitialSchema extends Migration
{
    public function up()
    {
        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');

        foreach ($this->statements() as $sql) {
            $this->db->query($sql);
        }

        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }

    public function down()
    {
        $tables = [
            'alternativas', 'area_conhecimento', 'audit_logs', 'avaliacoes', 'banners',
            'bncc_habilidades', 'certificados', 'configuracoes', 'disparo_logs', 'escolas',
            'etapa_ensino', 'eventos', 'feedback', 'inscricoes', 'inscricoes_eventos',
            'materiais', 'missoes', 'noticias', 'notificacoes', 'perfil_formadores',
            'progresso_aulas', 'progresso_missoes', 'questoes', 'respostas_usuarios', 'roles',
            'roles_users', 'tentativas_avaliacoes', 'tipo_escolas', 'jornadas', 'users',
        ];

        $this->db->query('SET FOREIGN_KEY_CHECKS = 0');
        foreach ($tables as $t) {
            $this->db->query("DROP TABLE IF EXISTS `{$t}`");
        }
        $this->db->query('SET FOREIGN_KEY_CHECKS = 1');
    }

    /** @return string[] cada CREATE TABLE como um statement isolado */
    private function statements(): array
    {
        $sql = <<<'SQL'
CREATE TABLE `alternativas` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `questao_id` int(11) unsigned NOT NULL,
  `texto` text NOT NULL,
  `correta` tinyint(1) NOT NULL,
  `ordem_exibicao` int(11) unsigned NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `hash` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hash` (`hash`),
  KEY `alternativas_questao_id_foreign` (`questao_id`),
  CONSTRAINT `alternativas_questao_id_foreign` FOREIGN KEY (`questao_id`) REFERENCES `questoes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `area_conhecimento` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `area` varchar(255) NOT NULL,
  `cor` varchar(50) DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `hash` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hash` (`hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) unsigned DEFAULT NULL,
  `acao` enum('create','update','delete') NOT NULL,
  `entidade` varchar(64) NOT NULL,
  `entidade_id` int(10) unsigned NOT NULL,
  `dados_antes` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`dados_antes`)),
  `dados_depois` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`dados_depois`)),
  `ip` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `hash` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hash` (`hash`),
  KEY `usuario_id_created_at` (`usuario_id`,`created_at`),
  KEY `entidade_entidade_id` (`entidade`,`entidade_id`),
  KEY `created_at` (`created_at`),
  CONSTRAINT `audit_logs_usuario_id_foreign` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `avaliacoes` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `missao_id` int(11) unsigned NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `descricao` text DEFAULT NULL,
  `nota_minima` decimal(5,2) NOT NULL,
  `tentativas_max` int(11) unsigned NOT NULL,
  `tipo` enum('quiz','prova') NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `hash` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hash` (`hash`),
  KEY `avaliacoes_missao_id_foreign` (`missao_id`),
  CONSTRAINT `avaliacoes_missao_id_foreign` FOREIGN KEY (`missao_id`) REFERENCES `missoes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `banners` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `badge` varchar(100) DEFAULT NULL,
  `titulo_linha1` varchar(100) NOT NULL,
  `titulo_destaque` varchar(100) NOT NULL,
  `titulo_linha3` varchar(100) NOT NULL,
  `descricao` text DEFAULT NULL,
  `imagem` varchar(255) DEFAULT NULL,
  `gradient_overlay` varchar(100) NOT NULL DEFAULT 'from-black/95 to-black/35',
  `ctas` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`ctas`)),
  `ordem` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `ativo` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `hash` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hash` (`hash`),
  KEY `ativo_ordem` (`ativo`,`ordem`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `bncc_habilidades` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `codigo` varchar(12) NOT NULL,
  `nivel` varchar(20) NOT NULL,
  `ano` tinyint(2) unsigned DEFAULT NULL,
  `etapa` varchar(60) NOT NULL DEFAULT '',
  `eixo` varchar(60) NOT NULL DEFAULT '',
  `tema` varchar(120) DEFAULT NULL,
  `texto` text NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo` (`codigo`),
  KEY `nivel` (`nivel`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `certificados` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `hash` varchar(20) DEFAULT NULL,
  `tipo` enum('evento','jornada') NOT NULL DEFAULT 'evento',
  `inscricao_evento_id` int(10) unsigned DEFAULT NULL,
  `inscricao_id` int(11) unsigned DEFAULT NULL,
  `usuario_id` int(11) unsigned NOT NULL,
  `evento_id` int(10) unsigned DEFAULT NULL,
  `jornada_id` int(11) unsigned DEFAULT NULL,
  `codigo_certificado` varchar(64) NOT NULL,
  `carga_horaria` smallint(5) unsigned DEFAULT NULL,
  `data_emissao` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `codigo_certificado` (`codigo_certificado`),
  UNIQUE KEY `inscricao_evento_id` (`inscricao_evento_id`),
  UNIQUE KEY `certificados_inscricao_id_unique` (`inscricao_id`),
  UNIQUE KEY `certificados_hash_unique` (`hash`),
  KEY `certificados_usuario_id_foreign` (`usuario_id`),
  KEY `certificados_evento_id_foreign` (`evento_id`),
  KEY `certificados_jornada_id_foreign` (`jornada_id`),
  CONSTRAINT `certificados_evento_id_foreign` FOREIGN KEY (`evento_id`) REFERENCES `eventos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `certificados_inscricao_evento_id_foreign` FOREIGN KEY (`inscricao_evento_id`) REFERENCES `inscricoes_eventos` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `certificados_inscricao_id_foreign` FOREIGN KEY (`inscricao_id`) REFERENCES `inscricoes` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `certificados_jornada_id_foreign` FOREIGN KEY (`jornada_id`) REFERENCES `jornadas` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `certificados_usuario_id_foreign` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `configuracoes` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `chave` varchar(100) NOT NULL,
  `valor` text DEFAULT NULL,
  `sensivel` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `chave` (`chave`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `disparo_logs` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `evento_id` int(11) unsigned NOT NULL,
  `disparado_por` int(11) unsigned NOT NULL,
  `canal` enum('email','whatsapp','ambos') NOT NULL,
  `destinatarios` enum('todos','inscritos') NOT NULL DEFAULT 'todos',
  `total_destinatarios` int(11) unsigned NOT NULL DEFAULT 0,
  `total_enviados` int(11) unsigned NOT NULL DEFAULT 0,
  `total_falhas` int(11) unsigned NOT NULL DEFAULT 0,
  `status` enum('em_andamento','concluido','erro') NOT NULL DEFAULT 'em_andamento',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `disparo_logs_evento_id_foreign` (`evento_id`),
  KEY `disparo_logs_disparado_por_foreign` (`disparado_por`),
  CONSTRAINT `disparo_logs_disparado_por_foreign` FOREIGN KEY (`disparado_por`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `disparo_logs_evento_id_foreign` FOREIGN KEY (`evento_id`) REFERENCES `eventos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `escolas` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `hash` varchar(20) DEFAULT NULL,
  `nome` varchar(255) NOT NULL,
  `escola_code` varchar(50) DEFAULT NULL,
  `inep_code` varchar(50) DEFAULT NULL,
  `tipo_id` int(10) unsigned DEFAULT NULL,
  `etapa_ensino_id` int(11) unsigned DEFAULT NULL,
  `total_estudantes` int(11) unsigned NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `endereco` text DEFAULT NULL,
  `regiao` varchar(100) DEFAULT NULL,
  `telefone` varchar(20) DEFAULT NULL,
  `gestor` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `escola_code` (`escola_code`),
  UNIQUE KEY `inep_code` (`inep_code`),
  UNIQUE KEY `hash` (`hash`),
  KEY `escolas_tipo_id_foreign` (`tipo_id`),
  CONSTRAINT `escolas_tipo_id_foreign` FOREIGN KEY (`tipo_id`) REFERENCES `tipo_escolas` (`id`) ON DELETE SET NULL ON UPDATE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `etapa_ensino` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `etapa` varchar(255) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `hash` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hash` (`hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `eventos` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `titulo` varchar(255) NOT NULL,
  `capa_url` varchar(255) DEFAULT NULL,
  `descricao` text DEFAULT NULL,
  `local` varchar(255) DEFAULT NULL,
  `modalidade` enum('presencial','online','hibrido') NOT NULL DEFAULT 'presencial',
  `data_inicio` datetime DEFAULT NULL,
  `data_fim` datetime DEFAULT NULL,
  `vagas` int(11) unsigned DEFAULT NULL,
  `carga_horaria` smallint(5) unsigned DEFAULT NULL,
  `status` enum('rascunho','publicado') NOT NULL DEFAULT 'rascunho',
  `criado_por` int(11) unsigned NOT NULL,
  `certificado` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `hash` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hash` (`hash`),
  KEY `eventos_criado_por_foreign` (`criado_por`),
  CONSTRAINT `eventos_criado_por_foreign` FOREIGN KEY (`criado_por`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `feedback` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `mensagem` text NOT NULL,
  `nome` varchar(150) DEFAULT NULL,
  `email` varchar(200) DEFAULT NULL,
  `tipo` enum('sugestao','elogio','critica','outro') NOT NULL DEFAULT 'sugestao',
  `aceite_lgpd` tinyint(1) NOT NULL DEFAULT 0,
  `finalidade` varchar(255) NOT NULL DEFAULT 'Melhoria do Orbi Maker',
  `ip_hash` varchar(64) DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tipo` (`tipo`),
  KEY `created_at` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `inscricoes` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) unsigned NOT NULL,
  `jornada_id` int(11) unsigned DEFAULT NULL,
  `evento_id` int(11) unsigned DEFAULT NULL,
  `percentual_conclusao` int(3) unsigned NOT NULL DEFAULT 0,
  `data_inscricao` datetime DEFAULT NULL,
  `ultimo_acesso` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `hash` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hash` (`hash`),
  KEY `inscricoes_usuario_id_foreign` (`usuario_id`),
  KEY `inscricoes_jornada_id_foreign` (`jornada_id`),
  KEY `inscricoes_evento_id_foreign` (`evento_id`),
  CONSTRAINT `inscricoes_evento_id_foreign` FOREIGN KEY (`evento_id`) REFERENCES `eventos` (`id`) ON DELETE CASCADE ON UPDATE SET NULL,
  CONSTRAINT `inscricoes_jornada_id_foreign` FOREIGN KEY (`jornada_id`) REFERENCES `jornadas` (`id`) ON DELETE CASCADE ON UPDATE SET NULL,
  CONSTRAINT `inscricoes_usuario_id_foreign` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `inscricoes_eventos` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `evento_id` int(11) unsigned NOT NULL,
  `usuario_id` int(11) unsigned NOT NULL,
  `data_inscricao` datetime DEFAULT NULL,
  `presente` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `hash` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hash` (`hash`),
  KEY `inscricoes_eventos_evento_id_foreign` (`evento_id`),
  KEY `inscricoes_eventos_usuario_id_foreign` (`usuario_id`),
  CONSTRAINT `inscricoes_eventos_evento_id_foreign` FOREIGN KEY (`evento_id`) REFERENCES `eventos` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `inscricoes_eventos_usuario_id_foreign` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `materiais` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `missao_id` int(11) unsigned NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `descricao` text DEFAULT NULL,
  `tipo` enum('video','texto','arquivo') NOT NULL,
  `url` text DEFAULT NULL,
  `ordem_exibicao` int(11) unsigned NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `hash` varchar(20) DEFAULT NULL,
  `conteudo_html` text DEFAULT NULL,
  `duracao` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hash` (`hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `missoes` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `jornada_id` int(11) unsigned NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `descricao` text DEFAULT NULL,
  `objetivo` text DEFAULT NULL,
  `bncc_codigos` varchar(255) DEFAULT NULL,
  `xp` int(11) unsigned DEFAULT 3,
  `ordem_exibicao` int(11) unsigned NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `hash` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hash` (`hash`),
  KEY `missoes_jornada_id_foreign` (`jornada_id`),
  CONSTRAINT `missoes_jornada_id_foreign` FOREIGN KEY (`jornada_id`) REFERENCES `jornadas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `noticias` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `tipo` enum('Evento','Material novo','Webinar gravado','Aviso','Resultado') NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `descricao` text DEFAULT NULL,
  `corpo` longtext DEFAULT NULL,
  `capa_url` varchar(255) DEFAULT NULL,
  `publicada` tinyint(1) NOT NULL DEFAULT 0,
  `destaque` tinyint(1) NOT NULL DEFAULT 0,
  `data_publicacao` date DEFAULT NULL,
  `criado_por` int(11) unsigned NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `hash` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hash` (`hash`),
  KEY `noticias_criado_por_foreign` (`criado_por`),
  KEY `publicada_data_publicacao` (`publicada`,`data_publicacao`),
  CONSTRAINT `noticias_criado_por_foreign` FOREIGN KEY (`criado_por`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `notificacoes` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) unsigned NOT NULL,
  `tipo` enum('info','alerta','certidicado','evento') NOT NULL,
  `titulo` varchar(255) NOT NULL,
  `mensagem` text NOT NULL,
  `lida` tinyint(1) NOT NULL DEFAULT 0,
  `lida_em` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notificacoes_usuario_id_foreign` (`usuario_id`),
  CONSTRAINT `notificacoes_usuario_id_foreign` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `perfil_formadores` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(10) unsigned NOT NULL,
  `formacao` varchar(255) DEFAULT NULL,
  `instituicao` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `especialidades` text DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `perfil_formadores_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `progresso_aulas` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `inscricao_id` int(11) unsigned NOT NULL,
  `aula_id` int(11) unsigned NOT NULL,
  `concluida` tinyint(1) NOT NULL DEFAULT 0,
  `data_conclusao` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inscricao_id_aula_id` (`inscricao_id`,`aula_id`),
  KEY `progresso_aulas_aula_id_foreign` (`aula_id`),
  CONSTRAINT `progresso_aulas_aula_id_foreign` FOREIGN KEY (`aula_id`) REFERENCES `materiais` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `progresso_aulas_inscricao_id_foreign` FOREIGN KEY (`inscricao_id`) REFERENCES `inscricoes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `progresso_missoes` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `inscricao_id` int(11) unsigned NOT NULL,
  `missao_id` int(11) unsigned NOT NULL,
  `concluido` tinyint(1) NOT NULL DEFAULT 0,
  `data_conclusao` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inscricao_id_missao_id` (`inscricao_id`,`missao_id`),
  KEY `progresso_missoes_missao_id_foreign` (`missao_id`),
  CONSTRAINT `progresso_missoes_inscricao_id_foreign` FOREIGN KEY (`inscricao_id`) REFERENCES `inscricoes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `progresso_missoes_missao_id_foreign` FOREIGN KEY (`missao_id`) REFERENCES `missoes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `questoes` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `avaliacao_id` int(11) unsigned NOT NULL,
  `enunciado` text NOT NULL,
  `tipo` enum('multipla_escolha','verdadeiro_falso') NOT NULL,
  `ordem_exibicao` int(11) unsigned NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `hash` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hash` (`hash`),
  KEY `questoes_avaliacao_id_foreign` (`avaliacao_id`),
  CONSTRAINT `questoes_avaliacao_id_foreign` FOREIGN KEY (`avaliacao_id`) REFERENCES `avaliacoes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `respostas_usuarios` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `usuario_id` int(11) unsigned NOT NULL,
  `questao_id` int(11) unsigned NOT NULL,
  `inscricao_id` int(11) unsigned NOT NULL,
  `tentativa_avaliacao_id` int(11) unsigned DEFAULT NULL,
  `resposta_texto` text DEFAULT NULL,
  `alternativa_id` int(11) unsigned DEFAULT NULL,
  `correta` tinyint(1) DEFAULT NULL,
  `data_hora_resposta` datetime NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `respostas_usuarios_usuario_id_foreign` (`usuario_id`),
  KEY `respostas_usuarios_questao_id_foreign` (`questao_id`),
  KEY `respostas_usuarios_inscricao_id_foreign` (`inscricao_id`),
  KEY `respostas_usuarios_alternativa_id_foreign` (`alternativa_id`),
  KEY `fk_resposta_tentativa` (`tentativa_avaliacao_id`),
  CONSTRAINT `fk_resposta_tentativa` FOREIGN KEY (`tentativa_avaliacao_id`) REFERENCES `tentativas_avaliacoes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `respostas_usuarios_alternativa_id_foreign` FOREIGN KEY (`alternativa_id`) REFERENCES `alternativas` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `respostas_usuarios_inscricao_id_foreign` FOREIGN KEY (`inscricao_id`) REFERENCES `inscricoes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `respostas_usuarios_questao_id_foreign` FOREIGN KEY (`questao_id`) REFERENCES `questoes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `respostas_usuarios_usuario_id_foreign` FOREIGN KEY (`usuario_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `roles` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `acess_level` int(11) unsigned NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `roles_users` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int(11) unsigned NOT NULL,
  `role_id` int(11) unsigned NOT NULL,
  `assigned_by` int(11) unsigned DEFAULT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tentativas_avaliacoes` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `hash` varchar(20) DEFAULT NULL,
  `inscricao_id` int(11) unsigned NOT NULL,
  `avaliacao_id` int(11) unsigned NOT NULL,
  `tentativa_numero` int(11) unsigned NOT NULL,
  `nota_obtida` decimal(5,2) DEFAULT NULL,
  `aprovado` tinyint(1) DEFAULT NULL,
  `data_inicio` datetime NOT NULL,
  `data_fim` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inscricao_id_avaliacao_id_tentativa_numero` (`inscricao_id`,`avaliacao_id`,`tentativa_numero`),
  UNIQUE KEY `tentativas_avaliacoes_hash_unique` (`hash`),
  KEY `tentativas_avaliacoes_avaliacao_id_foreign` (`avaliacao_id`),
  CONSTRAINT `tentativas_avaliacoes_avaliacao_id_foreign` FOREIGN KEY (`avaliacao_id`) REFERENCES `avaliacoes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `tentativas_avaliacoes_inscricao_id_foreign` FOREIGN KEY (`inscricao_id`) REFERENCES `inscricoes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `tipo_escolas` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `tipo` varchar(50) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `hash` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tipo` (`tipo`),
  UNIQUE KEY `hash` (`hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `jornadas` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `titulo` varchar(255) NOT NULL,
  `descricao` text DEFAULT NULL,
  `area_conhecimento_id` int(11) unsigned DEFAULT NULL,
  `etapa_ensino_id` int(11) unsigned DEFAULT NULL,
  `regiao` varchar(40) DEFAULT NULL,
  `nivel` varchar(20) DEFAULT NULL,
  `criado_por` int(11) unsigned NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `hash` varchar(20) DEFAULT NULL,
  `slug` varchar(255) DEFAULT NULL,
  `area_color` varchar(50) DEFAULT NULL,
  `publicada` tinyint(1) DEFAULT 0,
  `restrita` tinyint(1) DEFAULT 0,
  `duracao` varchar(50) DEFAULT NULL,
  `capa_url` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hash` (`hash`),
  UNIQUE KEY `idx_jornadas_slug` (`slug`),
  KEY `jornadas_area_conhecimento_id_foreign` (`area_conhecimento_id`),
  KEY `jornadas_etapa_ensino_id_foreign` (`etapa_ensino_id`),
  KEY `idx_jornadas_regiao` (`regiao`),
  CONSTRAINT `jornadas_area_conhecimento_id_foreign` FOREIGN KEY (`area_conhecimento_id`) REFERENCES `area_conhecimento` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `jornadas_etapa_ensino_id_foreign` FOREIGN KEY (`etapa_ensino_id`) REFERENCES `etapa_ensino` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `users` (
  `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `matricula` varchar(20) DEFAULT NULL,
  `whatsapp` varchar(20) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `status` enum('active','inactive') NOT NULL DEFAULT 'active',
  `xp` int(11) unsigned DEFAULT 0,
  `school_id` int(11) unsigned DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `avatar_preset` varchar(40) DEFAULT NULL,
  `last_login` datetime DEFAULT NULL,
  `recovery_token` int(6) unsigned DEFAULT NULL,
  `recovery_token_expires_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  `hash` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `hash` (`hash`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
SQL;

        $chunks = array_map(static fn (string $s): string => rtrim(trim($s), "; \n\r\t"), explode(";\n\n", $sql));

        return array_values(array_filter($chunks, static fn (string $s): bool => $s !== ''));
    }
}
