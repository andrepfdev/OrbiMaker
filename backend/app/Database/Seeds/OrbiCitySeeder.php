<?php

namespace App\Database\Seeds;

use App\Models\JornadaModel;
use App\Models\UserModel;
use CodeIgniter\Database\Seeder;

/**
 * Jornada de demonstração: "OrbiCity — Energia e iluminação" (nível iniciante).
 *
 * 1 missão. Cada missão: Descobrir (texto) · Planejar/Construir (texto)
 * · Assista (vídeo) · Testar (texto) + 1 quiz.
 * Progressão linear no front: a missão N+1 só abre com a N concluída.
 *
 * Idempotente: apaga a jornada `orbicity` e toda a sua árvore antes de recriar.
 * Uso: php spark db:seed OrbiCitySeeder  (ou via DemoOrbiSeeder)
 */
class OrbiCitySeeder extends Seeder
{
    private const SLUG = 'orbicity';

    /** Vídeo "emprestado" (placeholder) — trocar por vídeo próprio depois. */
    private const VIDEO_YT = 'https://www.youtube.com/watch?v=zJ-LqeX_fLU';

    public function run()
    {
        $db = $this->db;

        $autorId = $this->garantirProfessorDemo();
        $areaId  = (int) ($db->table('area_conhecimento')->where('area', 'Computação')->get()->getRowArray()['id']
            ?? $db->table('area_conhecimento')->get()->getRowArray()['id']);
        $etapaId = (int) ($db->table('etapa_ensino')->where('etapa', 'Ensino Fundamental')->get()->getRowArray()['id']
            ?? $db->table('etapa_ensino')->get()->getRowArray()['id']);

        $this->limparJornada($db);

        $jornadaModel = new JornadaModel();
        $jornadaModel->insert([
            'titulo'               => 'OrbiCity · Parte 1 — Energia e iluminação',
            'descricao'            => 'A cidade de Orbis ficou no escuro. Nesta jornada o professor vive quatro missões '
                . 'de eletrônica e programação — do primeiro LED à rede de iluminação inteligente — no ritmo do '
                . 'Método Orbi Maker: descobrir, planejar, construir, testar e compartilhar.',
            'area_conhecimento_id' => $areaId,
            'etapa_ensino_id'      => $etapaId,
            'regiao'               => 'orbicity',
            'nivel'                => 'iniciante',
            'criado_por'           => $autorId,
            'slug'                 => self::SLUG,
            'area_color'           => 'purple',
            'publicada'            => 1,
            'restrita'             => 0,
            'duracao'              => '6h',
            'capa_url'             => 'capa-orbicity.webp',
        ]);
        $jornadaId = (int) $jornadaModel->getInsertID();

        foreach ($this->missoes() as $ordem => $missao) {
            $missaoId = $this->inserirMissao($db, $jornadaId, $ordem + 1, $missao);

            foreach ($missao['aulas'] as $ordemAula => $aula) {
                $this->inserirMaterial($db, $missaoId, $ordemAula + 1, $aula);
            }

            $this->inserirQuiz($db, $missaoId, $missao['quiz']);
        }

        echo "OrbiCitySeeder: jornada 'OrbiCity · Parte 1' (iniciante) criada com 4 missões.\n";
    }

    // ─────────────────────────────────────────────────────────────────

    private function garantirProfessorDemo(): int
    {
        $model = new UserModel();
        $existente = $model->where('email', 'professor@orbimaker.com.br')->first();
        if ($existente) {
            // Zera o XP para a demo sempre começar limpa
            $this->db->table('users')->where('id', $existente['id'])->update(['xp' => 0]);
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

    private function limparJornada($db): void
    {
        $jornada = $db->table('jornadas')->where('slug', self::SLUG)->get()->getRowArray();
        if (!$jornada) {
            return;
        }
        $jornadaId  = (int) $jornada['id'];
        $missaoIds = array_column($db->table('missoes')->select('id')->where('jornada_id', $jornadaId)->get()->getResultArray(), 'id');

        if ($missaoIds) {
            $avalIds = array_column($db->table('avaliacoes')->select('id')->whereIn('missao_id', $missaoIds)->get()->getResultArray(), 'id');
            if ($avalIds) {
                $questaoIds = array_column($db->table('questoes')->select('id')->whereIn('avaliacao_id', $avalIds)->get()->getResultArray(), 'id');
                if ($questaoIds) {
                    $db->table('alternativas')->whereIn('questao_id', $questaoIds)->delete();
                    $db->table('questoes')->whereIn('id', $questaoIds)->delete();
                }
                $db->table('avaliacoes')->whereIn('id', $avalIds)->delete();
            }
            $db->table('materiais')->whereIn('missao_id', $missaoIds)->delete();
            $db->table('missoes')->whereIn('id', $missaoIds)->delete();
        }
        $db->table('inscricoes')->where('jornada_id', $jornadaId)->delete();
        $db->table('jornadas')->where('id', $jornadaId)->delete();
    }

    private function inserirMissao($db, int $jornadaId, int $ordem, array $m): int
    {
        $db->table('missoes')->insert([
            'jornada_id'      => $jornadaId,
            'titulo'         => $m['titulo'],
            'descricao'      => $m['descricao'],
            'objetivo'       => $m['objetivo'],
            'bncc_codigos'   => implode(',', $m['bncc']),
            'xp'             => $m['xp'] ?? 3,
            'ordem_exibicao' => $ordem,
            'status'         => 'active',
            'hash'           => $this->hash(),
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
        return (int) $db->insertID();
    }

    private function inserirMaterial($db, int $missaoId, int $ordem, array $a): void
    {
        $tipo = $a['tipo'] ?? 'texto';
        $db->table('materiais')->insert([
            'missao_id'      => $missaoId,
            'titulo'         => $a['titulo'],
            'descricao'      => $a['descricao'] ?? null,
            'tipo'           => $tipo,
            'url'            => $tipo === 'video' ? ($a['url'] ?? null) : null,
            'conteudo_html'  => $tipo === 'texto' ? ($a['html'] ?? null) : null,
            'duracao'        => $a['duracao'] ?? '15 min',
            'ordem_exibicao' => $ordem,
            'hash'           => $this->hash(),
            'created_at'     => date('Y-m-d H:i:s'),
            'updated_at'     => date('Y-m-d H:i:s'),
        ]);
    }

    private function inserirQuiz($db, int $missaoId, array $quiz): void
    {
        $db->table('avaliacoes')->insert([
            'missao_id'      => $missaoId,
            'titulo'         => $quiz['titulo'],
            'descricao'      => $quiz['descricao'] ?? null,
            'nota_minima'    => 7.00,   // nota é 0–10 (acertos/total * 10)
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

    private function videoAula(string $tema): array
    {
        return [
            'tipo'    => 'video',
            'titulo'  => 'Assista: ' . $tema,
            'duracao' => '12 min',
            'url'     => self::VIDEO_YT,
            'descricao' => 'Vídeo de apoio (material emprestado — placeholder).',
        ];
    }

    // ─────────────────────────────────────────────────────────────────
    //  Conteúdo das 4 missões
    // ─────────────────────────────────────────────────────────────────

    private function missoes(): array
    {
        return [$this->missao1(), $this->missao2(), $this->missao3(), $this->missao4()];
    }

    private function missao1(): array
    {
        $descobrir = <<<HTML
<h2>O desafio</h2>
<p>A rede de iluminação de <strong>OrbiCity</strong> caiu. Antes de reconstruir a cidade inteira,
a comunidade precisa provar que consegue acender <em>um</em> ponto de luz sob controle.</p>
<p>Neste ciclo você vai viver o <strong>Método Orbi Maker</strong>: <b>Descobrir</b> o problema,
<b>Planejar</b> a solução, <b>Construir</b> o circuito e o código, <b>Testar</b> e depurar, e
<b>Compartilhar</b> o resultado.</p>
<h2>O que é um LED</h2>
<p>Um LED emite luz quando a corrente passa no sentido correto. Ele tem <strong>polaridade</strong>:
a perna maior é o positivo (anodo), a menor é o negativo (catodo). Sempre ligamos um
<strong>resistor</strong> (220&nbsp;&ohm;) em série para limitar a corrente e não queimar o LED.</p>
HTML;

        $construir = <<<HTML
<h2>Componentes do Orbi Maker Kit</h2>
<ul><li>1 placa (Arduino Nano/Uno)</li><li>1 protoboard</li><li>1 LED</li>
<li>1 resistor de 220&nbsp;&ohm;</li><li>2 jumpers</li></ul>
<h2>Ligação</h2>
<ol><li>Pino <code>D13</code> &rarr; resistor &rarr; anodo do LED.</li>
<li>Catodo do LED &rarr; <code>GND</code>.</li></ol>
<h2>Programa</h2>
<pre data-arquivo="acender_orbis.ino"><code class="language-cpp">void setup() {
  pinMode(13, OUTPUT);   // D13 e uma saida
}

void loop() {
  digitalWrite(13, HIGH); // acende
  delay(1000);            // espera 1 s
  digitalWrite(13, LOW);  // apaga
  delay(1000);
}
</code></pre>
<p>Perceba a <strong>sequência</strong>: acender &rarr; esperar &rarr; apagar &rarr; esperar,
repetida no <code>loop()</code>.</p>
HTML;

        $testar = <<<HTML
<h2>Testar</h2>
<p>Enviou o código e nada acendeu? Depure com calma:</p>
<ul><li>O LED está no sentido certo? Inverta as pernas.</li>
<li>O resistor está em série (no caminho da corrente)?</li>
<li>É o mesmo pino no código e no circuito?</li></ul>
<h2>Desafio de extensão</h2>
<p>Faça o LED dar <strong>três piscadas rápidas</strong> e depois uma pausa longa — o sinal de "socorro" de Orbis.</p>
<h2>Compartilhar</h2>
<p>Registre um vídeo de 15&nbsp;segundos do seu ponto de luz funcionando e conte, em uma frase,
o que você mudaria para usar isso com a sua turma.</p>
HTML;

        return [
            'titulo'    => 'Missão 1 — Acender Orbis',
            'descricao' => 'O primeiro ponto de luz volta a funcionar: um LED controlado pela placa.',
            'objetivo'  => 'Montar um circuito com LED e resistor e escrever um programa que o acende, apaga e faz piscar, '
                . 'compreendendo entradas, saídas e a execução sequencial de instruções.',
            'bncc'      => ['EF06CO02', 'EF06CO05'],
            'xp'        => 3,
            'aulas'     => [
                ['titulo' => 'Descobrir: o apagão de Orbis', 'duracao' => '10 min', 'html' => $descobrir],
                ['titulo' => 'Planejar e construir: o circuito', 'duracao' => '20 min', 'html' => $construir],
                $this->videoAula('acendendo o primeiro LED'),
                ['titulo' => 'Testar e compartilhar', 'duracao' => '15 min', 'html' => $testar],
            ],
            'quiz' => [
                'titulo' => 'Quiz — Acender Orbis',
                'descricao' => 'Três perguntas rápidas sobre o circuito e o código do primeiro ponto de luz.',
                'questoes' => [
                    ['enunciado' => 'Para que serve o resistor ligado em série com o LED?', 'alternativas' => [
                        ['Limitar a corrente para o LED não queimar', true],
                        ['Aumentar o brilho do LED', false],
                        ['Inverter a polaridade do LED', false],
                        ['Guardar energia para quando faltar luz', false],
                    ]],
                    ['enunciado' => 'O que a linha <code>pinMode(13, OUTPUT);</code> faz?', 'alternativas' => [
                        ['Define o pino 13 como saída (a placa controla a tensão nele)', true],
                        ['Lê o valor do sensor ligado ao pino 13', false],
                        ['Liga o LED imediatamente', false],
                        ['Espera 13 milissegundos', false],
                    ]],
                    ['enunciado' => 'O LED não acende. Qual verificação faz MAIS sentido primeiro?', 'alternativas' => [
                        ['Conferir a polaridade do LED e se é o mesmo pino no código e no circuito', true],
                        ['Trocar a placa por uma nova', false],
                        ['Aumentar o valor do <code>delay()</code>', false],
                        ['Remover o resistor do circuito', false],
                    ]],
                ],
            ],
        ];
    }

    private function missao2(): array
    {
        $descobrir = <<<HTML
<h2>O desafio</h2>
<p>Com a luz de volta, o trânsito de Orbis virou caos. O cruzamento central precisa de um
<strong>semáforo</strong>: verde, amarelo e vermelho, cada um com o seu tempo.</p>
<h2>Ideia-chave: estados</h2>
<p>Um semáforo é uma máquina de <strong>estados</strong>: VERDE &rarr; AMARELO &rarr; VERMELHO &rarr; VERDE...
O programa precisa saber em que estado está e qual vem depois — isso é uma <strong>decisão</strong>.</p>
HTML;

        $construir = <<<HTML
<h2>Circuito</h2>
<p>Três LEDs (verde em <code>D2</code>, amarelo em <code>D3</code>, vermelho em <code>D4</code>),
cada um com resistor de 220&nbsp;&ohm; para o GND.</p>
<h2>Programa</h2>
<pre data-arquivo="semaforo_logico.ino"><code class="language-cpp">int estado = 0;

void setup() {
  for (int p = 2; p &lt;= 4; p++) pinMode(p, OUTPUT);
}

void loop() {
  if (estado == 0) {          // VERDE
    acende(2); delay(4000);
  } else if (estado == 1) {   // AMARELO
    acende(3); delay(1500);
  } else {                    // VERMELHO
    acende(4); delay(4000);
  }
  estado = (estado + 1) % 3;  // proximo estado
}

void acende(int pino) {
  for (int p = 2; p &lt;= 4; p++) digitalWrite(p, p == pino ? HIGH : LOW);
}
</code></pre>
<p>O <code>if / else if / else</code> escolhe qual luz acender; <code>(estado + 1) % 3</code> avança para o próximo.</p>
HTML;

        $testar = <<<HTML
<h2>Testar</h2>
<p>Só uma luz acesa por vez? Os tempos batem com a vida real (amarelo mais curto)?</p>
<h2>Desafio de extensão</h2>
<p>Adicione um <strong>botão de pedestre</strong>: quando pressionado, o próximo ciclo fica mais tempo no vermelho para os carros.</p>
<h2>Compartilhar</h2>
<p>Explique, em 3 linhas, a diferença entre <em>sequência</em> e <em>seleção</em> usando o seu semáforo como exemplo.</p>
HTML;

        return [
            'titulo'    => 'Missão 2 — O semáforo lógico',
            'descricao' => 'Três luzes, tempos diferentes e a primeira decisão do programa.',
            'objetivo'  => 'Programar um semáforo com três LEDs usando temporização e estruturas de seleção (if/else), '
                . 'entendendo como o programa escolhe o próximo estado.',
            'bncc'      => ['EF06CO02', 'EF06CO03', 'EF09CO03'],
            'xp'        => 3,
            'aulas'     => [
                ['titulo' => 'Descobrir: o cruzamento de OrbiCity', 'duracao' => '10 min', 'html' => $descobrir],
                ['titulo' => 'Construir: temporização e if/else', 'duracao' => '25 min', 'html' => $construir],
                $this->videoAula('semáforo com Arduino e condicionais'),
                ['titulo' => 'Testar e compartilhar', 'duracao' => '15 min', 'html' => $testar],
            ],
            'quiz' => [
                'titulo' => 'Quiz — O semáforo lógico',
                'descricao' => 'Sobre estados, temporização e a estrutura de seleção.',
                'questoes' => [
                    ['enunciado' => 'Qual estrutura o programa usa para escolher qual LED acender a cada momento?', 'alternativas' => [
                        ['Seleção (if / else if / else)', true],
                        ['Apenas repetição (for)', false],
                        ['Apenas sequência de comandos', false],
                        ['Uma lista de números', false],
                    ]],
                    ['enunciado' => 'O que faz <code>estado = (estado + 1) % 3;</code>?', 'alternativas' => [
                        ['Faz o estado girar entre 0, 1 e 2 (volta a 0 depois do 2)', true],
                        ['Soma 3 ao estado a cada volta', false],
                        ['Zera o estado sempre', false],
                        ['Divide o tempo do semáforo por 3', false],
                    ]],
                    ['enunciado' => 'Pensar o semáforo como VERDE &rarr; AMARELO &rarr; VERMELHO &rarr; VERDE é pensar em...', 'alternativas' => [
                        ['uma máquina de estados / autômato', true],
                        ['uma planilha de dados', false],
                        ['um circuito sem programa', false],
                        ['um resistor de proteção', false],
                    ]],
                ],
            ],
        ];
    }

    private function missao3(): array
    {
        $descobrir = <<<HTML
<h2>O desafio</h2>
<p>As luzes de Orbis ficam acesas de dia à toa. A comunidade quer <strong>postes que acendem sozinhos</strong> quando escurece.</p>
<h2>Entrada analógica</h2>
<p>Até agora usamos saídas (LED). Agora entra uma <strong>entrada</strong>: o <strong>LDR</strong> é um
resistor que muda conforme a luz. Ligado num divisor de tensão, a placa lê um número de
<code>0</code> a <code>1023</code> em <code>analogRead()</code>.</p>
HTML;

        $construir = <<<HTML
<h2>Circuito</h2>
<p>LDR entre <code>5V</code> e o pino <code>A0</code>; resistor de 10&nbsp;k&ohm; entre <code>A0</code> e <code>GND</code>
(divisor de tensão). LED no <code>D9</code> com resistor de 220&nbsp;&ohm;.</p>
<h2>Programa</h2>
<pre data-arquivo="iluminacao_inteligente.ino"><code class="language-cpp">int LIMIAR = 400;  // ajuste testando

void setup() {
  pinMode(9, OUTPUT);
  Serial.begin(9600);
}

void loop() {
  int luz = analogRead(A0);
  Serial.println(luz);      // veja o valor no Monitor Serial

  if (luz &lt; LIMIAR) {       // esta escuro
    digitalWrite(9, HIGH);
  } else {
    digitalWrite(9, LOW);
  }
  delay(200);
}
</code></pre>
<p>O <strong>limiar</strong> é a fronteira da decisão. Tape o LDR com a mão e leia o valor no Monitor Serial para calibrar.</p>
HTML;

        $testar = <<<HTML
<h2>Testar</h2>
<p>A luz "treme" (liga/desliga) na penumbra? Isso é o valor oscilando em volta do limiar.
Aumente um pouco a diferença (histerese) ou o <code>delay()</code>.</p>
<h2>Desafio de extensão</h2>
<p>Faça o brilho do LED ser <em>proporcional</em> à escuridão usando <code>analogWrite()</code> e <code>map()</code>.</p>
<h2>Compartilhar</h2>
<p>Descreva a cadeia <strong>entrada &rarr; decisão &rarr; saída</strong> do seu poste inteligente.</p>
HTML;

        return [
            'titulo'    => 'Missão 3 — Iluminação inteligente',
            'descricao' => 'A luz da rua acende sozinha quando escurece.',
            'objetivo'  => 'Ler um sensor de luz (LDR) com entrada analógica, comparar o valor com um limiar e acionar o LED '
                . 'automaticamente — o primeiro sistema que reage ao ambiente.',
            'bncc'      => ['EF06CO05', 'EF06CO03', 'EF09CO03'],
            'xp'        => 4,
            'aulas'     => [
                ['titulo' => 'Descobrir: energia não se desperdiça', 'duracao' => '10 min', 'html' => $descobrir],
                ['titulo' => 'Construir: LDR, limiar e decisão', 'duracao' => '25 min', 'html' => $construir],
                $this->videoAula('sensor de luz (LDR) com Arduino'),
                ['titulo' => 'Testar e compartilhar', 'duracao' => '15 min', 'html' => $testar],
            ],
            'quiz' => [
                'titulo' => 'Quiz — Iluminação inteligente',
                'descricao' => 'Sensor, leitura analógica e limiar de decisão.',
                'questoes' => [
                    ['enunciado' => 'O que <code>analogRead(A0)</code> devolve?', 'alternativas' => [
                        ['Um número (0 a 1023) proporcional à tensão no pino A0', true],
                        ['Apenas 0 ou 1', false],
                        ['O texto "claro" ou "escuro"', false],
                        ['O tempo desde que a placa ligou', false],
                    ]],
                    ['enunciado' => 'No programa, qual é o papel da variável <code>LIMIAR</code>?', 'alternativas' => [
                        ['É a fronteira que separa "está escuro" de "está claro" na decisão', true],
                        ['É o pino onde o LED está ligado', false],
                        ['É o brilho máximo do LED', false],
                        ['É o número de vezes que o loop roda', false],
                    ]],
                    ['enunciado' => 'A luz fica piscando na penumbra. Causa mais provável?', 'alternativas' => [
                        ['A leitura do sensor oscila em torno do limiar', true],
                        ['O LED está queimado', false],
                        ['O pino foi definido como entrada', false],
                        ['O resistor de 220 &ohm; é grande demais', false],
                    ]],
                ],
            ],
        ];
    }

    private function missao4(): array
    {
        $planejar = <<<HTML
<h2>O desafio final</h2>
<p>Orbis quer uma <strong>rede</strong>: um poste inteligente na praça, um semáforo no cruzamento
e a luz de emergência do hospital — tudo na mesma placa.</p>
<h2>Decompor</h2>
<p>Não copie/cole o código três vezes. Quebre o problema em <strong>funções</strong> reutilizáveis:
<code>posteInteligente(pinoLDR, pinoLED)</code>, <code>semaforo(...)</code>, <code>emergencia(pino)</code>.
Isso é <strong>decomposição</strong> e <strong>reúso</strong>.</p>
HTML;

        $construir = <<<HTML
<h2>Esqueleto do projeto</h2>
<pre data-arquivo="rede_de_luz_orbis.ino"><code class="language-cpp">void setup() {
  pinMode(9, OUTPUT);   // poste
  pinMode(6, OUTPUT);   // emergencia
  for (int p = 2; p &lt;= 4; p++) pinMode(p, OUTPUT); // semaforo
}

void loop() {
  posteInteligente(A0, 9);
  emergencia(6);
  passoSemaforo();
}

void posteInteligente(int ldr, int led) {
  digitalWrite(led, analogRead(ldr) &lt; 400 ? HIGH : LOW);
}
</code></pre>
<p>Cada função resolve <em>um</em> pedaço. O <code>loop()</code> vira um resumo legível do sistema.</p>
HTML;

        $testar = <<<HTML
<h2>Testar</h2>
<p>Teste cada função sozinha antes de juntar. Anote os bugs que encontrou e como corrigiu — isso é <strong>depuração</strong>.</p>
<h2>Documentar</h2>
<p>Monte uma página do projeto com: problema, ideia, foto do circuito, o código comentado,
o que funcionou e o que ficou para melhorar.</p>
<h2>Compartilhar — Orbi Maker Expo</h2>
<p>Prepare uma demonstração de 3 minutos da rede de luz de Orbis e uma proposta de como levar
esse projeto para a sua turma, ligada a habilidades da BNCC Computação.</p>
HTML;

        return [
            'titulo'    => 'Missão 4 — A rede de luz de Orbis',
            'descricao' => 'Projeto integrador: vários pontos, uma função só e a apresentação para a comunidade.',
            'objetivo'  => 'Integrar as três missões num sistema com múltiplos pontos de luz, organizando o código por '
                . 'decomposição e reúso (funções), e documentar o projeto para a comunidade.',
            'bncc'      => ['EF06CO04', 'EF07CO05', 'EF07CO02', 'EF07CO11'],
            'xp'        => 5,
            'aulas'     => [
                ['titulo' => 'Descobrir e planejar: a cidade inteira', 'duracao' => '15 min', 'html' => $planejar],
                ['titulo' => 'Construir: funções que se repetem', 'duracao' => '30 min', 'html' => $construir],
                $this->videoAula('organizando o código em funções'),
                ['titulo' => 'Testar, documentar e compartilhar', 'duracao' => '20 min', 'html' => $testar],
            ],
            'quiz' => [
                'titulo' => 'Quiz — A rede de luz de Orbis',
                'descricao' => 'Decomposição, reúso e depuração no projeto integrador.',
                'questoes' => [
                    ['enunciado' => 'Por que separar o código em funções como <code>posteInteligente()</code>?', 'alternativas' => [
                        ['Para decompor o problema e reusar a mesma solução em vários pontos', true],
                        ['Porque o Arduino exige uma função por LED', false],
                        ['Para o programa rodar mais rápido, sempre', false],
                        ['Para não precisar de resistores', false],
                    ]],
                    ['enunciado' => 'Qual é a melhor estratégia de teste do projeto integrador?', 'alternativas' => [
                        ['Testar cada função isoladamente e só depois integrar tudo', true],
                        ['Montar tudo de uma vez e ligar', false],
                        ['Testar só no dia da apresentação', false],
                        ['Remover os quizzes para ganhar tempo', false],
                    ]],
                    ['enunciado' => 'Registrar os erros encontrados e como foram corrigidos é um exercício de...', 'alternativas' => [
                        ['depuração / análise crítica do programa', true],
                        ['aumento de brilho do LED', false],
                        ['divisão de tensão', false],
                        ['temporização com delay()', false],
                    ]],
                ],
            ],
        ];
    }
}
