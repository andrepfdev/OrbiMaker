<?php

namespace App\Database\Seeds;

use App\Models\TrilhaModel;
use App\Models\UserModel;
use CodeIgniter\Database\Seeder;

/**
 * Trilha de demonstração: "OrbiCity — Energia e iluminação".
 *
 * 1 Módulo = 1 missão. Cada missão tem 3 aulas (texto) + 1 quiz.
 * Progressão linear no front: a missão N+1 só abre com a N concluída
 * (todas as aulas + quiz aprovado).
 *
 * Idempotente: apaga a trilha `orbicity` e toda a sua árvore antes de recriar.
 * Uso: php spark db:seed OrbiCitySeeder  (ou via DemoOrbiSeeder)
 */
class OrbiCitySeeder extends Seeder
{
    private const SLUG = 'orbicity';

    public function run()
    {
        $db = $this->db;

        $autorId    = $this->garantirProfessorDemo();
        $areaId     = (int) ($db->table('area_conhecimento')->where('area', 'Computação')->get()->getRowArray()['id']
            ?? $db->table('area_conhecimento')->get()->getRowArray()['id']);
        $etapaId    = (int) ($db->table('etapa_ensino')->where('etapa', 'Ensino Fundamental')->get()->getRowArray()['id']
            ?? $db->table('etapa_ensino')->get()->getRowArray()['id']);

        $this->limparTrilha($db);

        $trilhaModel = new TrilhaModel();
        $trilhaModel->insert([
            'titulo'               => 'OrbiCity — Energia e iluminação',
            'descricao'            => 'A cidade de Orbis ficou no escuro. Nesta trilha o professor vive quatro missões '
                . 'de eletrônica e programação — do primeiro LED à rede de iluminação inteligente — no ritmo do '
                . 'Método Orbi Maker: descobrir, planejar, construir, testar e compartilhar.',
            'area_conhecimento_id' => $areaId,
            'etapa_ensino_id'      => $etapaId,
            'regiao'               => 'orbicity',
            'criado_por'           => $autorId,
            'slug'                 => self::SLUG,
            'area_color'           => 'purple',
            'publicada'            => 1,
            'restrita'             => 0,
            'duracao'              => '6h',
            'capa_url'             => null,
        ]);
        $trilhaId = (int) $trilhaModel->getInsertID();

        foreach ($this->missoes() as $ordem => $missao) {
            $moduloId = $this->inserirModulo($db, $trilhaId, $ordem + 1, $missao);

            foreach ($missao['aulas'] as $ordemAula => $aula) {
                $this->inserirMaterial($db, $moduloId, $ordemAula + 1, $aula);
            }

            $this->inserirQuiz($db, $moduloId, $missao['quiz']);
        }

        echo "OrbiCitySeeder: trilha 'OrbiCity' criada com 4 missões.\n";
    }

    // ─────────────────────────────────────────────────────────────────

    private function garantirProfessorDemo(): int
    {
        $model = new UserModel();
        $existente = $model->where('email', 'professor@orbimaker.com.br')->first();
        if ($existente) {
            return (int) $existente['id'];
        }

        $model->skipValidation(false)->insert([
            'name'     => 'Professor Demonstração',
            'email'    => 'professor@orbimaker.com.br',
            'password' => 'OrbiMaker@2026',
            'status'   => 'active',
        ]);
        $id = (int) $model->getInsertID();

        $roleProfessor = (int) ($this->db->table('roles')->where('name', 'professor')->get()->getRowArray()['id'] ?? 2);
        $this->db->table('roles_users')->insert([
            'user_id'     => $id,
            'role_id'     => $roleProfessor,
            'assigned_by' => $id,
            'status'      => 'active',
        ]);

        echo "OrbiCitySeeder: usuário de demonstração professor@orbimaker.com.br / OrbiMaker@2026\n";
        return $id;
    }

    private function limparTrilha($db): void
    {
        $trilha = $db->table('trilhas')->where('slug', self::SLUG)->get()->getRowArray();
        if (!$trilha) {
            return;
        }
        $trilhaId  = (int) $trilha['id'];
        $moduloIds = array_column($db->table('modulos')->select('id')->where('trilha_id', $trilhaId)->get()->getResultArray(), 'id');

        if ($moduloIds) {
            $avalIds = array_column($db->table('avaliacoes')->select('id')->whereIn('modulo_id', $moduloIds)->get()->getResultArray(), 'id');
            if ($avalIds) {
                $questaoIds = array_column($db->table('questoes')->select('id')->whereIn('avaliacao_id', $avalIds)->get()->getResultArray(), 'id');
                if ($questaoIds) {
                    $db->table('alternativas')->whereIn('questao_id', $questaoIds)->delete();
                    $db->table('questoes')->whereIn('id', $questaoIds)->delete();
                }
                $db->table('avaliacoes')->whereIn('id', $avalIds)->delete();
            }
            $db->table('materiais')->whereIn('modulo_id', $moduloIds)->delete();
            $db->table('modulos')->whereIn('id', $moduloIds)->delete();
        }
        $db->table('inscricoes')->where('trilha_id', $trilhaId)->delete();
        $db->table('trilhas')->where('id', $trilhaId)->delete();
    }

    private function inserirModulo($db, int $trilhaId, int $ordem, array $m): int
    {
        $db->table('modulos')->insert([
            'trilha_id'      => $trilhaId,
            'titulo'         => $m['titulo'],
            'descricao'      => $m['descricao'],
            'objetivo'       => $m['objetivo'],
            'bncc_codigos'   => implode(',', $m['bncc']),
            'ordem_exibicao' => $ordem,
            'status'         => 'active',
            'hash'           => $this->hash(),
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
        return (int) $db->insertID();
    }

    private function inserirMaterial($db, int $moduloId, int $ordem, array $a): void
    {
        $db->table('materiais')->insert([
            'modulo_id'      => $moduloId,
            'titulo'         => $a['titulo'],
            'descricao'      => $a['descricao'] ?? null,
            'tipo'           => 'texto',
            'url'            => null,
            'conteudo_html'  => $a['html'],
            'duracao'        => $a['duracao'] ?? '15 min',
            'ordem_exibicao' => $ordem,
            'hash'           => $this->hash(),
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    private function inserirQuiz($db, int $moduloId, array $quiz): void
    {
        $db->table('avaliacoes')->insert([
            'modulo_id'      => $moduloId,
            'titulo'         => $quiz['titulo'],
            'descricao'      => $quiz['descricao'] ?? null,
            'nota_minima'    => 70.00,
            'tentativas_max' => 3,
            'tipo'           => 'quiz',
            'hash'           => $this->hash(),
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
        $avaliacaoId = (int) $db->insertID();

        foreach ($quiz['questoes'] as $iQ => $q) {
            $db->table('questoes')->insert([
                'avaliacao_id'   => $avaliacaoId,
                'enunciado'      => $q['enunciado'],
                'tipo'           => 'multipla_escolha',
                'ordem_exibicao' => $iQ + 1,
                'hash'           => $this->hash(),
                'created_at'     => date('Y-m-d H:i:s'),
                'updated_at'     => date('Y-m-d H:i:s'),
            ]);
            $questaoId = (int) $db->insertID();

            foreach ($q['alternativas'] as $iA => $alt) {
                $db->table('alternativas')->insert([
                    'questao_id'     => $questaoId,
                    'texto'          => $alt[0],
                    'correta'        => $alt[1] ? 1 : 0,
                    'ordem_exibicao' => $iA + 1,
                    'hash'           => $this->hash(),
                    'created_at'     => date('Y-m-d H:i:s'),
                    'updated_at'     => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    private function hash(): string
    {
        return substr(bin2hex(random_bytes(10)), 0, 20);
    }

    // ─────────────────────────────────────────────────────────────────
    //  Conteúdo das 4 missões
    // ─────────────────────────────────────────────────────────────────

    private function missoes(): array
    {
        return [
            $this->missao1(),
            $this->missao2(),
            $this->missao3(),
            $this->missao4(),
        ];
    }

    private function missao1(): array
    {
        return [
            'titulo'    => 'Missão 1 — Acender Orbis',
            'descricao' => 'O primeiro ponto de luz volta a funcionar: um LED controlado pela placa.',
            'objetivo'  => 'Montar um circuito com LED e resistor e escrever um programa que o acende, apaga e faz piscar, '
                . 'compreendendo entradas, saídas e a execução sequencial de instruções.',
            'bncc'      => ['EF06CO02', 'EF06CO05'],
            'aulas'     => [
                [
                    'titulo' => 'Descobrir: o apagão de Orbis',
                    'duracao' => '10 min',
                    'html' => '<h3>O desafio</h3><p>A rede de iluminação de <strong>OrbiCity</strong> caiu. Antes de reconstruir a cidade '
                        . 'inteira, a comunidade precisa provar que consegue acender <em>um</em> ponto de luz sob controle.</p>'
                        . '<p>Neste ciclo você vai viver o <strong>Método Orbi Maker</strong>: <b>Descobrir</b> o problema, '
                        . '<b>Planejar</b> a solução, <b>Construir</b> o circuito e o código, <b>Testar</b> e depurar, e '
                        . '<b>Compartilhar</b> o resultado.</p>'
                        . '<h3>O que é um LED</h3><p>Um LED é um componente que emite luz quando a corrente passa no sentido correto. '
                        . 'Ele tem <strong>polaridade</strong>: a perna maior é o positivo (anodo), a menor é o negativo (catodo). '
                        . 'Sempre ligamos um <strong>resistor</strong> (220&nbsp;Ω) em série para limitar a corrente e não queimar o LED.</p>',
                ],
                [
                    'titulo' => 'Planejar e construir: o circuito',
                    'duracao' => '20 min',
                    'html' => '<h3>Componentes do Orbi Maker Kit</h3><ul><li>1 placa (Arduino Nano/Uno)</li><li>1 protoboard</li>'
                        . '<li>1 LED</li><li>1 resistor de 220&nbsp;Ω</li><li>2 jumpers</li></ul>'
                        . '<h3>Ligação</h3><ol><li>Pino <code>D13</code> &rarr; resistor &rarr; anodo do LED.</li>'
                        . '<li>Catodo do LED &rarr; <code>GND</code>.</li></ol>'
                        . '<h3>Programa</h3><pre><code>void setup() {\n  pinMode(13, OUTPUT);   // D13 e saida\n}\n\n'
                        . 'void loop() {\n  digitalWrite(13, HIGH); // acende\n  delay(1000);            // espera 1 s\n'
                        . '  digitalWrite(13, LOW);  // apaga\n  delay(1000);\n}\n</code></pre>'
                        . '<p>Perceba a <strong>sequência</strong>: acender &rarr; esperar &rarr; apagar &rarr; esperar, repetida no <code>loop()</code>.</p>',
                ],
                [
                    'titulo' => 'Testar e compartilhar',
                    'duracao' => '15 min',
                    'html' => '<h3>Testar</h3><p>Enviou o código e nada acendeu? Depure com calma:</p>'
                        . '<ul><li>O LED está no sentido certo? Inverta as pernas.</li><li>O resistor está em série (no caminho da corrente)?</li>'
                        . '<li>É o mesmo pino no código e no circuito?</li></ul>'
                        . '<h3>Desafio de extensão</h3><p>Faça o LED dar <strong>três piscadas rápidas</strong> e depois uma pausa longa — '
                        . 'o sinal de "socorro" de Orbis.</p>'
                        . '<h3>Compartilhar</h3><p>Registre um vídeo de 15&nbsp;segundos do seu ponto de luz funcionando e conte, em uma frase, '
                        . 'o que você mudaria para usar isso com a sua turma.</p>',
                ],
            ],
            'quiz' => [
                'titulo' => 'Quiz — Acender Orbis',
                'descricao' => 'Três perguntas rápidas sobre o circuito e o código do primeiro ponto de luz.',
                'questoes' => [
                    [
                        'enunciado' => 'Para que serve o resistor ligado em série com o LED?',
                        'alternativas' => [
                            ['Limitar a corrente para o LED não queimar', true],
                            ['Aumentar o brilho do LED', false],
                            ['Inverter a polaridade do LED', false],
                            ['Guardar energia para quando faltar luz', false],
                        ],
                    ],
                    [
                        'enunciado' => 'No código, o que a linha <code>pinMode(13, OUTPUT);</code> faz?',
                        'alternativas' => [
                            ['Define o pino 13 como saída (a placa vai controlar a tensão nele)', true],
                            ['Lê o valor do sensor ligado ao pino 13', false],
                            ['Liga o LED imediatamente', false],
                            ['Espera 13 milissegundos', false],
                        ],
                    ],
                    [
                        'enunciado' => 'O LED não acende. Qual verificação faz MAIS sentido primeiro?',
                        'alternativas' => [
                            ['Conferir a polaridade do LED e se é o mesmo pino no código e no circuito', true],
                            ['Trocar a placa por uma nova', false],
                            ['Aumentar o valor do <code>delay()</code>', false],
                            ['Remover o resistor do circuito', false],
                        ],
                    ],
                ],
            ],
        ];
    }

    private function missao2(): array
    {
        return [
            'titulo'    => 'Missão 2 — O semáforo lógico',
            'descricao' => 'Três luzes, tempos diferentes e a primeira decisão do programa.',
            'objetivo'  => 'Programar um semáforo com três LEDs usando temporização e estruturas de seleção (if/else), '
                . 'entendendo como o programa escolhe o próximo estado.',
            'bncc'      => ['EF06CO02', 'EF06CO03', 'EF09CO03'],
            'aulas'     => [
                [
                    'titulo' => 'Descobrir: o cruzamento de OrbiCity',
                    'duracao' => '10 min',
                    'html' => '<h3>O desafio</h3><p>Com a luz de volta, o trânsito de Orbis virou caos. O cruzamento central precisa de um '
                        . '<strong>semáforo</strong>: verde, amarelo e vermelho, cada um com o seu tempo.</p>'
                        . '<h3>Ideia-chave: estados</h3><p>Um semáforo é uma máquina de <strong>estados</strong>: '
                        . 'VERDE &rarr; AMARELO &rarr; VERMELHO &rarr; VERDE... O programa precisa saber em que estado está e '
                        . 'qual vem depois — isso é uma <strong>decisão</strong>.</p>',
                ],
                [
                    'titulo' => 'Construir: temporização e if/else',
                    'duracao' => '25 min',
                    'html' => '<h3>Circuito</h3><p>Três LEDs (verde em <code>D2</code>, amarelo em <code>D3</code>, vermelho em <code>D4</code>), '
                        . 'cada um com resistor de 220&nbsp;Ω para o GND.</p>'
                        . '<h3>Programa (versão por tempo)</h3><pre><code>int estado = 0;\n\nvoid setup() {\n  for (int p = 2; p &lt;= 4; p++) pinMode(p, OUTPUT);\n}\n\n'
                        . 'void loop() {\n  if (estado == 0) {        // VERDE\n    acende(2); delay(4000);\n  } else if (estado == 1) { // AMARELO\n'
                        . '    acende(3); delay(1500);\n  } else {                 // VERMELHO\n    acende(4); delay(4000);\n  }\n  estado = (estado + 1) % 3;\n}\n\n'
                        . 'void acende(int pino) {\n  for (int p = 2; p &lt;= 4; p++) digitalWrite(p, p == pino ? HIGH : LOW);\n}\n</code></pre>'
                        . '<p>O <code>if / else if / else</code> escolhe qual luz acender; <code>estado = (estado + 1) % 3</code> avança para o próximo.</p>',
                ],
                [
                    'titulo' => 'Testar e compartilhar',
                    'duracao' => '15 min',
                    'html' => '<h3>Testar</h3><p>Só uma luz acesa por vez? Os tempos batem com a vida real (amarelo mais curto)?</p>'
                        . '<h3>Desafio de extensão</h3><p>Adicione um <strong>botão de pedestre</strong>: quando pressionado, o próximo ciclo '
                        . 'fica mais tempo no vermelho para os carros.</p>'
                        . '<h3>Compartilhar</h3><p>Explique, em 3 linhas, a diferença entre <em>sequência</em> e <em>seleção</em> usando o seu semáforo como exemplo.</p>',
                ],
            ],
            'quiz' => [
                'titulo' => 'Quiz — O semáforo lógico',
                'descricao' => 'Sobre estados, temporização e a estrutura de seleção.',
                'questoes' => [
                    [
                        'enunciado' => 'Qual estrutura o programa usa para escolher qual LED acender a cada momento?',
                        'alternativas' => [
                            ['Seleção (if / else if / else)', true],
                            ['Apenas repetição (for)', false],
                            ['Apenas sequência de comandos', false],
                            ['Uma lista de números', false],
                        ],
                    ],
                    [
                        'enunciado' => 'O que faz <code>estado = (estado + 1) % 3;</code>?',
                        'alternativas' => [
                            ['Faz o estado girar entre 0, 1 e 2 (volta a 0 depois do 2)', true],
                            ['Soma 3 ao estado a cada volta', false],
                            ['Zera o estado sempre', false],
                            ['Divide o tempo do semáforo por 3', false],
                        ],
                    ],
                    [
                        'enunciado' => 'Pensar o semáforo como VERDE &rarr; AMARELO &rarr; VERMELHO &rarr; VERDE é pensar em...',
                        'alternativas' => [
                            ['uma máquina de estados / autômato', true],
                            ['uma planilha de dados', false],
                            ['um circuito sem programa', false],
                            ['um resistor de proteção', false],
                        ],
                    ],
                ],
            ],
        ];
    }

    private function missao3(): array
    {
        return [
            'titulo'    => 'Missão 3 — Iluminação inteligente',
            'descricao' => 'A luz da rua acende sozinha quando escurece.',
            'objetivo'  => 'Ler um sensor de luz (LDR) com entrada analógica, comparar o valor com um limiar e acionar o LED '
                . 'automaticamente — o primeiro sistema que reage ao ambiente.',
            'bncc'      => ['EF06CO05', 'EF06CO03', 'EF09CO03'],
            'aulas'     => [
                [
                    'titulo' => 'Descobrir: energia não se desperdiça',
                    'duracao' => '10 min',
                    'html' => '<h3>O desafio</h3><p>As luzes de Orbis ficam acesas de dia à toa. A comunidade quer <strong>postes que acendem '
                        . 'sozinhos</strong> quando escurece.</p>'
                        . '<h3>Entrada analógica</h3><p>Até agora usamos saídas (LED). Agora entra uma <strong>entrada</strong>: o '
                        . '<strong>LDR</strong> é um resistor que muda conforme a luz. Ligado num divisor de tensão, a placa lê um número de '
                        . '<code>0</code> a <code>1023</code> em <code>analogRead()</code>.</p>',
                ],
                [
                    'titulo' => 'Construir: LDR, limiar e decisão',
                    'duracao' => '25 min',
                    'html' => '<h3>Circuito</h3><p>LDR entre <code>5V</code> e o pino <code>A0</code>; resistor de 10&nbsp;kΩ entre <code>A0</code> e <code>GND</code> '
                        . '(divisor de tensão). LED no <code>D9</code> com resistor de 220&nbsp;Ω.</p>'
                        . '<h3>Programa</h3><pre><code>int LIMIAR = 400;  // ajuste testando\n\nvoid setup() {\n  pinMode(9, OUTPUT);\n  Serial.begin(9600);\n}\n\n'
                        . 'void loop() {\n  int luz = analogRead(A0);\n  Serial.println(luz);      // veja o valor no Monitor Serial\n\n'
                        . '  if (luz &lt; LIMIAR) {     // esta escuro\n    digitalWrite(9, HIGH);\n  } else {\n    digitalWrite(9, LOW);\n  }\n  delay(200);\n}\n</code></pre>'
                        . '<p>O <strong>limiar</strong> é a fronteira da decisão. Tape o LDR com a mão e leia o valor no Monitor Serial para calibrar.</p>',
                ],
                [
                    'titulo' => 'Testar e compartilhar',
                    'duracao' => '15 min',
                    'html' => '<h3>Testar</h3><p>A luz "treme" (liga/desliga) na penumbra? Isso é o valor oscilando em volta do limiar. '
                        . 'Aumente um pouco a diferença (histerese) ou o <code>delay()</code>.</p>'
                        . '<h3>Desafio de extensão</h3><p>Faça o brilho do LED ser <em>proporcional</em> à escuridão usando <code>analogWrite()</code> e <code>map()</code>.</p>'
                        . '<h3>Compartilhar</h3><p>Descreva a cadeia <strong>entrada &rarr; decisão &rarr; saída</strong> do seu poste inteligente.</p>',
                ],
            ],
            'quiz' => [
                'titulo' => 'Quiz — Iluminação inteligente',
                'descricao' => 'Sensor, leitura analógica e limiar de decisão.',
                'questoes' => [
                    [
                        'enunciado' => 'O que <code>analogRead(A0)</code> devolve?',
                        'alternativas' => [
                            ['Um número (0 a 1023) proporcional à tensão no pino A0', true],
                            ['Apenas 0 ou 1', false],
                            ['O texto "claro" ou "escuro"', false],
                            ['O tempo desde que a placa ligou', false],
                        ],
                    ],
                    [
                        'enunciado' => 'No programa, qual é o papel da variável <code>LIMIAR</code>?',
                        'alternativas' => [
                            ['É a fronteira que separa "está escuro" de "está claro" na decisão', true],
                            ['É o pino onde o LED está ligado', false],
                            ['É o brilho máximo do LED', false],
                            ['É o número de vezes que o loop roda', false],
                        ],
                    ],
                    [
                        'enunciado' => 'A luz fica piscando na penumbra. Causa mais provável?',
                        'alternativas' => [
                            ['A leitura do sensor oscila em torno do limiar', true],
                            ['O LED está queimado', false],
                            ['O pino foi definido como entrada', false],
                            ['O resistor de 220 Ω é grande demais', false],
                        ],
                    ],
                ],
            ],
        ];
    }

    private function missao4(): array
    {
        return [
            'titulo'    => 'Missão 4 — A rede de luz de Orbis',
            'descricao' => 'Projeto integrador: vários pontos, uma função só e a apresentação para a comunidade.',
            'objetivo'  => 'Integrar as três missões num sistema com múltiplos pontos de luz, organizando o código por '
                . 'decomposição e reúso (funções), e documentar o projeto para a comunidade.',
            'bncc'      => ['EF06CO04', 'EF07CO05', 'EF07CO02', 'EF07CO11'],
            'aulas'     => [
                [
                    'titulo' => 'Descobrir e planejar: a cidade inteira',
                    'duracao' => '15 min',
                    'html' => '<h3>O desafio final</h3><p>Orbis quer uma <strong>rede</strong>: um poste inteligente na praça, um semáforo no '
                        . 'cruzamento e a luz de emergência do hospital — tudo na mesma placa.</p>'
                        . '<h3>Decompor</h3><p>Não copie/cole o código três vezes. Quebre o problema em <strong>funções</strong> reutilizáveis: '
                        . '<code>posteInteligente(pinoLDR, pinoLED)</code>, <code>semaforo(...)</code>, <code>emergencia(pino)</code>. '
                        . 'Isso é <strong>decomposição</strong> e <strong>reúso</strong>.</p>',
                ],
                [
                    'titulo' => 'Construir: funções que se repetem',
                    'duracao' => '30 min',
                    'html' => '<h3>Esqueleto do projeto</h3><pre><code>void setup() {\n  pinMode(9, OUTPUT);   // poste\n  pinMode(6, OUTPUT);   // emergencia\n  for (int p = 2; p &lt;= 4; p++) pinMode(p, OUTPUT); // semaforo\n}\n\n'
                        . 'void loop() {\n  posteInteligente(A0, 9);\n  emergencia(6);\n  passoSemaforo();\n}\n\n'
                        . 'void posteInteligente(int ldr, int led) {\n  digitalWrite(led, analogRead(ldr) &lt; 400 ? HIGH : LOW);\n}\n</code></pre>'
                        . '<p>Cada função resolve <em>um</em> pedaço. O <code>loop()</code> vira um resumo legível do sistema.</p>',
                ],
                [
                    'titulo' => 'Testar, documentar e compartilhar',
                    'duracao' => '20 min',
                    'html' => '<h3>Testar</h3><p>Teste cada função sozinha antes de juntar. Anote os bugs que encontrou e como corrigiu — '
                        . 'isso é <strong>depuração</strong>.</p>'
                        . '<h3>Documentar</h3><p>Monte uma página do projeto com: problema, ideia, foto do circuito, o código comentado, '
                        . 'o que funcionou e o que ficou para melhorar.</p>'
                        . '<h3>Compartilhar — Orbi Maker Expo</h3><p>Prepare uma demonstração de 3 minutos da rede de luz de Orbis e '
                        . 'uma proposta de como levar esse projeto para a sua turma, ligada a habilidades da BNCC Computação.</p>',
                ],
            ],
            'quiz' => [
                'titulo' => 'Quiz — A rede de luz de Orbis',
                'descricao' => 'Decomposição, reúso e depuração no projeto integrador.',
                'questoes' => [
                    [
                        'enunciado' => 'Por que separar o código em funções como <code>posteInteligente()</code>?',
                        'alternativas' => [
                            ['Para decompor o problema e reusar a mesma solução em vários pontos', true],
                            ['Porque o Arduino exige uma função por LED', false],
                            ['Para o programa rodar mais rápido, sempre', false],
                            ['Para não precisar de resistores', false],
                        ],
                    ],
                    [
                        'enunciado' => 'Qual é a melhor estratégia de teste do projeto integrador?',
                        'alternativas' => [
                            ['Testar cada função isoladamente e só depois integrar tudo', true],
                            ['Montar tudo de uma vez e ligar', false],
                            ['Testar só no dia da apresentação', false],
                            ['Remover os quizzes para ganhar tempo', false],
                        ],
                    ],
                    [
                        'enunciado' => 'Registrar os erros encontrados e como foram corrigidos é um exercício de...',
                        'alternativas' => [
                            ['depuração / análise crítica do programa', true],
                            ['aumento de brilho do LED', false],
                            ['divisão de tensão', false],
                            ['temporização com delay()', false],
                        ],
                    ],
                ],
            ],
        ];
    }
}
