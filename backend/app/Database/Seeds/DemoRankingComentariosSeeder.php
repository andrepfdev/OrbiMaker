<?php

namespace App\Database\Seeds;

use App\Models\ComentarioAulaModel;
use App\Models\EscolaModel;
use App\Models\MunicipioModel;
use App\Models\UserModel;
use CodeIgniter\Database\Seeder;

/**
 * Dados fake para testar o Ranking e os Comentários das aulas:
 *
 *  - Municípios Grajaú (já existe), Sítio Novo e Montes Altos, com uma
 *    escola e um professor cada.
 *  - ~8 alunos por município, com ano/série e XP variados.
 *  - Comentários de alunos em várias aulas + respostas dos professores.
 *
 * Idempotente (checa por e-mail). Não roda em produção.
 * Limpeza:  DELETE FROM users WHERE email LIKE '%@demo.orbimaker.com.br';
 *           (as notificações/comentários caem em cascata pelas FKs)
 */
class DemoRankingComentariosSeeder extends Seeder
{
    private const SENHA = 'OrbiMaker@2026';

    /** município => [escola, [nomes de alunos]] */
    private const MUNICIPIOS = [
        'Grajaú' => [
            'escola' => 'EMEF Orbis',
            'prof'   => 'professor@orbimaker.com.br',
            'alunos' => ['Lívia Castro', 'Enzo Martins', 'Sophia Alves', 'Gabriel Rocha', 'Manuela Dias', 'Heitor Campos', 'Isadora Melo', 'Bernardo Pires'],
        ],
        'Sítio Novo' => [
            'escola' => 'EM Sítio Novo Central',
            'prof'   => 'prof.sitionovo@demo.orbimaker.com.br',
            'alunos' => ['Alice Fernandes', 'Miguel Barros', 'Helena Cardoso', 'Davi Nogueira', 'Laura Teixeira', 'Théo Ramos', 'Cecília Lopes', 'Pedro Henrique Sá'],
        ],
        'Montes Altos' => [
            'escola' => 'EM Montes Altos',
            'prof'   => 'prof.montesaltos@demo.orbimaker.com.br',
            'alunos' => ['Valentina Cunha', 'Lorenzo Farias', 'Maria Clara Reis', 'Arthur Moreira', 'Beatriz Antunes', 'Nicolas Vieira', 'Antonella Braga', 'Rafael Queiroz'],
        ],
    ];

    private const ANOS = ['ef5', 'ef6', 'ef6', 'ef7', 'ef7', 'ef8', 'ef9', 'em1'];

    private const COMENTARIOS = [
        'Não entendi bem a parte do circuito em série. Alguém pode explicar de novo?',
        'Consegui montar o LED, mas ele acende bem fraco. É normal?',
        'Essa missão foi a mais legal até agora! 🚀',
        'Qual a diferença entre resistor de 220Ω e de 1kΩ nesse projeto?',
        'Meu Arduino não aparece na porta COM, o que eu faço?',
        'Fiquei com dúvida no código do loop, ele repete pra sempre?',
        'Deu certo aqui! Só demorei pra achar o fio terra.',
        'Professor, dá pra usar essa ideia na feira de ciências da escola?',
        'A explicação do vídeo ajudou muito, obrigada!',
        'Travei na hora de subir o sketch, aparece um erro de compilação.',
        'Por que o LED queima se ligar direto sem resistor?',
        'Achei difícil, mas revi a aula 2 e entendi.',
    ];

    private const RESPOSTAS = [
        'Boa pergunta! Em série a corrente é a mesma em todos os componentes. Traz sua montagem amanhã que a gente revisa junto.',
        'Isso costuma ser o resistor muito alto ou o LED invertido. Tenta inverter as perninhas do LED.',
        'Que ótimo ver seu empenho! Continua assim. 👏',
        'O de 220Ω deixa passar mais corrente, então o LED acende mais forte. Para começar, use o de 220Ω.',
        'Verifica se o cabo é de dados (não só de carga) e se o driver está instalado. Me chama se não resolver.',
        'Exato, o loop() repete sempre. Se quiser rodar uma vez só, use o setup().',
        'Mandou bem! O fio terra (GND) é o que mais confunde no início mesmo.',
        'Pode sim! Inclusive seria um ótimo projeto para apresentar. Fala comigo que te ajudo a preparar.',
    ];

    public function run()
    {
        if (ENVIRONMENT === 'production') {
            throw new \RuntimeException('DemoRankingComentariosSeeder não roda em produção.');
        }

        $db          = $this->db;
        $municipioM  = new MunicipioModel();
        $escolaM     = new EscolaModel();
        $userM       = new UserModel();
        $comentarioM = new ComentarioAulaModel();

        $roleAlunoId     = (int) ($db->table('roles')->where('name', 'aluno')->get()->getRowArray()['id'] ?? 0);
        $roleProfessorId = (int) ($db->table('roles')->where('name', 'professor')->get()->getRowArray()['id'] ?? 0);
        $tipoId  = $db->table('tipo_escolas')->select('id')->get()->getRowArray()['id'] ?? null;
        $etapaId = $db->table('etapa_ensino')->where('etapa', 'Ensino Fundamental')->get()->getRowArray()['id']
            ?? ($db->table('etapa_ensino')->select('id')->get()->getRowArray()['id'] ?? null);

        $alunoIdsPorMunicipio = [];
        $profIdPorMunicipio   = [];

        foreach (self::MUNICIPIOS as $nomeMunicipio => $cfg) {
            // Município
            $muni = $municipioM->where('nome', $nomeMunicipio)->first();
            if ($muni) {
                $municipioId = (int) $muni['id'];
            } else {
                $municipioM->insert([
                    'nome'       => $nomeMunicipio,
                    'uf'         => 'MA',
                    'secretaria' => "Secretaria Municipal de Educação de {$nomeMunicipio}",
                    'status'     => 'active',
                ]);
                $municipioId = (int) $municipioM->getInsertID();
            }

            // Escola
            $escola = $escolaM->where('nome', $cfg['escola'])->first();
            if ($escola) {
                $escolaId = (int) $escola['id'];
                $db->table('escolas')->where('id', $escolaId)->update(['municipio_id' => $municipioId]);
            } else {
                $escolaM->insert([
                    'nome'             => $cfg['escola'],
                    'municipio_id'     => $municipioId,
                    'tipo_id'          => $tipoId,
                    'etapa_ensino_id'  => $etapaId,
                    'total_estudantes' => 280,
                    'status'           => 'active',
                ]);
                $escolaId = (int) $escolaM->getInsertID();
            }

            // Professor da escola (Grajaú reaproveita o professor demo)
            $prof = $userM->where('email', $cfg['prof'])->first();
            if ($prof) {
                $profId = (int) $prof['id'];
                $db->table('users')->where('id', $profId)->update([
                    'school_id' => $escolaId, 'municipio_id' => $municipioId, 'status' => 'active',
                ]);
            } else {
                $userM->skipValidation(false)->insert([
                    'name'         => "Professor(a) {$nomeMunicipio}",
                    'email'        => $cfg['prof'],
                    'password'     => self::SENHA,
                    'status'       => 'active',
                    'school_id'    => $escolaId,
                    'municipio_id' => $municipioId,
                ]);
                $profId = (int) $userM->getInsertID();
            }
            $db->table('roles_users')->where('user_id', $profId)->delete();
            $db->table('roles_users')->insert([
                'user_id' => $profId, 'role_id' => $roleProfessorId, 'assigned_by' => $profId, 'status' => 'active',
            ]);
            $profIdPorMunicipio[$nomeMunicipio] = $profId;

            // Alunos
            $slug = $this->slug($nomeMunicipio);
            foreach ($cfg['alunos'] as $i => $nome) {
                $email = sprintf('a%02d.%s@demo.orbimaker.com.br', $i + 1, $slug);
                $ano   = self::ANOS[$i % count(self::ANOS)];
                $xp    = random_int(0, 900);

                $existente = $userM->where('email', $email)->first();
                if ($existente) {
                    $userId = (int) $existente['id'];
                    $db->table('users')->where('id', $userId)->update([
                        'name' => $nome, 'school_id' => $escolaId, 'municipio_id' => $municipioId,
                        'ano_escolar' => $ano, 'xp' => $xp, 'status' => 'active',
                    ]);
                } else {
                    $userM->skipValidation(false)->insert([
                        'name'         => $nome,
                        'email'        => $email,
                        'password'     => self::SENHA,
                        'status'       => 'active',
                        'school_id'    => $escolaId,
                        'municipio_id' => $municipioId,
                        'ano_escolar'  => $ano,
                        'xp'           => $xp,
                    ]);
                    $userId = (int) $userM->getInsertID();
                }
                $db->table('roles_users')->where('user_id', $userId)->delete();
                $db->table('roles_users')->insert([
                    'user_id' => $userId, 'role_id' => $roleAlunoId, 'assigned_by' => $userId, 'status' => 'active',
                ]);
                $alunoIdsPorMunicipio[$nomeMunicipio][] = $userId;
            }
        }

        // Dá XP aos 3 alunos demo antigos (Grajaú) para o ranking não ficar zerado
        foreach (['aluno@orbimaker.com.br' => 610, 'beatriz.aluno@orbimaker.com.br' => 430, 'caio.aluno@orbimaker.com.br' => 275] as $mail => $xp) {
            $db->table('users')->where('email', $mail)->update(['xp' => $xp]);
        }

        // ── Inscrições fake: progresso + "último acesso" ──
        $demoAlunoIds = array_merge(...array_values($alunoIdsPorMunicipio));
        foreach (['aluno@orbimaker.com.br', 'beatriz.aluno@orbimaker.com.br', 'caio.aluno@orbimaker.com.br'] as $mail) {
            $id = $db->table('users')->select('id')->where('email', $mail)->get()->getRowArray()['id'] ?? null;
            if ($id) {
                $demoAlunoIds[] = (int) $id;
            }
        }
        // A conta demo principal sempre com progresso (não cai no "nunca" aleatório).
        $alunoPrincipalId = (int) ($db->table('users')->select('id')->where('email', 'aluno@orbimaker.com.br')->get()->getRowArray()['id'] ?? 0);

        $jornadaIds = array_column($db->table('jornadas')->select('id')->get()->getResultArray(), 'id');
        $totalInscricoes = 0;

        if ($jornadaIds && $demoAlunoIds) {
            $db->table('inscricoes')->whereIn('usuario_id', $demoAlunoIds)->delete();

            $pcts    = [0, 20, 40, 60, 60, 80, 100, 100];
            $insRows = [];
            foreach ($demoAlunoIds as $aid) {
                // ~15% dos alunos ficam sem nenhuma jornada (coluna mostra "nunca")
                if ($aid !== $alunoPrincipalId && random_int(1, 100) <= 15) {
                    continue;
                }
                $qtd  = min(count($jornadaIds), random_int(1, 4));
                $pick = (array) array_rand(array_flip($jornadaIds), $qtd);
                foreach ($pick as $jid) {
                    $ultimo   = date('Y-m-d H:i:s', time() - random_int(0, 21) * 86400 - random_int(0, 80000));
                    $inscrito = date('Y-m-d H:i:s', strtotime($ultimo) - random_int(1, 20) * 86400);
                    $insRows[] = [
                        'usuario_id'           => $aid,
                        'jornada_id'           => (int) $jid,
                        'percentual_conclusao' => $pcts[array_rand($pcts)],
                        'data_inscricao'       => $inscrito,
                        'ultimo_acesso'        => $ultimo,
                        'created_at'           => $inscrito,
                        'updated_at'           => $ultimo,
                        'hash'                 => bin2hex(random_bytes(10)),
                    ];
                }
            }
            if ($insRows) {
                $db->table('inscricoes')->insertBatch($insRows);
                $totalInscricoes = count($insRows);
            }
        }

        // ── Comentários fake nas aulas ──
        // Zera comentários demo anteriores para não empilhar a cada run
        $db->query("DELETE FROM comentarios_aulas WHERE corpo IN (" . implode(',', array_fill(0, count(self::COMENTARIOS) + count(self::RESPOSTAS), '?')) . ")", array_merge(self::COMENTARIOS, self::RESPOSTAS));

        $aulas = $db->table('materiais m')
            ->select('m.id, m.titulo')
            ->join('missoes mo', 'mo.id = m.missao_id AND mo.deleted_at IS NULL', 'inner')
            ->orderBy('m.id', 'ASC')
            ->limit(10)
            ->get()->getResultArray();

        $todosAlunos = array_merge(...array_values($alunoIdsPorMunicipio));
        $escolaDoAluno = [];
        foreach ($db->table('users')->select('id, school_id')->whereIn('id', $todosAlunos)->get()->getResultArray() as $r) {
            $escolaDoAluno[(int) $r['id']] = (int) $r['school_id'];
        }
        $profDaEscola = [];
        foreach ($profIdPorMunicipio as $nomeMunicipio => $pid) {
            $escId = (int) $db->table('users')->select('school_id')->where('id', $pid)->get()->getRowArray()['school_id'];
            $profDaEscola[$escId] = $pid;
        }

        $totalComentarios = 0;
        $totalRespostas   = 0;

        foreach ($aulas as $idx => $aula) {
            $qtd = random_int(1, 3);
            for ($k = 0; $k < $qtd; $k++) {
                $alunoId = $todosAlunos[array_rand($todosAlunos)];
                $corpo   = self::COMENTARIOS[array_rand(self::COMENTARIOS)];

                $comentarioM->insert([
                    'aula_id'     => (int) $aula['id'],
                    'usuario_id'  => $alunoId,
                    'parent_id'   => null,
                    'papel_autor' => 'aluno',
                    'corpo'       => $corpo,
                ]);
                $comentarioId = (int) $comentarioM->getInsertID();
                $totalComentarios++;

                // espalha as datas nos últimos 12 dias
                $quando = date('Y-m-d H:i:s', time() - random_int(0, 12 * 86400));
                $db->table('comentarios_aulas')->where('id', $comentarioId)
                    ->update(['created_at' => $quando, 'updated_at' => $quando]);

                // ~55% recebem resposta do professor da escola do aluno
                $escId  = $escolaDoAluno[$alunoId] ?? null;
                $profId = $escId ? ($profDaEscola[$escId] ?? null) : null;
                if ($profId && random_int(1, 100) <= 55) {
                    $comentarioM->insert([
                        'aula_id'     => (int) $aula['id'],
                        'usuario_id'  => $profId,
                        'parent_id'   => $comentarioId,
                        'papel_autor' => 'professor',
                        'corpo'       => self::RESPOSTAS[array_rand(self::RESPOSTAS)],
                    ]);
                    $rid = (int) $comentarioM->getInsertID();
                    $quandoR = date('Y-m-d H:i:s', strtotime($quando) + random_int(3600, 3 * 86400));
                    $db->table('comentarios_aulas')->where('id', $rid)
                        ->update(['created_at' => $quandoR, 'updated_at' => $quandoR]);
                    $totalRespostas++;
                }
            }
        }

        $nAlunos = count($todosAlunos);
        echo "DemoRankingComentariosSeeder: 3 municípios, {$nAlunos} alunos novos, {$totalInscricoes} inscrições, {$totalComentarios} comentários, {$totalRespostas} respostas.\n";
        echo "Logins de teste (senha " . self::SENHA . "): a01.sitio-novo@demo.orbimaker.com.br, prof.montesaltos@demo.orbimaker.com.br, ...\n";
    }

    private function slug(string $s): string
    {
        $s = strtr($s, ['á' => 'a', 'ã' => 'a', 'â' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c']);
        return preg_replace('/[^a-z0-9]+/', '-', strtolower($s));
    }
}
