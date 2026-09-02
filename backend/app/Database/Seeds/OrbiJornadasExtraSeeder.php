<?php

namespace App\Database\Seeds;

use App\Models\JornadaModel;
use CodeIgniter\Database\Seeder;

/**
 * Jornadas extras da jornada Orbis (demonstração — não roda em produção).
 *
 *   OrbiCity · Parte 2 — Sinais e sons da cidade   (iniciante,   2 missões)
 *   OrbiCity · Parte 3 — Trânsito que pensa         (intermediário, 2 missões)
 *   OrbiFarm · Parte 1 — Água na medida certa       (iniciante,   2 missões)
 *
 * O nome de cada jornada carrega a ordem sugerida ("Parte N"), então o professor
 * vê a sequência já no catálogo, sem depender de um campo de ordenação.
 * A Parte 1 da OrbiCity é a jornada "OrbiCity · Parte 1 — Energia e iluminação"
 * (OrbiCitySeeder).
 *
 * Mesma anatomia da OrbiCity: 1 missão; cada missão tem
 * Descobrir (texto) · Planejar/Construir (texto) · Assista (vídeo) ·
 * Testar/Compartilhar (texto) + 1 quiz. Progressão linear no front.
 *
 * Idempotente: apaga cada jornada (pelo slug) e sua árvore antes de recriar.
 * Uso: php spark db:seed OrbiJornadasExtraSeeder   (ou via DemoOrbiSeeder)
 */
class OrbiJornadasExtraSeeder extends Seeder
{
    /** Vídeo "emprestado" (placeholder) — trocar por vídeo próprio depois. */
    private const VIDEO_YT = 'https://www.youtube.com/watch?v=zJ-LqeX_fLU';

    public function run()
    {
        if (ENVIRONMENT === 'production') {
            throw new \RuntimeException('OrbiJornadasExtraSeeder não roda em produção.');
        }

        $db = $this->db;

        $autorId = (int) ($db->table('users')->where('email', 'professor@orbimaker.com.br')
            ->get()->getRowArray()['id'] ?? 0);
        if (!$autorId) {
            throw new \RuntimeException('Rode o OrbiCitySeeder antes (usuário professor de demonstração ausente).');
        }

        $areaId  = (int) ($db->table('area_conhecimento')->where('area', 'Computação')->get()->getRowArray()['id']
            ?? $db->table('area_conhecimento')->get()->getRowArray()['id']);
        $etapaId = (int) ($db->table('etapa_ensino')->where('etapa', 'Ensino Fundamental')->get()->getRowArray()['id']
            ?? $db->table('etapa_ensino')->get()->getRowArray()['id']);

        foreach ($this->jornadas() as $t) {
            $this->limparJornada($db, $t['slug']);

            $jornadaModel = new JornadaModel();
            $jornadaModel->insert([
                'titulo'               => $t['titulo'],
                'descricao'            => $t['descricao'],
                'area_conhecimento_id' => $areaId,
                'etapa_ensino_id'      => $etapaId,
                'regiao'               => $t['regiao'],
                'nivel'                => $t['nivel'],
                'criado_por'           => $autorId,
                'slug'                 => $t['slug'],
                'area_color'           => $t['area_color'],
                'publicada'            => 1,
                'restrita'             => 0,
                'duracao'              => $t['duracao'],
                'capa_url'             => $t['capa_url'] ?? null,
            ]);
            $jornadaId = (int) $jornadaModel->getInsertID();

            foreach ($t['missoes'] as $ordem => $missao) {
                $missaoId = $this->inserirMissao($db, $jornadaId, $ordem + 1, $missao);
                foreach ($missao['aulas'] as $ordemAula => $aula) {
                    $this->inserirMaterial($db, $missaoId, $ordemAula + 1, $aula);
                }
                $this->inserirQuiz($db, $missaoId, $missao['quiz']);
            }

            echo "OrbiJornadasExtraSeeder: '{$t['titulo']}' — " . count($t['missoes']) . " missões.\n";
        }
    }

    // ─────────────────────────────────────────────────────────────────
    //  Infra (espelha o OrbiCitySeeder)
    // ─────────────────────────────────────────────────────────────────

    private function limparJornada($db, string $slug): void
    {
        $jornada = $db->table('jornadas')->where('slug', $slug)->get()->getRowArray();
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
            'nota_minima'    => 7.00,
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
            'tipo'      => 'video',
            'titulo'    => 'Assista: ' . $tema,
            'duracao'   => '12 min',
            'url'       => self::VIDEO_YT,
            'descricao' => 'Vídeo de apoio (material emprestado — placeholder).',
        ];
    }

    // ─────────────────────────────────────────────────────────────────
    //  Catálogo das jornadas extras
    // ─────────────────────────────────────────────────────────────────

    private function jornadas(): array
    {
        return [
            [
                'titulo'     => 'OrbiCity · Parte 2 — Sinais e sons da cidade',
                'slug'       => 'orbicity-parte-2',
                'regiao'     => 'orbicity',
                'nivel'      => 'iniciante',
                'area_color' => 'purple',
                'duracao'    => '3h',
                'capa_url'   => 'capa-orbicity-parte-2.webp',
                'descricao'  => 'OrbiCity já tem luz, mas continua muda. Nesta parte da jornada o professor dá voz à '
                    . 'cidade: dois ciclos do Método Orbi Maker com buzzer, notas musicais e um botão de emergência que '
                    . 'faz a cidade avisar quando algo acontece. Continuação da Parte 1 (Energia e iluminação).',
                'missoes'    => [$this->p2m1(), $this->p2m2()],
            ],
            [
                'titulo'     => 'OrbiCity · Parte 3 — Trânsito que pensa',
                'slug'       => 'orbicity-parte-3',
                'regiao'     => 'orbicity',
                'nivel'      => 'intermediario',
                'area_color' => 'purple',
                'duracao'    => '4h',
                'capa_url'   => 'capa-orbicity-parte-3.webp',
                'descricao'  => 'O semáforo da Parte 1 tem tempo fixo — ele não olha para a rua. Aqui o professor ensina '
                    . 'a cidade a contar veículos com um sensor e a decidir a hora do verde com base no que está '
                    . 'acontecendo, usando tempo sem travar o programa (millis) e lógica composta. Fecha a jornada de OrbiCity.',
                'missoes'    => [$this->p3m1(), $this->p3m2()],
            ],
            [
                'titulo'     => 'OrbiFarm · Parte 1 — Água na medida certa',
                'slug'       => 'orbifarm-parte-1',
                'regiao'     => 'orbifarm',
                'nivel'      => 'iniciante',
                'area_color' => 'green',
                'duracao'    => '3h',
                'descricao'  => 'A horta de OrbiFarm seca no sol e afoga na chuva. Primeira parada da região: o professor '
                    . 'aprende a ler a umidade do solo, calibrar o sensor e construir uma rega automática que liga a bomba '
                    . 'só quando a terra precisa — com histerese para não ficar ligando e desligando à toa.',
                'missoes'    => [$this->farmM1(), $this->farmM2()],
            ],
        ];
    }

    // ── OrbiCity Parte 2 · Missão 1 ──────────────────────────────────

    private function p2m1(): array
    {
        $descobrir = <<<HTML
<h2>O desafio</h2>
<p>OrbiCity voltou a enxergar, mas ninguém <em>ouve</em> a cidade. Sem som, não há alarme de incêndio,
nem aviso de travessia, nem a sirene que chama a brigada. A comunidade quer, primeiro, provar que
consegue fazer a cidade <strong>emitir um som sob controle</strong>.</p>
<h2>Como um buzzer faz som</h2>
<p>O <strong>buzzer piezoelétrico</strong> vibra quando recebe um sinal que liga e desliga muito rápido.
Quantas vezes por segundo ele liga/desliga é a <strong>frequência</strong>, medida em hertz (Hz) — e a
frequência é o que o ouvido percebe como <em>grave</em> ou <em>agudo</em>. No Arduino, a função
<code>tone(pino, frequencia)</code> gera esse sinal para a gente.</p>
<p>Uma melodia, então, é só uma <strong>lista de frequências</strong> tocadas em sequência, cada uma
por um tempo.</p>
HTML;

        $construir = <<<HTML
<h2>Componentes</h2>
<ul><li>1 placa (Arduino Uno/Nano)</li><li>1 buzzer piezo</li><li>2 jumpers</li>
<li>(opcional) 1 resistor de 100&nbsp;&ohm; em série para baixar o volume</li></ul>
<h2>Ligação</h2>
<ol><li>Um terminal do buzzer &rarr; pino <code>D8</code>.</li>
<li>Outro terminal do buzzer &rarr; <code>GND</code>.</li></ol>
<h2>Programa: a sirene de Orbis</h2>
<pre data-arquivo="sirene_orbis.ino"><code class="language-cpp">const int BUZZER = 8;

// frequencias (Hz) e duracoes (ms) — dois "sons" alternados
int notas[]    = { 440, 660, 440, 660 };
int duracoes[] = { 300, 300, 300, 300 };
int total = 4;

void setup() {
  pinMode(BUZZER, OUTPUT);
}

void loop() {
  for (int i = 0; i &lt; total; i++) {
    tone(BUZZER, notas[i]);   // liga o som nessa frequencia
    delay(duracoes[i]);       // segura pelo tempo da nota
    noTone(BUZZER);           // silencio
    delay(40);                // respiro entre as notas
  }
  delay(1000);                // pausa antes de repetir
}
</code></pre>
<p>Repare no <strong>array</strong>: <code>notas[]</code> e <code>duracoes[]</code> guardam a música,
e o <code>for</code> percorre as duas listas <em>ao mesmo tempo</em> usando o mesmo índice <code>i</code>.</p>
HTML;

        $testar = <<<HTML
<h2>Testar</h2>
<ul><li>Não saiu som? Confira se o buzzer é <em>ativo</em> (tem tom próprio) ou <em>passivo</em> —
o código de <code>tone()</code> é para o <strong>passivo</strong>.</li>
<li>Som fraco? Tire o resistor de série, ou aproxime as frequências de 2&nbsp;kHz (onde o piezo rende mais).</li>
<li>Trocou a ordem das notas e a melodia mudou? Então você entendeu o array.</li></ul>
<h2>Desafio de extensão</h2>
<p>Escreva as notas de uma frase curta de música conhecida (ex.: "parabéns") preenchendo
<code>notas[]</code> e <code>duracoes[]</code>. Aumente <code>total</code> conforme o número de notas.</p>
<h2>Compartilhar</h2>
<p>Grave 15&nbsp;segundos do seu buzzer tocando e explique, em uma frase, o que é <strong>frequência</strong>
para um colega que nunca ouviu esse termo.</p>
HTML;

        return [
            'titulo'    => 'Missão 1 — A voz de OrbiCity',
            'descricao' => 'Um buzzer, uma lista de notas e a primeira melodia controlada pela placa.',
            'objetivo'  => 'Gerar som com um buzzer usando tone(), compreender frequência como grave/agudo e usar arrays '
                . 'para guardar uma sequência de notas percorrida com um laço for.',
            'bncc'      => ['EF06CO02', 'EF06CO05'],
            'xp'        => 3,
            'aulas'     => [
                ['titulo' => 'Descobrir: a cidade muda', 'duracao' => '10 min', 'html' => $descobrir],
                ['titulo' => 'Planejar e construir: buzzer e arrays', 'duracao' => '20 min', 'html' => $construir],
                $this->videoAula('tocando notas com buzzer e a função tone()'),
                ['titulo' => 'Testar e compartilhar', 'duracao' => '15 min', 'html' => $testar],
            ],
            'quiz' => [
                'titulo'    => 'Quiz — A voz de OrbiCity',
                'descricao' => 'Frequência, a função tone() e o uso de arrays.',
                'questoes'  => [
                    ['enunciado' => 'O que muda no som quando aumentamos a <strong>frequência</strong> passada para <code>tone()</code>?', 'alternativas' => [
                        ['O som fica mais agudo', true],
                        ['O som fica mais grave', false],
                        ['O som fica mais alto (volume), sem mudar o tom', false],
                        ['Nada muda; frequência só afeta a duração', false],
                    ]],
                    ['enunciado' => 'Para que servem os arrays <code>notas[]</code> e <code>duracoes[]</code> no programa?', 'alternativas' => [
                        ['Guardar a sequência da música: cada posição é uma nota e o seu tempo', true],
                        ['Definir os pinos de entrada da placa', false],
                        ['Aumentar o volume do buzzer', false],
                        ['Substituir a função <code>tone()</code>', false],
                    ]],
                    ['enunciado' => 'No laço <code>for (int i = 0; i &lt; total; i++)</code>, qual é o papel do <code>i</code>?', 'alternativas' => [
                        ['É o índice que aponta para a mesma posição nos dois arrays a cada volta', true],
                        ['É a frequência da nota atual', false],
                        ['É o tempo total da música', false],
                        ['É o número do pino do buzzer', false],
                    ]],
                ],
            ],
        ];
    }

    // ── OrbiCity Parte 2 · Missão 2 ──────────────────────────────────

    private function p2m2(): array
    {
        $descobrir = <<<HTML
<h2>O desafio</h2>
<p>Som sozinho não basta: OrbiCity precisa de um <strong>botão de emergência</strong> na praça. Quando
alguém aperta, a cidade responde na hora — a sirene toca e uma luz vermelha pisca — e para quando solta.</p>
<h2>Ideia-chave: entrada digital</h2>
<p>Até agora a placa só <em>falava</em> (saídas). Um botão é uma <strong>entrada</strong>: a placa
<em>pergunta</em> "está apertado?" com <code>digitalRead(pino)</code>, que devolve <code>HIGH</code> ou
<code>LOW</code>. Para o valor não ficar "solto" quando o botão está livre, usamos o resistor interno
da placa com <code>pinMode(pino, INPUT_PULLUP)</code> — aí <strong>solto = HIGH</strong> e
<strong>apertado = LOW</strong>.</p>
HTML;

        $construir = <<<HTML
<h2>Circuito</h2>
<ul><li>Botão entre o pino <code>D2</code> e o <code>GND</code>.</li>
<li>Buzzer no <code>D8</code> (como na Missão 1).</li>
<li>LED vermelho no <code>D9</code> com resistor de 220&nbsp;&ohm; para o <code>GND</code>.</li></ul>
<h2>Programa</h2>
<pre data-arquivo="botao_emergencia.ino"><code class="language-cpp">const int BOTAO   = 2;
const int BUZZER  = 8;
const int LED     = 9;

void setup() {
  pinMode(BOTAO, INPUT_PULLUP);  // solto = HIGH, apertado = LOW
  pinMode(BUZZER, OUTPUT);
  pinMode(LED, OUTPUT);
}

void loop() {
  bool apertado = (digitalRead(BOTAO) == LOW);

  if (apertado) {
    tone(BUZZER, 880);
    digitalWrite(LED, HIGH);
    delay(150);
    noTone(BUZZER);
    digitalWrite(LED, LOW);
    delay(150);                   // pisca enquanto segura
  } else {
    noTone(BUZZER);
    digitalWrite(LED, LOW);       // tudo desligado
  }
}
</code></pre>
<p>O <code>if (apertado) { ... } else { ... }</code> é uma <strong>decisão</strong>: a cidade faz uma
coisa quando o botão está pressionado e outra quando não está.</p>
HTML;

        $testar = <<<HTML
<h2>Testar</h2>
<ul><li>Buzzer toca sozinho sem apertar nada? O botão pode estar ligado no pino errado, ou faltou o
<code>INPUT_PULLUP</code>.</li>
<li>Às vezes "não pega" o toque? É o <strong>repique</strong> (bounce) do contato. Um
<code>delay(20)</code> logo após detectar o aperto já ajuda.</li></ul>
<h2>Desafio de extensão</h2>
<p>Faça o alarme <strong>travar ligado</strong>: uma vez apertado, ele continua tocando mesmo depois de
soltar, até você apertar de novo para desarmar (guarde o estado numa variável <code>bool armado</code>).</p>
<h2>Compartilhar</h2>
<p>Desenhe a cadeia <strong>entrada &rarr; decisão &rarr; saídas</strong> do seu botão de emergência e
explique onde entra o <code>if / else</code>.</p>
HTML;

        return [
            'titulo'    => 'Missão 2 — O botão que a cidade escuta',
            'descricao' => 'Uma entrada digital, uma decisão e a cidade reagindo a quem aperta o botão.',
            'objetivo'  => 'Ler um botão com digitalRead() e INPUT_PULLUP, acionar buzzer e LED dentro de um if/else e '
                . 'reconhecer o repique de contato como um problema real a tratar.',
            'bncc'      => ['EF06CO02', 'EF06CO03', 'EF09CO03'],
            'xp'        => 4,
            'aulas'     => [
                ['titulo' => 'Descobrir: a praça precisa avisar', 'duracao' => '10 min', 'html' => $descobrir],
                ['titulo' => 'Construir: botão, if/else e saídas', 'duracao' => '25 min', 'html' => $construir],
                $this->videoAula('lendo um botão com INPUT_PULLUP'),
                ['titulo' => 'Testar e compartilhar', 'duracao' => '15 min', 'html' => $testar],
            ],
            'quiz' => [
                'titulo'    => 'Quiz — O botão que a cidade escuta',
                'descricao' => 'Entrada digital, INPUT_PULLUP e a estrutura de decisão.',
                'questoes'  => [
                    ['enunciado' => 'Com <code>pinMode(BOTAO, INPUT_PULLUP)</code>, o que <code>digitalRead()</code> devolve com o botão <strong>solto</strong>?', 'alternativas' => [
                        ['HIGH', true],
                        ['LOW', false],
                        ['Um número de 0 a 1023', false],
                        ['O texto "solto"', false],
                    ]],
                    ['enunciado' => 'Qual estrutura o programa usa para fazer uma coisa ao apertar e outra ao soltar?', 'alternativas' => [
                        ['Seleção com <code>if / else</code>', true],
                        ['Repetição com <code>for</code>', false],
                        ['Um array de notas', false],
                        ['A função <code>tone()</code>', false],
                    ]],
                    ['enunciado' => 'O toque às vezes "falha" ou dispara duas vezes num aperto só. O nome disso é...', 'alternativas' => [
                        ['repique (bounce) do contato do botão', true],
                        ['curto-circuito', false],
                        ['divisor de tensão', false],
                        ['sobrecarga do buzzer', false],
                    ]],
                ],
            ],
        ];
    }

    // ── OrbiCity Parte 3 · Missão 1 ──────────────────────────────────

    private function p3m1(): array
    {
        $descobrir = <<<HTML
<h2>O desafio</h2>
<p>O semáforo da Parte 1 tem tempo fixo: fica 4&nbsp;segundos no verde mesmo às 3&nbsp;da manhã, com a
rua vazia. Para o trânsito de OrbiCity <em>pensar</em>, ele precisa primeiro <strong>enxergar</strong> os
carros. Nesta missão você constrói o contador de veículos.</p>
<h2>Sensor de distância</h2>
<p>O <strong>HC-SR04</strong> (ultrassônico) manda um "clique" que não ouvimos e cronometra o eco de
volta. Distância = (tempo do eco &times; velocidade do som) &divide; 2. No Arduino, medimos o tempo do
eco com <code>pulseIn(ECHO, HIGH)</code>.</p>
<h2>Ideia-chave: detecção de borda</h2>
<p>Se a gente contar "1" toda vez que a distância for pequena, um carro parado vira 5000 carros. O certo
é contar só quando a leitura <strong>muda</strong> de "via livre" para "tem carro" — a <strong>borda</strong>
do evento. Guardamos o estado anterior numa variável e comparamos.</p>
HTML;

        $construir = <<<HTML
<h2>Circuito</h2>
<ul><li>HC-SR04: <code>VCC</code>&rarr;5V, <code>GND</code>&rarr;GND, <code>TRIG</code>&rarr;<code>D6</code>,
<code>ECHO</code>&rarr;<code>D7</code>.</li>
<li>(Reaproveite os 3 LEDs do semáforo da Parte 1 — eles voltam na Missão 2.)</li></ul>
<h2>Programa</h2>
<pre data-arquivo="contador_de_carros.ino"><code class="language-cpp">const int TRIG = 6, ECHO = 7;
const int LIMITE_CM = 15;   // mais perto que isso = "tem carro"

long carros = 0;
bool tinhaCarro = false;    // estado anterior

long medirCm() {
  digitalWrite(TRIG, LOW);  delayMicroseconds(2);
  digitalWrite(TRIG, HIGH); delayMicroseconds(10);
  digitalWrite(TRIG, LOW);
  long us = pulseIn(ECHO, HIGH, 30000);   // tempo do eco (us)
  return us / 58;                          // us -> cm
}

void setup() {
  pinMode(TRIG, OUTPUT);
  pinMode(ECHO, INPUT);
  Serial.begin(9600);
}

void loop() {
  long cm = medirCm();
  bool temCarro = (cm &gt; 0 &amp;&amp; cm &lt; LIMITE_CM);

  if (temCarro &amp;&amp; !tinhaCarro) {   // BORDA: passou de livre -> ocupado
    carros++;
    Serial.print("Carro #"); Serial.println(carros);
  }
  tinhaCarro = temCarro;           // memoriza para a proxima volta
  delay(60);
}
</code></pre>
<p>O coração da missão é <code>if (temCarro &amp;&amp; !tinhaCarro)</code>: só conta na <strong>transição</strong>.</p>
HTML;

        $testar = <<<HTML
<h2>Testar</h2>
<ul><li>Conta demais? Aumente o <code>delay()</code> ou exija duas leituras seguidas de "tem carro"
antes de contar.</li>
<li>Não conta? Veja no Monitor Serial se <code>medirCm()</code> devolve valores coerentes ao aproximar a mão.</li>
<li>Passe a mão devagar e depois rápido: o contador sobe <strong>uma</strong> vez em cada passagem?</li></ul>
<h2>Desafio de extensão</h2>
<p>Meça também o <strong>tempo desde o último carro</strong> com <code>millis()</code>. Se passar mais de
20&nbsp;segundos sem ninguém, imprima "via vazia" — essa informação abre a Missão 2.</p>
<h2>Compartilhar</h2>
<p>Explique, com o seu contador como exemplo, por que "detectar a borda" é diferente de "detectar o estado".</p>
HTML;

        return [
            'titulo'    => 'Missão 1 — Contando o trânsito',
            'descricao' => 'Um sensor de distância e a contagem de veículos por detecção de borda.',
            'objetivo'  => 'Ler distância com um sensor ultrassônico (pulseIn), transformar a leitura numa condição '
                . 'booleana e contar eventos apenas na transição de estado (borda), guardando o estado anterior.',
            'bncc'      => ['EF06CO05', 'EF06CO03', 'EF09CO03'],
            'xp'        => 4,
            'aulas'     => [
                ['titulo' => 'Descobrir: o semáforo que não olha a rua', 'duracao' => '12 min', 'html' => $descobrir],
                ['titulo' => 'Construir: sensor, condição e borda', 'duracao' => '30 min', 'html' => $construir],
                $this->videoAula('sensor ultrassônico HC-SR04 com Arduino'),
                ['titulo' => 'Testar e compartilhar', 'duracao' => '18 min', 'html' => $testar],
            ],
            'quiz' => [
                'titulo'    => 'Quiz — Contando o trânsito',
                'descricao' => 'Sensor de distância, condição booleana e detecção de borda.',
                'questoes'  => [
                    ['enunciado' => 'Por que o programa guarda a variável <code>tinhaCarro</code> (o estado anterior)?', 'alternativas' => [
                        ['Para contar só quando a leitura muda de "livre" para "ocupado" (a borda)', true],
                        ['Para deixar o sensor mais preciso', false],
                        ['Para economizar energia da placa', false],
                        ['Para acender o LED verde do semáforo', false],
                    ]],
                    ['enunciado' => 'O que a condição <code>temCarro &amp;&amp; !tinhaCarro</code> representa?', 'alternativas' => [
                        ['"Agora tem carro e no instante anterior não tinha" — ou seja, chegou um carro', true],
                        ['"Tem carro há muito tempo parado"', false],
                        ['"Nunca passou nenhum carro"', false],
                        ['"O sensor está desligado"', false],
                    ]],
                    ['enunciado' => 'Um carro fica parado em frente ao sensor. Sem detecção de borda, o que acontece com o contador?', 'alternativas' => [
                        ['Ele dispara sem parar, contando o mesmo carro milhares de vezes', true],
                        ['Ele conta exatamente 1 e para', false],
                        ['Ele zera', false],
                        ['Ele conta de forma correta mesmo assim', false],
                    ]],
                ],
            ],
        ];
    }

    // ── OrbiCity Parte 3 · Missão 2 ──────────────────────────────────

    private function p3m2(): array
    {
        $descobrir = <<<HTML
<h2>O desafio final de OrbiCity</h2>
<p>Agora o semáforo <strong>decide</strong>: se um carro está esperando no vermelho <em>e</em> a via
principal está sem movimento há um tempo, ele <strong>adianta o verde</strong> para quem espera. Fora
disso, segue o ciclo normal.</p>
<h2>Ideia-chave: tempo sem travar (millis)</h2>
<p><code>delay(4000)</code> <em>congela</em> o programa — durante a espera ele não consegue ler sensor
nenhum. A saída é o <code>millis()</code>, que devolve há quantos milissegundos a placa está ligada.
Guardamos "quando começou" e perguntamos, a cada volta, <code>if (millis() - inicio &gt;= 4000)</code>.
Assim o loop continua vivo e o sensor continua sendo lido.</p>
<h2>Ideia-chave: lógica composta</h2>
<p>A decisão junta condições: <code>carroEsperando &amp;&amp; viaPrincipalVazia</code>. O <code>&amp;&amp;</code>
("e") só é verdadeiro quando <strong>as duas</strong> são; o <code>||</code> ("ou") basta uma.</p>
HTML;

        $construir = <<<HTML
<h2>Circuito</h2>
<ul><li>Semáforo: LEDs verde <code>D2</code>, amarelo <code>D3</code>, vermelho <code>D4</code>
(resistores de 220&nbsp;&ohm;).</li>
<li>Sensor da via principal: HC-SR04 em <code>D6</code>/<code>D7</code> (Missão 1).</li>
<li>Botão "estou esperando" da via secundária no <code>D5</code> (<code>INPUT_PULLUP</code>).</li></ul>
<h2>Esqueleto do programa</h2>
<pre data-arquivo="transito_que_pensa.ino"><code class="language-cpp">unsigned long entrouNoEstado = 0;
int estado = 0;            // 0=VERDE principal, 1=AMARELO, 2=VERMELHO
unsigned long ultimoCarro = 0;

void loop() {
  long cm = medirCm();
  if (cm &gt; 0 &amp;&amp; cm &lt; 15) ultimoCarro = millis();

  bool viaPrincipalVazia = (millis() - ultimoCarro &gt; 8000);
  bool carroEsperando    = (digitalRead(5) == LOW);
  unsigned long noEstado = millis() - entrouNoEstado;

  if (estado == 0) {                         // VERDE principal
    setLuzes(HIGH, LOW, LOW);
    bool tempoMinimo = noEstado &gt;= 3000;
    if (tempoMinimo &amp;&amp; carroEsperando &amp;&amp; viaPrincipalVazia) trocar(1);
    else if (noEstado &gt;= 8000) trocar(1);
  } else if (estado == 1) {                  // AMARELO
    setLuzes(LOW, HIGH, LOW);
    if (noEstado &gt;= 1500) trocar(2);
  } else {                                   // VERMELHO (secundaria passa)
    setLuzes(LOW, LOW, HIGH);
    if (noEstado &gt;= 4000) trocar(0);
  }
}

void trocar(int novo) { estado = novo; entrouNoEstado = millis(); }
</code></pre>
<p>Compare com a Parte 1: mesma máquina de estados, mas as trocas agora dependem de
<strong>sensor + tempo + botão</strong>, não só de <code>delay()</code>.</p>
HTML;

        $testar = <<<HTML
<h2>Testar</h2>
<ul><li>O verde nunca adianta? Verifique <code>viaPrincipalVazia</code> no Monitor Serial — talvez o
sensor esteja "vendo" algo parado e resetando <code>ultimoCarro</code> sempre.</li>
<li>O semáforo "pula" o amarelo? Todo estado precisa de um tempo mínimo antes de trocar.</li>
<li>Force os dois casos: rua vazia + botão apertado (deve adiantar) e rua movimentada + botão
apertado (não deve adiantar).</li></ul>
<h2>Desafio de extensão</h2>
<p>Adicione um <strong>teto de justiça</strong>: a via secundária nunca espera mais de 30&nbsp;segundos,
mesmo com trânsito intenso na principal.</p>
<h2>Compartilhar — Fecho da jornada de OrbiCity</h2>
<p>Monte a página do projeto reunindo as três partes (luz, som, trânsito) e prepare uma demonstração de
3&nbsp;minutos ligando cada missão a uma habilidade da BNCC Computação.</p>
HTML;

        return [
            'titulo'    => 'Missão 2 — O verde que decide',
            'descricao' => 'millis(), lógica composta e uma máquina de estados que reage ao trânsito real.',
            'objetivo'  => 'Substituir delay() por millis() para não travar o loop, combinar condições com && e || e '
                . 'evoluir a máquina de estados do semáforo para decidir a troca de sinal com base em sensor, tempo e botão.',
            'bncc'      => ['EF06CO03', 'EF06CO04', 'EF09CO03', 'EF07CO05'],
            'xp'        => 5,
            'aulas'     => [
                ['titulo' => 'Descobrir: millis() e o "e" lógico', 'duracao' => '15 min', 'html' => $descobrir],
                ['titulo' => 'Construir: a máquina de estados que pensa', 'duracao' => '35 min', 'html' => $construir],
                $this->videoAula('millis() vs delay() no Arduino'),
                ['titulo' => 'Testar e fechar a jornada', 'duracao' => '20 min', 'html' => $testar],
            ],
            'quiz' => [
                'titulo'    => 'Quiz — O verde que decide',
                'descricao' => 'millis(), operadores lógicos e máquina de estados com tempo.',
                'questoes'  => [
                    ['enunciado' => 'Por que trocar <code>delay(4000)</code> por uma verificação com <code>millis()</code>?', 'alternativas' => [
                        ['Porque <code>delay()</code> congela o programa e ele para de ler os sensores durante a espera', true],
                        ['Porque <code>millis()</code> deixa os LEDs mais brilhantes', false],
                        ['Porque <code>delay()</code> não funciona em número maior que 1000', false],
                        ['Não há diferença prática entre os dois', false],
                    ]],
                    ['enunciado' => 'A troca só deve ocorrer se houver carro esperando <strong>E</strong> a via principal estiver vazia. Qual operador usar?', 'alternativas' => [
                        ['<code>&amp;&amp;</code> (e) — precisa das duas condições verdadeiras', true],
                        ['<code>||</code> (ou) — basta uma condição', false],
                        ['<code>!</code> (não) — inverte a condição', false],
                        ['<code>%</code> (resto) — para alternar estados', false],
                    ]],
                    ['enunciado' => 'O que <code>millis() - entrouNoEstado</code> representa no código?', 'alternativas' => [
                        ['Há quanto tempo (ms) o semáforo está no estado atual', true],
                        ['A hora do dia', false],
                        ['A distância medida pelo sensor', false],
                        ['O número do estado atual (0, 1 ou 2)', false],
                    ]],
                ],
            ],
        ];
    }

    // ── OrbiFarm Parte 1 · Missão 1 ─────────────────────────────────

    private function farmM1(): array
    {
        $descobrir = <<<HTML
<h2>O desafio</h2>
<p>A horta de <strong>OrbiFarm</strong> vive no extremo: de dia o sol resseca a terra, e quando chove
demais a raiz apodrece. Ninguém consegue ficar o dia todo com o regador. O primeiro passo é fazer a
horta <strong>dizer como ela está</strong> — medir a umidade do solo.</p>
<h2>Como o sensor "sente" a água</h2>
<p>O <strong>sensor de umidade de solo</strong> tem dois contatos espetados na terra. Água conduz
eletricidade: terra molhada &rarr; passa mais corrente; terra seca &rarr; passa menos. A placa lê esse
valor com <code>analogRead(A0)</code>, um número de <code>0</code> a <code>1023</code>.</p>
<h2>Ideia-chave: calibração</h2>
<p>Esse número cru não diz "70% de umidade". Cada sensor e cada solo são diferentes. Por isso a gente
<strong>calibra</strong>: anota o valor no ar/terra seca e o valor na terra encharcada, e usa
<code>map()</code> para converter a leitura numa porcentagem que faça sentido.</p>
HTML;

        $construir = <<<HTML
<h2>Componentes</h2>
<ul><li>1 placa (Arduino Uno/Nano)</li><li>1 sensor de umidade de solo (com missão comparador)</li>
<li>3 jumpers</li><li>1 copo com terra</li></ul>
<h2>Ligação</h2>
<ol><li><code>VCC</code>&rarr;5V, <code>GND</code>&rarr;GND.</li>
<li>Saída analógica <code>AO</code> da missão &rarr; pino <code>A0</code> da placa.</li></ol>
<h2>Programa: ler e calibrar</h2>
<pre data-arquivo="solo_fala.ino"><code class="language-cpp">// AJUSTE estes dois com o SEU sensor:
int SECO    = 850;   // leitura na terra seca
int MOLHADO = 380;   // leitura na terra encharcada

void setup() {
  Serial.begin(9600);
}

void loop() {
  int cru = analogRead(A0);

  // converte o valor cru em 0..100 %
  int umidade = map(cru, SECO, MOLHADO, 0, 100);
  umidade = constrain(umidade, 0, 100);   // trava entre 0 e 100

  Serial.print("cru=");   Serial.print(cru);
  Serial.print("  umidade="); Serial.print(umidade); Serial.println("%");
  delay(1000);
}
</code></pre>
<p>Passo a passo da calibração: rode com o sensor <strong>fora</strong> da terra e anote <code>cru</code>
em <code>SECO</code>; molhe bem a terra, espete o sensor e anote <code>cru</code> em <code>MOLHADO</code>.</p>
HTML;

        $testar = <<<HTML
<h2>Testar</h2>
<ul><li>A porcentagem passa de 100 ou fica negativa? Faltou o <code>constrain()</code>, ou os valores
<code>SECO</code>/<code>MOLHADO</code> estão trocados.</li>
<li>O valor pula muito? Faça a média de 10 leituras antes de mostrar.</li>
<li>Regue a terra aos poucos e observe a umidade subir no Monitor Serial — está coerente?</li></ul>
<h2>Desafio de extensão</h2>
<p>Acenda um LED <strong>verde</strong> quando a umidade estiver entre 40% e 70% (faixa boa) e um
<strong>vermelho</strong> fora disso — um "semáforo da horta".</p>
<h2>Compartilhar</h2>
<p>Explique, com os seus números, por que a <strong>calibração</strong> é obrigatória e o que
<code>map()</code> faz com a leitura crua.</p>
HTML;

        return [
            'titulo'    => 'Missão 1 — O solo fala',
            'descricao' => 'Ler a umidade do solo com entrada analógica e calibrar o sensor para uma porcentagem confiável.',
            'objetivo'  => 'Medir a umidade do solo com analogRead(), entender por que a leitura crua precisa de calibração '
                . 'e converter o valor para porcentagem com map() e constrain().',
            'bncc'      => ['EF06CO05', 'EF06CO03'],
            'xp'        => 3,
            'aulas'     => [
                ['titulo' => 'Descobrir: a horta no extremo', 'duracao' => '10 min', 'html' => $descobrir],
                ['titulo' => 'Construir: ler, calibrar, converter', 'duracao' => '25 min', 'html' => $construir],
                $this->videoAula('sensor de umidade de solo com Arduino'),
                ['titulo' => 'Testar e compartilhar', 'duracao' => '15 min', 'html' => $testar],
            ],
            'quiz' => [
                'titulo'    => 'Quiz — O solo fala',
                'descricao' => 'Leitura analógica, calibração e conversão para porcentagem.',
                'questoes'  => [
                    ['enunciado' => 'Por que a leitura crua de <code>analogRead(A0)</code> precisa ser <strong>calibrada</strong>?', 'alternativas' => [
                        ['Porque o valor cru varia com o sensor e o solo; sem calibrar ele não vira uma % confiável', true],
                        ['Porque <code>analogRead()</code> só funciona depois de calibrado', false],
                        ['Porque a placa não lê valores acima de 100', false],
                        ['Porque a calibração aumenta a tensão do sensor', false],
                    ]],
                    ['enunciado' => 'O que <code>map(cru, SECO, MOLHADO, 0, 100)</code> faz?', 'alternativas' => [
                        ['Converte a leitura crua para uma escala de 0 a 100 (porcentagem de umidade)', true],
                        ['Liga a bomba de água', false],
                        ['Calcula a média das leituras', false],
                        ['Mede a temperatura do solo', false],
                    ]],
                    ['enunciado' => 'Para que serve <code>constrain(umidade, 0, 100)</code>?', 'alternativas' => [
                        ['Garantir que o resultado não passe de 100 nem fique abaixo de 0', true],
                        ['Aumentar a precisão do sensor', false],
                        ['Repetir a leitura 100 vezes', false],
                        ['Converter porcentagem em valor cru', false],
                    ]],
                ],
            ],
        ];
    }

    // ── OrbiFarm Parte 1 · Missão 2 ─────────────────────────────────

    private function farmM2(): array
    {
        $descobrir = <<<HTML
<h2>O desafio</h2>
<p>A horta já sabe dizer que está com sede. Agora ela precisa <strong>agir</strong>: quando a umidade
cai abaixo de um limite, a bomba liga por um tempo e rega; quando a terra volta a um nível bom, para.</p>
<h2>Ideia-chave: atuador com relé</h2>
<p>Uma bomba puxa muito mais corrente do que um pino da placa aguenta. O <strong>relé</strong> é um
interruptor comandado pela placa: <code>digitalWrite(RELE, HIGH)</code> fecha o circuito da bomba.
(Na bancada, um LED no lugar do relé já serve para testar a lógica.)</p>
<h2>Ideia-chave: histerese</h2>
<p>Se a bomba ligar em "abaixo de 40%" e desligar em "acima de 40%", ela vai ligar e desligar sem
parar quando a umidade ficar rondando os 40%. A solução é usar <strong>dois limites</strong>: liga em
30% e só desliga em 55%. Essa folga é a <strong>histerese</strong>.</p>
HTML;

        $construir = <<<HTML
<h2>Circuito</h2>
<ul><li>Sensor de umidade em <code>A0</code> (calibrado na Missão 1).</li>
<li>Missão relé: <code>IN</code>&rarr;<code>D7</code>, <code>VCC</code>&rarr;5V, <code>GND</code>&rarr;GND
(ou um LED + resistor de 220&nbsp;&ohm; no <code>D7</code> para simular a bomba).</li></ul>
<h2>Programa</h2>
<pre data-arquivo="rega_automatica.ino"><code class="language-cpp">const int RELE = 7;
int SECO = 850, MOLHADO = 380;

int LIGA_EM   = 30;    // % — abaixo disso, precisa regar
int DESLIGA_EM = 55;   // % — acima disso, pode parar (histerese)
unsigned long TEMPO_MAX_REGA = 20000;  // seguranca: nunca rega mais que 20 s

bool regando = false;
unsigned long inicioRega = 0;

int lerUmidade() {
  int cru = analogRead(A0);
  return constrain(map(cru, SECO, MOLHADO, 0, 100), 0, 100);
}

void setup() {
  pinMode(RELE, OUTPUT);
  digitalWrite(RELE, LOW);
  Serial.begin(9600);
}

void loop() {
  int umidade = lerUmidade();

  if (!regando &amp;&amp; umidade &lt; LIGA_EM) {
    regando = true;  inicioRega = millis();
    digitalWrite(RELE, HIGH);
    Serial.println("Bomba LIGADA");
  }

  if (regando &amp;&amp; (umidade &gt;= DESLIGA_EM || millis() - inicioRega &gt; TEMPO_MAX_REGA)) {
    regando = false;
    digitalWrite(RELE, LOW);
    Serial.println("Bomba DESLIGADA");
  }

  Serial.print("umidade="); Serial.print(umidade);
  Serial.print("%  regando="); Serial.println(regando ? "sim" : "nao");
  delay(500);
}
</code></pre>
<p>Três proteções: histerese (<code>LIGA_EM</code> / <code>DESLIGA_EM</code>), tempo máximo de rega, e o
relé começa <strong>desligado</strong> no <code>setup()</code>.</p>
HTML;

        $testar = <<<HTML
<h2>Testar</h2>
<ul><li>A bomba "gagueja" (liga/desliga rápido)? Aumente a distância entre <code>LIGA_EM</code> e
<code>DESLIGA_EM</code>.</li>
<li>Nunca desliga? A umidade pode não estar chegando a <code>DESLIGA_EM</code> — o
<code>TEMPO_MAX_REGA</code> é a rede de segurança que evita alagar.</li>
<li>Seque e molhe a terra à mão e acompanhe as mensagens "LIGADA/DESLIGADA" no Monitor Serial.</li></ul>
<h2>Desafio de extensão</h2>
<p>Não regue à noite: some um sensor de luz (LDR) e só permita ligar a bomba quando houver claridade —
condição composta com <code>&amp;&amp;</code>.</p>
<h2>Compartilhar</h2>
<p>Desenhe o ciclo <strong>ler umidade &rarr; decidir &rarr; acionar bomba &rarr; ler de novo</strong> e
explique, no seu desenho, onde está a histerese e por que ela existe.</p>
HTML;

        return [
            'titulo'    => 'Missão 2 — Rega automática',
            'descricao' => 'Relé, dois limites de decisão (histerese) e tempo máximo de segurança.',
            'objetivo'  => 'Acionar um atuador (bomba via relé) a partir da leitura de umidade, usar histerese com dois '
                . 'limites para evitar o liga-desliga e adicionar um tempo máximo de operação como proteção.',
            'bncc'      => ['EF06CO03', 'EF06CO04', 'EF09CO03', 'EF07CO05'],
            'xp'        => 4,
            'aulas'     => [
                ['titulo' => 'Descobrir: relé e histerese', 'duracao' => '12 min', 'html' => $descobrir],
                ['titulo' => 'Construir: a rega que se cuida', 'duracao' => '30 min', 'html' => $construir],
                $this->videoAula('acionando um relé com Arduino'),
                ['titulo' => 'Testar e compartilhar', 'duracao' => '18 min', 'html' => $testar],
            ],
            'quiz' => [
                'titulo'    => 'Quiz — Rega automática',
                'descricao' => 'Atuador com relé, histerese e proteção por tempo.',
                'questoes'  => [
                    ['enunciado' => 'Por que a bomba não é ligada direto num pino da placa?', 'alternativas' => [
                        ['Porque a bomba puxa mais corrente do que o pino aguenta; o relé faz o chaveamento', true],
                        ['Porque o pino não gera tensão suficiente para dados', false],
                        ['Porque a placa só tem pinos de entrada', false],
                        ['Porque a bomba precisa de sinal analógico', false],
                    ]],
                    ['enunciado' => 'A rega usa "liga em 30% e desliga em 55%" em vez de um único limite. Isso é...', 'alternativas' => [
                        ['histerese — a folga entre os dois limites evita o liga-desliga constante', true],
                        ['calibração do sensor', false],
                        ['detecção de borda', false],
                        ['divisão de tensão', false],
                    ]],
                    ['enunciado' => 'Qual é o papel do <code>TEMPO_MAX_REGA</code> no programa?', 'alternativas' => [
                        ['Proteção: desliga a bomba após um tempo máximo, mesmo que a umidade não suba, evitando alagar', true],
                        ['Definir de quanto em quanto tempo o sensor é lido', false],
                        ['Marcar quando a placa foi ligada', false],
                        ['Aumentar a vazão da bomba', false],
                    ]],
                ],
            ],
        ];
    }
}
