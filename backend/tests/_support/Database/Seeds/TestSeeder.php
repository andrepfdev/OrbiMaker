<?php

namespace Tests\Support\Database\Seeds;

use App\Database\Factories\EscolaFactory;
use App\Database\Factories\EventoFactory;
use App\Database\Factories\MaterialFactory;
use App\Database\Factories\MissaoFactory;
use App\Database\Factories\NoticiaFactory;
use App\Database\Factories\JornadaFactory;
use App\Database\Factories\UserFactory;
use CodeIgniter\Database\Seeder;

class TestSeeder extends Seeder
{
    public function run(): void
    {
        $db = \Config\Database::connect();
        $forge = \Config\Database::forge();

        // Criar tabela roles se não existir
        if (! $db->tableExists('roles')) {
            $forge->addField([
                'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'name' => ['type' => 'VARCHAR', 'constraint' => 255],
                'description' => ['type' => 'TEXT', 'null' => true],
                'acess_level' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('roles');
        }

        // Criar tabela users
        if (! $db->tableExists('users')) {
            $forge->addField([
                'id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'name' => ['type' => 'VARCHAR', 'constraint' => 255],
                'email' => ['type' => 'VARCHAR', 'constraint' => 255],
                'password' => ['type' => 'VARCHAR', 'constraint' => 255],
                'matricula' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'whatsapp'  => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'school_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'municipio_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'avatar' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'last_login' => ['type' => 'DATETIME', 'null' => true],
                'recovery_token' => ['type' => 'VARCHAR', 'constraint' => 6, 'null' => true],
                'recovery_token_expires_at' => ['type' => 'DATETIME', 'null' => true],
                'deleted_at' => ['type' => 'DATETIME', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('users');
        }

        // Criar tabela roles_users
        if (! $db->tableExists('roles_users')) {
            $forge->addField([
                'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'role_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'assigned_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('roles_users');
        }

        // Criar tabela escolas
        if (! $db->tableExists('escolas')) {
            $forge->addField([
                'id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'nome' => ['type' => 'VARCHAR', 'constraint' => 255],
                'escola_code' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'inep_code' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'tipo_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'etapa_ensino_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'total_estudantes' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'endereco' => ['type' => 'TEXT', 'null' => true],
                'regiao' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'telefone' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'gestor' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
                'deleted_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('escolas');
        }

        // Criar tabela tipo_escolas
        if (! $db->tableExists('tipo_escolas')) {
            $forge->addField([
                'id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'tipo' => ['type' => 'VARCHAR', 'constraint' => 100],
                'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'deleted_at' => ['type' => 'DATETIME', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('tipo_escolas');
        }

        // Criar tabela area_conhecimento
        if (! $db->tableExists('area_conhecimento')) {
            $forge->addField([
                'id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'area' => ['type' => 'VARCHAR', 'constraint' => 100],
                'cor' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'deleted_at' => ['type' => 'DATETIME', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('area_conhecimento');
        }

        // Criar tabela etapa_ensino
        if (! $db->tableExists('etapa_ensino')) {
            $forge->addField([
                'id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash'  => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'etapa' => ['type' => 'VARCHAR', 'constraint' => 100],
                'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'deleted_at' => ['type' => 'DATETIME', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('etapa_ensino');
        }

        // Recriar tabelas de jornadas e avaliações (garante schema correto em toda execução)
        $forge->dropTable('respostas_usuarios', true);
        $forge->dropTable('tentativas_avaliacoes', true);
        $forge->dropTable('alternativas', true);
        $forge->dropTable('questoes', true);
        $forge->dropTable('avaliacoes', true);
        $forge->dropTable('progresso_aulas', true);
        $forge->dropTable('progresso_missoes', true);
        $forge->dropTable('inscricoes', true);
        $forge->dropTable('materiais', true);
        $forge->dropTable('missoes', true);
        $forge->dropTable('jornadas', true);

        // Criar tabela jornadas
        if (! $db->tableExists('jornadas')) {
            $forge->addField([
                'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash'                 => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'titulo'               => ['type' => 'VARCHAR', 'constraint' => 255],
                'descricao'            => ['type' => 'TEXT', 'null' => true],
                'area_conhecimento_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'etapa_ensino_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'status'               => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'ativo'],
                'criado_por'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'slug'                 => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'area_color'           => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'publicada'            => ['type' => 'BOOLEAN', 'default' => false],
                'restrita'             => ['type' => 'BOOLEAN', 'default' => false],
                'duracao'              => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'capa_url'             => ['type' => 'TEXT', 'null' => true],
                'created_at'           => ['type' => 'DATETIME', 'null' => true],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('jornadas');
        }

        // Criar tabela missoes
        if (! $db->tableExists('missoes')) {
            $forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash'           => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'jornada_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'titulo'         => ['type' => 'VARCHAR', 'constraint' => 255],
                'descricao'      => ['type' => 'TEXT', 'null' => true],
                'ordem_exibicao' => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
                'status'         => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'ativo'],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('missoes');
        }

        // Criar tabela materiais
        if (! $db->tableExists('materiais')) {
            $forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash'           => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'missao_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'titulo'         => ['type' => 'VARCHAR', 'constraint' => 255],
                'descricao'      => ['type' => 'TEXT', 'null' => true],
                'tipo'           => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'video'],
                'url'            => ['type' => 'TEXT', 'null' => true],
                'ordem_exibicao' => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
                'conteudo_html'  => ['type' => 'TEXT', 'null' => true],
                'duracao'        => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('materiais');
        }

        // Criar tabela inscricoes
        if (! $db->tableExists('inscricoes')) {
            $forge->addField([
                'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash'                 => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'usuario_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'jornada_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'evento_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'percentual_conclusao' => ['type' => 'DECIMAL', 'constraint' => '5,2', 'default' => 0],
                'data_inscricao'       => ['type' => 'DATETIME', 'null' => true],
                'ultimo_acesso'        => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'           => ['type' => 'DATETIME', 'null' => true],
                'created_at'           => ['type' => 'DATETIME', 'null' => true],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('inscricoes');
        }

        // Criar tabela progresso_missoes
        if (! $db->tableExists('progresso_missoes')) {
            $forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'inscricao_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'missao_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'concluido'      => ['type' => 'BOOLEAN', 'default' => false],
                'data_conclusao' => ['type' => 'DATETIME', 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('progresso_missoes');
        }

        // Criar tabela progresso_aulas
        if (! $db->tableExists('progresso_aulas')) {
            $forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'inscricao_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'aula_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'concluida'      => ['type' => 'BOOLEAN', 'default' => false],
                'data_conclusao' => ['type' => 'DATETIME', 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('progresso_aulas');
        }

        // Criar tabela avaliacoes
        if (! $db->tableExists('avaliacoes')) {
            $forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash'           => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'missao_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'titulo'         => ['type' => 'VARCHAR', 'constraint' => 255],
                'descricao'      => ['type' => 'TEXT', 'null' => true],
                'nota_minima'    => ['type' => 'DECIMAL', 'constraint' => '5,2'],
                'tentativas_max' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'tipo'           => ['type' => 'ENUM', 'constraint' => ['quiz', 'prova']],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('avaliacoes');
        }

        // Criar tabela questoes
        if (! $db->tableExists('questoes')) {
            $forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash'           => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'avaliacao_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'enunciado'      => ['type' => 'TEXT'],
                'tipo'           => ['type' => 'ENUM', 'constraint' => ['multipla_escolha', 'verdadeiro_falso']],
                'opcoes'         => ['type' => 'TEXT', 'null' => true],
                'resposta_correta' => ['type' => 'TEXT', 'null' => true],
                'ordem_exibicao' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('questoes');
        }

        // Criar tabela alternativas
        if (! $db->tableExists('alternativas')) {
            $forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash'           => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'questao_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'texto'          => ['type' => 'TEXT'],
                'correta'        => ['type' => 'BOOLEAN'],
                'ordem_exibicao' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('alternativas');
        }

        // Criar tabela tentativas_avaliacoes
        if (! $db->tableExists('tentativas_avaliacoes')) {
            $forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash'             => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'inscricao_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'avaliacao_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'tentativa_numero' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'nota_obtida'      => ['type' => 'DECIMAL', 'constraint' => '5,2', 'null' => true],
                'aprovado'         => ['type' => 'BOOLEAN', 'null' => true],
                'data_inicio'      => ['type' => 'DATETIME'],
                'data_fim'         => ['type' => 'DATETIME', 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('tentativas_avaliacoes');
        }

        // Criar tabela respostas_usuarios
        if (! $db->tableExists('respostas_usuarios')) {
            $forge->addField([
                'id'                     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'usuario_id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'questao_id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'inscricao_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'tentativa_avaliacao_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'resposta_texto'         => ['type' => 'TEXT'],
                'alternativa_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'correta'                => ['type' => 'BOOLEAN', 'null' => true],
                'data_hora_resposta'     => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'             => ['type' => 'DATETIME', 'null' => true],
                'created_at'             => ['type' => 'DATETIME', 'null' => true],
                'updated_at'             => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('respostas_usuarios');
        }

        // Criar tabela banners
        if (! $db->tableExists('banners')) {
            $forge->addField([
                'id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'badge' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'titulo_linha1' => ['type' => 'VARCHAR', 'constraint' => 100],
                'titulo_destaque' => ['type' => 'VARCHAR', 'constraint' => 100],
                'titulo_linha3' => ['type' => 'VARCHAR', 'constraint' => 100],
                'descricao' => ['type' => 'TEXT', 'null' => true],
                'imagem' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'gradient_overlay' => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'from-black/95 to-black/35'],
                'ctas' => ['type' => 'TEXT', 'null' => true],
                'ordem' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'ativo' => ['type' => 'BOOLEAN', 'default' => true],
                'deleted_at' => ['type' => 'DATETIME', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('banners');
        }

        // Criar tabela noticias
        if (! $db->tableExists('noticias')) {
            $forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash'             => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'tipo'             => ['type' => 'ENUM', 'constraint' => ['Evento', 'Material novo', 'Webinar gravado', 'Aviso', 'Resultado']],
                'titulo'           => ['type' => 'VARCHAR', 'constraint' => 255],
                'descricao'        => ['type' => 'TEXT', 'null' => true],
                'corpo'            => ['type' => 'LONGTEXT', 'null' => true],
                'capa_url'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'publicada'        => ['type' => 'BOOLEAN', 'default' => false],
                'destaque'         => ['type' => 'BOOLEAN', 'default' => false],
                'data_publicacao'  => ['type' => 'DATE', 'null' => true],
                'criado_por'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'deleted_at'       => ['type' => 'DATETIME', 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('noticias');
        }

        // Criar tabela perfil_formadores
        if (! $db->tableExists('perfil_formadores')) {
            $forge->addField([
                'id'             => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
                'user_id'        => ['type' => 'INT', 'unsigned' => true],
                'formacao'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'instituicao'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'bio'            => ['type' => 'TEXT',    'null' => true],
                'especialidades' => ['type' => 'TEXT',    'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('perfil_formadores');
        }

        // Criar tabela audit_logs
        if (! $db->tableExists('audit_logs')) {
            $forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'usuario_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'acao' => ['type' => 'VARCHAR', 'constraint' => 20],
                'entidade' => ['type' => 'VARCHAR', 'constraint' => 100],
                'entidade_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'dados_antes' => ['type' => 'TEXT', 'null' => true],
                'dados_depois' => ['type' => 'TEXT', 'null' => true],
                'ip' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'user_agent' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('audit_logs');
        }

        // Criar tabela eventos
        $forge->dropTable('inscricoes_eventos', true);
        $forge->dropTable('eventos', true);

        if (! $db->tableExists('eventos')) {
            $forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash'          => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'titulo'        => ['type' => 'VARCHAR', 'constraint' => 255],
                'capa_url'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'descricao'     => ['type' => 'TEXT', 'null' => true],
                'local'         => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'modalidade'    => ['type' => 'ENUM', 'constraint' => ['presencial', 'online', 'hibrido'], 'default' => 'presencial'],
                'data_inicio'   => ['type' => 'DATETIME', 'null' => true],
                'data_fim'      => ['type' => 'DATETIME', 'null' => true],
                'vagas'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'carga_horaria' => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'null' => true],
                'status'        => ['type' => 'ENUM', 'constraint' => ['rascunho', 'publicado'], 'default' => 'rascunho'],
                'criado_por'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'certificado'   => ['type' => 'BOOLEAN', 'default' => false],
                'deleted_at'    => ['type' => 'DATETIME', 'null' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('eventos');
        }

        // Criar tabela inscricoes_eventos
        if (! $db->tableExists('inscricoes_eventos')) {
            $forge->addField([
                'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash'           => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'evento_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'usuario_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'data_inscricao' => ['type' => 'DATETIME', 'null' => true],
                'presente'       => ['type' => 'BOOLEAN', 'default' => false],
                'deleted_at'     => ['type' => 'DATETIME', 'null' => true],
                'created_at'     => ['type' => 'DATETIME', 'null' => true],
                'updated_at'     => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('inscricoes_eventos');
        }

        // Criar tabela configuracoes (chave-valor com flag de sensível)
        if (! $db->tableExists('configuracoes')) {
            $forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'chave'      => ['type' => 'VARCHAR', 'constraint' => 100],
                'valor'      => ['type' => 'TEXT', 'null' => true],
                'sensivel'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addUniqueKey('chave');
            $forge->createTable('configuracoes');
        }

        // Criar tabela municipios (tenant do multi-tenancy)
        if (! $db->tableExists('municipios')) {
            $forge->addField([
                'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'hash'       => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'nome'       => ['type' => 'VARCHAR', 'constraint' => 160],
                'uf'         => ['type' => 'VARCHAR', 'constraint' => 2],
                'secretaria' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
                'status'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'deleted_at' => ['type' => 'DATETIME', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('municipios');
        }

        // Garantir coluna municipio_id em users para bancos de teste criados antes do multi-tenancy
        // (já vem no CREATE acima; o try/catch cobre cache de metadados desatualizado no mesmo processo)
        if ($db->tableExists('users') && ! $db->fieldExists('municipio_id', 'users')) {
            try {
                $forge->addColumn('users', [
                    'municipio_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                ]);
            } catch (\Throwable $e) {
                // coluna já existe — segue o jogo
            }
        }

        // Garantir coluna whatsapp em users (pode faltar em bancos de teste criados antes da migration)
        if ($db->tableExists('users') && ! $db->fieldExists('whatsapp', 'users')) {
            $forge->addColumn('users', [
                'whatsapp' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'after' => 'matricula'],
            ]);
        }

        // Garantir coluna deleted_at em escolas (pode faltar em bancos de teste criados antes do soft delete)
        if ($db->tableExists('escolas') && ! $db->fieldExists('deleted_at', 'escolas')) {
            $forge->addColumn('escolas', [
                'deleted_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
        }

        // Garantir coluna etapa_ensino_id em escolas (pode faltar em bancos de teste criados antes desta feature)
        if ($db->tableExists('escolas') && ! $db->fieldExists('etapa_ensino_id', 'escolas')) {
            $forge->addColumn('escolas', [
                'etapa_ensino_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'tipo_id'],
            ]);
        }

        // Garantir coluna hash em tabelas que não são recriadas a cada execução
        foreach (['users', 'escolas', 'tipo_escolas', 'area_conhecimento', 'etapa_ensino', 'banners', 'noticias', 'audit_logs'] as $tabela) {
            if ($db->tableExists($tabela) && ! $db->fieldExists('hash', $tabela)) {
                $forge->addColumn($tabela, [
                    'hash' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'after' => 'id'],
                ]);
            }
        }

        // Criar tabela disparo_logs (log de disparos de notificações de eventos)
        if (! $db->tableExists('disparo_logs')) {
            $forge->addField([
                'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'evento_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'disparado_por'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'canal'               => ['type' => 'ENUM', 'constraint' => ['email', 'whatsapp', 'ambos']],
                'destinatarios'       => ['type' => 'ENUM', 'constraint' => ['todos', 'inscritos']],
                'total_destinatarios' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'total_enviados'      => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'total_falhas'        => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
                'status'              => ['type' => 'ENUM', 'constraint' => ['em_andamento', 'concluido', 'erro'], 'default' => 'em_andamento'],
                'created_at'          => ['type' => 'DATETIME', 'null' => true],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('disparo_logs');
        }

        if (! $db->tableExists('feedback')) {
            $forge->addField([
                'id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'mensagem'    => ['type' => 'TEXT', 'null' => false],
                'nome'        => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'email'       => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true],
                'tipo'        => ['type' => 'ENUM', 'constraint' => ['sugestao', 'elogio', 'critica', 'outro'], 'null' => false, 'default' => 'sugestao'],
                'aceite_lgpd' => ['type' => 'TINYINT', 'constraint' => 1, 'null' => false, 'default' => 0],
                'finalidade'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => false, 'default' => 'Melhoria do AVA SEMED'],
                'ip_hash'     => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
                'created_at'  => ['type' => 'DATETIME', 'null' => true],
                'updated_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->createTable('feedback');
        }

        // Criar tabela certificados
        $forge->dropTable('certificados', true);
        if (! $db->tableExists('certificados')) {
            $forge->addField([
                'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'tipo'                => ['type' => 'ENUM', 'constraint' => ['evento', 'jornada'], 'default' => 'evento'],
                'inscricao_evento_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'inscricao_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'usuario_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'evento_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'jornada_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'hash'                => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
                'codigo_certificado'  => ['type' => 'VARCHAR', 'constraint' => 64],
                'carga_horaria'       => ['type' => 'SMALLINT', 'unsigned' => true, 'null' => true],
                'data_emissao'        => ['type' => 'DATETIME', 'null' => true],
                'deleted_at'          => ['type' => 'DATETIME', 'null' => true],
                'created_at'          => ['type' => 'DATETIME', 'null' => true],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $forge->addKey('id', true);
            $forge->addUniqueKey('codigo_certificado');
            $forge->createTable('certificados');
        }

        // Limpar dados de execuções anteriores (ordem inversa de dependência)
        // Usa prefixTable para compatibilidade com a config de testes (DBPrefix = 'db_')
        $tabelas = [
            'certificados',
            'feedback', 'disparo_logs', 'audit_logs', 'respostas_usuarios', 'tentativas_avaliacoes', 'alternativas', 'questoes', 'avaliacoes',
            'progresso_aulas', 'progresso_missoes', 'inscricoes', 'materiais', 'missoes', 'jornadas',
            'inscricoes_eventos', 'eventos', 'noticias', 'configuracoes',
            'perfil_formadores', 'roles_users', 'users', 'escolas', 'tipo_escolas', 'area_conhecimento', 'etapa_ensino', 'banners', 'roles',
            'municipios',
        ];
        foreach ($tabelas as $tabela) {
            if ($db->tableExists($tabela)) {
                $db->query('DELETE FROM ' . $db->prefixTable($tabela));
            }
        }

        $db->table('municipios')->insertBatch([
            ['id' => 1, 'hash' => 'municipio_hash_1', 'nome' => 'Grajaú', 'uf' => 'MA', 'status' => 'active'],
            ['id' => 2, 'hash' => 'municipio_hash_2', 'nome' => 'Município Inativo', 'uf' => 'MA', 'status' => 'inactive'],
        ]);

        // Inserir dados iniciais
        $db->table('roles')->insertBatch([
            ['id' => 1, 'name' => 'admin', 'description' => 'Administrador do sistema', 'acess_level' => 100],
            ['id' => 2, 'name' => 'professor', 'description' => 'Professor', 'acess_level' => 10],
            ['id' => 3, 'name' => 'gestor', 'description' => 'Gestor escolar', 'acess_level' => 50],
            ['id' => 4, 'name' => 'formador', 'description' => 'Formador', 'acess_level' => 30],
        ]);

        $userFactory = new UserFactory();

        $db->table('users')->insertBatch([
            $userFactory->raw([
                'id'         => 1,
                'hash'       => 'admin_hash_1',
                'name'       => 'Admin Teste',
                'email'      => 'admin@semed.gov.br',
                'password'   => '12345678',
                'status'     => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]),
            $userFactory->raw([
                'id'         => 2,
                'hash'       => 'professor_hash_2',
                'name'       => 'Professor Teste',
                'email'      => 'professor@semed.gov.br',
                'password'   => '12345678',
                'status'     => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]),
            $userFactory->raw([
                'id'         => 3,
                'hash'       => 'formador_hash_3',
                'name'       => 'Formador Teste',
                'email'      => 'formador@semed.gov.br',
                'password'   => '12345678',
                'status'     => 'active',
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ]),
        ]);

        $db->table('roles_users')->insertBatch([
            ['user_id' => 1, 'role_id' => 1, 'assigned_by' => 1, 'status' => 'active'],
            ['user_id' => 2, 'role_id' => 2, 'assigned_by' => 1, 'status' => 'active'],
            ['user_id' => 3, 'role_id' => 4, 'assigned_by' => 1, 'status' => 'active'],
        ]);

        $db->table('perfil_formadores')->insert([
            'user_id'        => 3,
            'formacao'       => 'Mestrado em Ciências da Educação',
            'instituicao'    => 'Universidade Federal do Maranhão',
            'bio'            => 'Formador especializado em metodologias ativas.',
            'especialidades' => json_encode(['Pedagogia', 'Didática']),
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);

        $db->table('tipo_escolas')->insertBatch([
            ['id' => 1, 'hash' => 'tipo_hash_1', 'tipo' => 'Escola Municipal', 'status' => 'active'],
            ['id' => 2, 'hash' => 'tipo_hash_2', 'tipo' => 'Centro de Educação Infantil', 'status' => 'active'],
            ['id' => 3, 'hash' => 'tipo_hash_3', 'tipo' => 'Escola de Tempo Integral', 'status' => 'active'],
        ]);

        $escolaFactory = new EscolaFactory();

        $db->table('escolas')->insertBatch([
            $escolaFactory->raw([
                'id'               => 1,
                'hash'             => 'escola_hash_1',
                'nome'             => 'Escola Municipal Teste 1',
                'escola_code'      => 'ESC001',
                'inep_code'        => '12345678',
                'tipo_id'          => 1,
                'etapa_ensino_id'  => 2,
                'total_estudantes' => 500,
                'status'           => 'active',
                'endereco'         => 'Rua Teste, 123',
                'regiao'           => 'Centro',
                'telefone'         => '(11) 1234-5678',
                'gestor'           => 'João Silva',
            ]),
            $escolaFactory->raw([
                'id'               => 2,
                'hash'             => 'escola_hash_2',
                'nome'             => 'Centro de Educação Infantil Teste',
                'escola_code'      => 'CEI001',
                'inep_code'        => '87654321',
                'tipo_id'          => 2,
                'etapa_ensino_id'  => 1,
                'total_estudantes' => 200,
                'status'           => 'active',
                'endereco'         => 'Avenida Teste, 456',
                'regiao'           => 'Norte',
                'telefone'         => '(11) 8765-4321',
                'gestor'           => 'Maria Santos',
            ]),
        ]);

        $db->table('area_conhecimento')->insertBatch([
            ['id' => 1, 'hash' => 'area_hash_1', 'area' => 'Linguagens', 'status' => 'active'],
            ['id' => 2, 'hash' => 'area_hash_2', 'area' => 'Matemática', 'status' => 'active'],
            ['id' => 3, 'hash' => 'area_hash_3', 'area' => 'Ciências da Natureza', 'status' => 'active'],
        ]);

        $db->table('etapa_ensino')->insertBatch([
            ['id' => 1, 'hash' => 'etapa_hash_1', 'etapa' => 'Educação Infantil', 'status' => 'active'],
            ['id' => 2, 'hash' => 'etapa_hash_2', 'etapa' => 'Ensino Fundamental', 'status' => 'active'],
            ['id' => 3, 'hash' => 'etapa_hash_3', 'etapa' => 'Ensino Médio', 'status' => 'active'],
        ]);

        $agora = date('Y-m-d H:i:s');
        $db->table('configuracoes')->insertBatch([
            ['chave' => 'municipio_nome',        'valor' => 'Grajaú', 'sensivel' => 0, 'created_at' => $agora, 'updated_at' => $agora],
            ['chave' => 'municipio_uf',          'valor' => 'MA',     'sensivel' => 0, 'created_at' => $agora, 'updated_at' => $agora],
            ['chave' => 'smtp_host',             'valor' => '',       'sensivel' => 0, 'created_at' => $agora, 'updated_at' => $agora],
            ['chave' => 'smtp_porta',            'valor' => '587',    'sensivel' => 0, 'created_at' => $agora, 'updated_at' => $agora],
            ['chave' => 'smtp_usuario',          'valor' => '',       'sensivel' => 0, 'created_at' => $agora, 'updated_at' => $agora],
            ['chave' => 'smtp_senha',            'valor' => '',       'sensivel' => 1, 'created_at' => $agora, 'updated_at' => $agora],
            ['chave' => 'smtp_de_nome',          'valor' => '',       'sensivel' => 0, 'created_at' => $agora, 'updated_at' => $agora],
            ['chave' => 'smtp_de_email',         'valor' => '',       'sensivel' => 0, 'created_at' => $agora, 'updated_at' => $agora],
            ['chave' => 'smtp_criptografia',     'valor' => 'tls',    'sensivel' => 0, 'created_at' => $agora, 'updated_at' => $agora],
            ['chave' => 'whatsapp_api_url',      'valor' => '',       'sensivel' => 0, 'created_at' => $agora, 'updated_at' => $agora],
            ['chave' => 'whatsapp_api_key',      'valor' => '',       'sensivel' => 1, 'created_at' => $agora, 'updated_at' => $agora],
            ['chave' => 'whatsapp_admin_token',  'valor' => '',       'sensivel' => 1, 'created_at' => $agora, 'updated_at' => $agora],
            ['chave' => 'whatsapp_instancia_id', 'valor' => '',       'sensivel' => 0, 'created_at' => $agora, 'updated_at' => $agora],
        ]);

        $jornadaFactory = new JornadaFactory();

        $db->table('jornadas')->insertBatch([
            $jornadaFactory->raw([
                'id'                   => 1,
                'hash'                 => 'jornada_hash_1',
                'titulo'               => 'Jornada de Teste',
                'descricao'            => 'Descrição da jornada de teste',
                'area_conhecimento_id' => 1,
                'etapa_ensino_id'      => 1,
                'status'               => 'ativo',
                'criado_por'           => 1,
                'slug'                 => 'jornada-de-teste',
                'area_color'           => 'blue',
                'publicada'            => true,
                'restrita'             => false,
                'duracao'              => '2h',
                'created_at'           => date('Y-m-d H:i:s'),
                'updated_at'           => date('Y-m-d H:i:s'),
            ]),
        ]);

        $missaoFactory = new MissaoFactory();

        $db->table('missoes')->insertBatch([
            $missaoFactory->raw([
                'id'             => 1,
                'hash'           => 'missao_hash_1',
                'jornada_id'      => 1,
                'titulo'         => 'Missão 1 — Introdução',
                'descricao'      => 'Primeira missão da jornada de teste',
                'ordem_exibicao' => 1,
                'status'         => 'ativo',
                'created_at'     => date('Y-m-d H:i:s'),
                'updated_at'     => date('Y-m-d H:i:s'),
            ]),
        ]);

        $materialFactory = new MaterialFactory();

        $db->table('materiais')->insertBatch([
            $materialFactory->raw([
                'id'             => 1,
                'hash'           => 'material_hash_1',
                'missao_id'      => 1,
                'titulo'         => 'Aula 1 — Conceitos iniciais',
                'descricao'      => 'Primeira aula da missão',
                'tipo'           => 'video',
                'url'            => 'https://www.youtube.com/watch?v=example',
                'ordem_exibicao' => 1,
                'duracao'        => '15 min',
                'created_at'     => date('Y-m-d H:i:s'),
                'updated_at'     => date('Y-m-d H:i:s'),
            ]),
        ]);

        $eventoFactory = new EventoFactory();

        $db->table('eventos')->insertBatch([
            $eventoFactory->raw([
                'id'            => 1,
                'hash'          => 'evento_hash_1',
                'titulo'        => 'Seminário de Formação Continuada',
                'descricao'     => 'Evento de formação para professores da rede.',
                'local'         => 'Auditório Central da SEMED',
                'modalidade'    => 'presencial',
                'data_inicio'   => date('Y-m-d H:i:s', strtotime('+30 days')),
                'data_fim'      => date('Y-m-d H:i:s', strtotime('+30 days +8 hours')),
                'vagas'         => 50,
                'carga_horaria' => 8,
                'status'        => 'publicado',
                'criado_por'    => 1,
                'certificado'   => true,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]),
            $eventoFactory->raw([
                'id'            => 2,
                'hash'          => 'evento_hash_2',
                'titulo'        => 'Workshop de Metodologias Ativas',
                'descricao'     => 'Rascunho de evento ainda não publicado.',
                'local'         => null,
                'modalidade'    => 'online',
                'data_inicio'   => date('Y-m-d H:i:s', strtotime('+60 days')),
                'data_fim'      => date('Y-m-d H:i:s', strtotime('+60 days +4 hours')),
                'vagas'         => 1,
                'carga_horaria' => 4,
                'status'        => 'rascunho',
                'criado_por'    => 1,
                'certificado'   => false,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]),
            $eventoFactory->raw([
                'id'            => 3,
                'hash'          => 'evento_hash_3',
                'titulo'        => 'Oficina de Avaliação Formativa',
                'descricao'     => 'Evento exclusivo para testes de certificado.',
                'local'         => 'Sala de Formação SEMED',
                'modalidade'    => 'presencial',
                'data_inicio'   => date('Y-m-d H:i:s', strtotime('+45 days')),
                'data_fim'      => date('Y-m-d H:i:s', strtotime('+45 days +8 hours')),
                'vagas'         => 100,
                'carga_horaria' => 8,
                'status'        => 'rascunho',
                'criado_por'    => 1,
                'certificado'   => true,
                'created_at'    => date('Y-m-d H:i:s'),
                'updated_at'    => date('Y-m-d H:i:s'),
            ]),
        ]);

        $db->table('inscricoes')->insertBatch([
            [
                'id'                   => 1,
                'hash'                 => 'inscricao_hash1',
                'jornada_id'            => 1,
                'usuario_id'           => 3,
                'percentual_conclusao' => 100,
                'created_at'           => date('Y-m-d H:i:s'),
                'updated_at'           => date('Y-m-d H:i:s'),
            ],
        ]);

        $db->table('inscricoes_eventos')->insertBatch([
            [
                'id'         => 1,
                'hash'       => 'insc_evt_hash_1',
                'evento_id'  => 3,
                'usuario_id' => 3,
                'presente'   => true,
                'created_at' => date('Y-m-d H:i:s'),
                'updated_at' => date('Y-m-d H:i:s'),
            ],
        ]);

        $db->table('certificados')->insertBatch([
            [
                'id'                  => 1,
                'hash'                => 'cert_hash_1',
                'tipo'                => 'evento',
                'inscricao_evento_id' => 1,
                'inscricao_id'        => null,
                'usuario_id'          => 3,
                'evento_id'           => 3,
                'jornada_id'           => null,
                'codigo_certificado'  => 'abc123testcertificadocodigoexistente00',
                'carga_horaria'       => 8,
                'data_emissao'        => date('Y-m-d H:i:s'),
                'created_at'          => date('Y-m-d H:i:s'),
                'updated_at'          => date('Y-m-d H:i:s'),
            ],
            [
                'id'                  => 2,
                'hash'                => 'cert_hash_2',
                'tipo'                => 'jornada',
                'inscricao_evento_id' => null,
                'inscricao_id'        => 1,
                'usuario_id'          => 3,
                'evento_id'           => null,
                'jornada_id'           => 1,
                'codigo_certificado'  => 'def456testcertificadojornadaexistente00',
                'carga_horaria'       => 2,
                'data_emissao'        => date('Y-m-d H:i:s'),
                'created_at'          => date('Y-m-d H:i:s'),
                'updated_at'          => date('Y-m-d H:i:s'),
            ],
        ]);

        $noticiaFactory = new NoticiaFactory();

        $db->table('noticias')->insertBatch([
            $noticiaFactory->raw([
                'id'              => 1,
                'hash'            => 'noticia_hash_1',
                'tipo'            => 'Evento',
                'titulo'          => 'Semana de Formação Integral',
                'descricao'       => 'Três dias de formação presencial e online com especialistas.',
                'corpo'           => '<p>Conteúdo completo do evento de formação.</p>',
                'capa_url'        => null,
                'publicada'       => true,
                'destaque'        => true,
                'data_publicacao' => date('Y-m-d', strtotime('-5 days')),
                'criado_por'      => 1,
                'created_at'      => date('Y-m-d H:i:s'),
                'updated_at'      => date('Y-m-d H:i:s'),
            ]),
            $noticiaFactory->raw([
                'id'              => 2,
                'hash'            => 'noticia_hash_2',
                'tipo'            => 'Material novo',
                'titulo'          => 'Caderno de Atividades BNCC',
                'descricao'       => 'Nova edição do caderno com atividades alinhadas à BNCC.',
                'corpo'           => '<p>Conteúdo do caderno de atividades.</p>',
                'capa_url'        => null,
                'publicada'       => true,
                'destaque'        => false,
                'data_publicacao' => date('Y-m-d', strtotime('-10 days')),
                'criado_por'      => 1,
                'created_at'      => date('Y-m-d H:i:s'),
                'updated_at'      => date('Y-m-d H:i:s'),
            ]),
            $noticiaFactory->raw([
                'id'              => 3,
                'hash'            => 'noticia_hash_3',
                'tipo'            => 'Aviso',
                'titulo'          => 'Rascunho: Aviso em preparação',
                'descricao'       => 'Este aviso ainda não foi publicado.',
                'corpo'           => null,
                'capa_url'        => null,
                'publicada'       => false,
                'destaque'        => false,
                'data_publicacao' => null,
                'criado_por'      => 1,
                'created_at'      => date('Y-m-d H:i:s'),
                'updated_at'      => date('Y-m-d H:i:s'),
            ]),
        ]);

        $db->table('audit_logs')->insertBatch([
            [
                'id'          => 1,
                'hash'        => 'audit_hash_1',
                'usuario_id'  => 1,
                'acao'        => 'create',
                'entidade'    => 'users',
                'entidade_id' => 1,
                'dados_antes' => null,
                'dados_depois' => '{"name":"Admin Teste"}',
                'ip'          => '127.0.0.1',
                'created_at'  => date('Y-m-d H:i:s'),
            ],
        ]);
    }
}
