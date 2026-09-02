<?php

namespace App\Database\Seeds;

use App\Models\JornadaModel;
use CodeIgniter\Database\Seeder;

/**
 * Jornadas de Fundamentos (demonstração — não roda em produção).
 * NÃO ligadas a nenhuma região de Orbis (`regiao` = NULL): aparecem no
 * catálogo /ava/jornadas e em "Minhas Jornadas", mas não no mapa.
 *
 *   Fundamentos de Eletrônica   (área Eletrônica, iniciante, 3 missões)
 *   Fundamentos de Programação  (área Computação, iniciante, 3 missões)
 *
 * Mesma anatomia dos seeders da OrbiCity: 1 missão; cada missão
 * com Descobrir (texto) · Construir (texto) · Assista (vídeo) ·
 * Testar/Compartilhar (texto) + 1 quiz. Progressão linear no front.
 *
 * Idempotente: apaga cada jornada (pelo slug) e sua árvore antes de recriar.
 * Uso: php spark db:seed FundamentosSeeder   (ou via DemoOrbiSeeder)
 */
class FundamentosSeeder extends Seeder
{
    /** Vídeo "emprestado" (placeholder) — trocar por vídeo próprio depois. */
    private const VIDEO_YT = 'https://www.youtube.com/watch?v=zJ-LqeX_fLU';

    public function run()
    {
        if (ENVIRONMENT === 'production') {
            throw new \RuntimeException('FundamentosSeeder não roda em produção.');
        }

        $db = $this->db;

        $autorId = (int) ($db->table('users')->where('email', 'formador@orbimaker.com.br')->get()->getRowArray()['id']
            ?? $db->table('users')->where('email', 'professor@orbimaker.com.br')->get()->getRowArray()['id']
            ?? 0);
        if (!$autorId) {
            throw new \RuntimeException('Rode o OrbiCitySeeder/FormadorDemoSeeder antes (usuário de demonstração ausente).');
        }

        $etapaId = (int) ($db->table('etapa_ensino')->where('etapa', 'Ensino Fundamental')->get()->getRowArray()['id']
            ?? $db->table('etapa_ensino')->get()->getRowArray()['id']);

        foreach ($this->jornadas() as $t) {
            $this->limparJornada($db, $t['slug']);

            $areaId = (int) ($db->table('area_conhecimento')->where('area', $t['area'])->get()->getRowArray()['id']
                ?? $db->table('area_conhecimento')->where('area', 'Computação')->get()->getRowArray()['id']
                ?? $db->table('area_conhecimento')->get()->getRowArray()['id']);

            $jornadaModel = new JornadaModel();
            $jornadaModel->insert([
                'titulo'               => $t['titulo'],
                'descricao'            => $t['descricao'],
                'area_conhecimento_id' => $areaId,
                'etapa_ensino_id'      => $etapaId,
                'regiao'               => null,   // jornada de fundamentos: sem região
                'nivel'                => 'iniciante',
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

            echo "FundamentosSeeder: '{$t['titulo']}' — " . count($t['missoes']) . " missões (sem região).\n";
        }
    }

    // ─────────────────────────────────────────────────────────────────
    //  Infra (espelha o OrbiJornadasExtraSeeder)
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
            'duracao'   => '10 min',
            'url'       => self::VIDEO_YT,
            'descricao' => 'Vídeo de apoio (material emprestado — placeholder).',
        ];
    }

    // ─────────────────────────────────────────────────────────────────
    //  Catálogo
    // ─────────────────────────────────────────────────────────────────

    private function jornadas(): array
    {
        return [
            [
                'titulo'     => 'Fundamentos de Eletrônica',
                'slug'       => 'fundamentos-eletronica',
                'area'       => 'Eletrônica',
                'area_color' => 'amber',
                'duracao'    => '4h',
                'capa_url'   => 'capa-fundamentos-eletronica.webp',
                'descricao'  => 'Antes de programar um robô é preciso entender o que faz a eletricidade correr. '
                    . 'Três missões de bancada — montar um circuito que acende, dominar o resistor e a Lei de Ohm, '
                    . 'e medir tudo com o multímetro — no ritmo do Método Orbi Maker.',
                'missoes'    => [$this->eletM1(), $this->eletM2(), $this->eletM3()],
            ],
            [
                'titulo'     => 'Fundamentos de Programação',
                'slug'       => 'fundamentos-programacao',
                'area'       => 'Computação',
                'area_color' => 'blue',
                'duracao'    => '4h',
                'capa_url'   => 'capa-fundamentos-programacao.webp',
                'descricao'  => 'Programar é escrever uma sequência de instruções que a máquina executa exatamente. '
                    . 'Três missões — o algoritmo como sequência, guardar valores e decidir, e repetir sem copiar e colar — '
                    . 'com código de verdade rodando numa placa.',
                'missoes'    => [$this->progM1(), $this->progM2(), $this->progM3()],
            ],
        ];
    }

    // ── Eletrônica · Missão 1 ────────────────────────────────────────

    private function eletM1(): array
    {
        $descobrir = <<<HTML
<h2>Tensão e corrente</h2>
<p>Eletricidade é <strong>carga em movimento</strong> dentro de um material condutor (um fio de cobre, por exemplo).</p>
<ul>
<li><strong>Tensão</strong> (volts, V) é o "empurrão" — a diferença de energia entre dois pontos. É a pilha ou a fonte que fornece esse empurrão.</li>
<li><strong>Corrente</strong> (ampères, A) é o <em>fluxo</em> — quanta carga passa por segundo.</li>
</ul>
<p>Analogia da água: a tensão é a <em>pressão</em> na caixa d'água; a corrente é a <em>vazão</em> no cano. Sem pressão, nada corre.</p>
<h2>Circuito fechado</h2>
<p>A corrente só flui num <strong>caminho contínuo</strong> que sai do polo positivo, passa pelos componentes e volta ao negativo.
Se o caminho abre em qualquer ponto, tudo para. Se os dois polos se tocam <em>sem</em> nada no meio, é <strong>curto-circuito</strong> —
corrente altíssima, fios quentes, pilha danificada. Nunca faça isso de propósito.</p>
HTML;

        $construir = <<<HTML
<h2>O que você vai usar</h2>
<ul>
<li>1 fonte de 5&nbsp;V (ou 3 pilhas AA em série ≈ 4,5&nbsp;V)</li>
<li>1 protoboard</li>
<li>1 LED</li>
<li>1 resistor de 220&nbsp;&ohm;</li>
<li>2 jumpers</li>
</ul>
<h2>Como a protoboard liga por dentro</h2>
<p>As duas linhas de cima e de baixo (marcadas + e −) são <strong>barramentos</strong>: tudo na mesma linha está ligado.
No miolo, cada <strong>coluna de 5 furos</strong> é ligada entre si, mas separada da coluna vizinha e dos outros lados do sulco central.</p>
<h2>Montagem</h2>
<ol>
<li>Positivo da fonte &rarr; barramento +. Negativo &rarr; barramento −.</li>
<li>Jumper do + até uma coluna do miolo.</li>
<li>Resistor dessa coluna para outra coluna.</li>
<li>LED: <strong>perna maior</strong> (anodo) nessa coluna do resistor; <strong>perna menor</strong> (catodo) em outra coluna.</li>
<li>Jumper da coluna do catodo até o barramento −.</li>
</ol>
<p>O LED tem <strong>polaridade</strong>: se ligar ao contrário, não acende (e não estraga). É só inverter.</p>
HTML;

        $testar = <<<HTML
<h2>Não acendeu?</h2>
<ul>
<li>O LED está no sentido certo? Inverta as pernas.</li>
<li>O resistor está <em>no caminho</em> da corrente (em série), não pulando o LED?</li>
<li>Os componentes estão firmes no furo? Empurre até o fim.</li>
<li>A fonte/pilha tem carga? Meça depois com o multímetro (Missão 3).</li>
</ul>
<h2>Desafio de extensão</h2>
<p>Monte dois LEDs <strong>em série</strong> (um depois do outro) e depois dois <strong>em paralelo</strong> (lado a lado).
Em qual arranjo cada LED brilha mais? Por quê?</p>
<h2>Compartilhar</h2>
<p>Registre uma foto do seu circuito aceso e escreva, em uma frase, a diferença entre <strong>tensão</strong> e <strong>corrente</strong>
com suas palavras.</p>
HTML;

        return [
            'titulo'    => 'Missão 1 — O circuito que acende',
            'descricao' => 'Tensão, corrente, circuito fechado — e o primeiro LED aceso na protoboard.',
            'objetivo'  => 'Montar um circuito em série com fonte, resistor e LED numa protoboard, entendendo o que são tensão e '
                . 'corrente, por que o circuito precisa estar fechado e o risco do curto-circuito.',
            'bncc'      => ['EF06CO05'],
            'xp'        => 3,
            'aulas'     => [
                ['titulo' => 'Descobrir: o que faz a eletricidade correr', 'duracao' => '12 min', 'html' => $descobrir],
                ['titulo' => 'Construir: o circuito na protoboard', 'duracao' => '20 min', 'html' => $construir],
                $this->videoAula('como funciona a protoboard'),
                ['titulo' => 'Testar e compartilhar', 'duracao' => '15 min', 'html' => $testar],
            ],
            'quiz' => [
                'titulo'    => 'Quiz — O circuito que acende',
                'descricao' => 'Tensão, corrente e circuito fechado.',
                'questoes'  => [
                    ['enunciado' => 'O que a <strong>tensão</strong> (volts) representa num circuito?', 'alternativas' => [
                        ['A força que empurra a corrente', true],
                        ['A quantidade de fios usados', false],
                        ['O brilho do LED', false],
                        ['O tamanho da pilha', false],
                    ]],
                    ['enunciado' => 'Por que o circuito precisa estar <strong>fechado</strong> para o LED acender?', 'alternativas' => [
                        ['A corrente só flui num caminho contínuo do + ao −', true],
                        ['Para a pilha não vazar', false],
                        ['Para o LED não esquentar', false],
                        ['Para economizar energia', false],
                    ]],
                    ['enunciado' => 'O LED não acende e esquenta rápido. Causa mais provável?', 'alternativas' => [
                        ['Faltou o resistor limitando a corrente', true],
                        ['A protoboard está velha', false],
                        ['O jumper é curto demais', false],
                        ['O LED está do lado certo', false],
                    ]],
                ],
            ],
        ];
    }

    // ── Eletrônica · Missão 2 ────────────────────────────────────────

    private function eletM2(): array
    {
        $descobrir = <<<HTML
<h2>Para que serve o resistor</h2>
<p>O LED sozinho puxa muita corrente e queima. O <strong>resistor</strong> "segura" essa corrente num valor seguro.
Resistência se mede em <strong>ohms (&ohm;)</strong>; 1000&nbsp;&ohm; = 1&nbsp;k&ohm;.</p>
<h2>Código de cores</h2>
<p>As faixas dizem o valor. As cores valem: preto 0, marrom 1, vermelho 2, laranja 3, amarelo 4, verde 5, azul 6, violeta 7, cinza 8, branco 9.
As duas primeiras faixas são <em>dígitos</em>, a terceira é o <em>multiplicador</em> (quantos zeros), a quarta é a tolerância.</p>
<p>Exemplo: <strong>vermelho · vermelho · marrom</strong> = 2, 2, ×10 &rarr; <strong>220&nbsp;&ohm;</strong>.</p>
HTML;

        $construir = <<<HTML
<h2>A Lei de Ohm</h2>
<p>Ela liga as três grandezas: <strong>V = R &times; I</strong> (tensão = resistência &times; corrente).</p>
<p>Rearranjando: <code>I = V / R</code> e <code>R = V / I</code>.</p>
<h2>Escolhendo o resistor do LED</h2>
<p>Numa fonte de 5&nbsp;V, o LED "consome" cerca de 2&nbsp;V. Sobram <strong>3&nbsp;V</strong> para o resistor.
Se você quer uma corrente de 15&nbsp;mA (0,015&nbsp;A):</p>
<pre data-arquivo="conta_do_resistor.txt"><code class="language-cpp">R = V / I
R = 3 / 0.015
R = 200 ohms   -&gt; usa-se 220 (valor comercial mais proximo)
</code></pre>
<h2>Na bancada</h2>
<p>Monte o circuito da Missão 1 com o resistor de 220&nbsp;&ohm; e observe o brilho. Depois troque por um de 1&nbsp;k&ohm; e compare.</p>
HTML;

        $testar = <<<HTML
<h2>Testar</h2>
<p>Com o resistor de 1&nbsp;k&ohm; o LED fica bem mais fraco — a resistência subiu, então, pela Lei de Ohm, a corrente caiu.
Com um resistor grande demais (ex.: 100&nbsp;k&ohm;) o LED nem acende.</p>
<h2>Desafio de extensão</h2>
<p>Calcule qual resistor daria uma corrente de <strong>10&nbsp;mA</strong> no mesmo circuito de 5&nbsp;V.</p>
<h2>Compartilhar</h2>
<p>Escreva a sua conta (a fórmula, os números, o valor comercial escolhido) e explique em uma frase por que o LED
precisa do resistor.</p>
HTML;

        return [
            'titulo'    => 'Missão 2 — Resistores e a Lei de Ohm',
            'descricao' => 'Ler o código de cores, aplicar V = R·I e escolher o resistor certo para o LED.',
            'objetivo'  => 'Ler o valor de um resistor pelo código de cores e usar a Lei de Ohm (V = R·I) para dimensionar o '
                . 'resistor de proteção de um LED, entendendo a relação entre tensão, resistência e corrente.',
            'bncc'      => ['EF06CO03', 'EF06CO05'],
            'xp'        => 3,
            'aulas'     => [
                ['titulo' => 'Descobrir: resistência e código de cores', 'duracao' => '12 min', 'html' => $descobrir],
                ['titulo' => 'Construir: a Lei de Ohm na prática', 'duracao' => '20 min', 'html' => $construir],
                $this->videoAula('código de cores de resistores'),
                ['titulo' => 'Testar e compartilhar', 'duracao' => '15 min', 'html' => $testar],
            ],
            'quiz' => [
                'titulo'    => 'Quiz — Resistores e a Lei de Ohm',
                'descricao' => 'Código de cores e V = R·I.',
                'questoes'  => [
                    ['enunciado' => 'Na Lei de Ohm, se a tensão fica igual e você <strong>aumenta a resistência</strong>, a corrente...', 'alternativas' => [
                        ['diminui', true],
                        ['aumenta', false],
                        ['não muda', false],
                        ['vira zero na hora', false],
                    ]],
                    ['enunciado' => 'Um resistor tem faixas <strong>vermelho · vermelho · marrom</strong>. Vale aproximadamente...', 'alternativas' => [
                        ['220 Ω', true],
                        ['22 Ω', false],
                        ['2,2 kΩ', false],
                        ['2 MΩ', false],
                    ]],
                    ['enunciado' => 'Para que serve o resistor em série com o LED?', 'alternativas' => [
                        ['Limitar a corrente para o LED não queimar', true],
                        ['Aumentar a tensão da fonte', false],
                        ['Guardar energia para a falta de luz', false],
                        ['Deixar a luz do LED azul', false],
                    ]],
                ],
            ],
        ];
    }

    // ── Eletrônica · Missão 3 ────────────────────────────────────────

    private function eletM3(): array
    {
        $descobrir = <<<HTML
<h2>O multímetro</h2>
<p>É o instrumento que mede o circuito. Os três modos que você vai usar:</p>
<ul>
<li><strong>Tensão (V)</strong> — mede a diferença de potencial entre dois pontos, com o circuito <em>ligado</em>. Pontas em <strong>paralelo</strong> ao componente.</li>
<li><strong>Continuidade</strong> (símbolo de onda / bip) — com o circuito <em>desligado</em>, apita quando dois pontos estão eletricamente ligados. Ótimo para achar fio partido ou solda solta.</li>
<li><strong>Resistência (&ohm;)</strong> — mede um componente <em>fora</em> do circuito.</li>
</ul>
<p><strong>Regra de segurança:</strong> nunca meça <em>corrente</em> colocando as pontas em paralelo — isso é um curto pelo multímetro.</p>
HTML;

        $construir = <<<HTML
<h2>Medições no circuito do LED</h2>
<ol>
<li>Modo tensão: meça a fonte (deve dar ~5&nbsp;V).</li>
<li>Meça a tensão <strong>sobre o resistor</strong> (uma ponta de cada lado dele).</li>
<li>Meça a tensão <strong>sobre o LED</strong>.</li>
</ol>
<p>Some as duas quedas (resistor + LED). O resultado é aproximadamente a <strong>tensão da fonte</strong> — a tensão "se reparte"
pelos componentes em série.</p>
<h2>Continuidade</h2>
<p>Desligue a fonte. Teste a continuidade de um jumper (apita) e de dois furos da <em>mesma</em> coluna da protoboard (apita)
versus dois furos de colunas diferentes (não apita).</p>
HTML;

        $testar = <<<HTML
<h2>Caçar o defeito</h2>
<p>Solte de propósito um jumper do seu circuito. Com o modo continuidade, vá testando trecho por trecho até o multímetro
parar de apitar — ali está o ponto aberto.</p>
<h2>Desafio de extensão</h2>
<p>Antes de medir, <strong>preveja</strong> quanto vai dar a queda de tensão no LED. Depois meça e compare com a sua previsão.</p>
<h2>Compartilhar</h2>
<p>Descreva a <strong>sequência de medições</strong> que você faria para diagnosticar um circuito que "não acende", do mais
provável ao menos provável.</p>
HTML;

        return [
            'titulo'    => 'Missão 3 — Medir com o multímetro',
            'descricao' => 'Tensão, continuidade e resistência — e como usar isso para achar o erro no circuito.',
            'objetivo'  => 'Usar o multímetro nos modos tensão, continuidade e resistência para inspecionar um circuito, '
                . 'verificar a repartição da tensão em série e localizar um ponto aberto.',
            'bncc'      => ['EF07CO02'],
            'xp'        => 4,
            'aulas'     => [
                ['titulo' => 'Descobrir: os modos do multímetro', 'duracao' => '12 min', 'html' => $descobrir],
                ['titulo' => 'Construir: medir o circuito do LED', 'duracao' => '20 min', 'html' => $construir],
                $this->videoAula('usando o multímetro'),
                ['titulo' => 'Testar e compartilhar', 'duracao' => '15 min', 'html' => $testar],
            ],
            'quiz' => [
                'titulo'    => 'Quiz — Medir com o multímetro',
                'descricao' => 'Tensão, continuidade e repartição da tensão.',
                'questoes'  => [
                    ['enunciado' => 'Para medir a tensão sobre o resistor, você coloca as pontas do multímetro...', 'alternativas' => [
                        ['em paralelo, uma de cada lado do resistor', true],
                        ['em série, cortando o circuito', false],
                        ['só nos dois polos da fonte', false],
                        ['sem encostar em nada', false],
                    ]],
                    ['enunciado' => 'O modo <strong>continuidade</strong> (bip) serve para...', 'alternativas' => [
                        ['descobrir se dois pontos estão eletricamente ligados', true],
                        ['medir o brilho do LED', false],
                        ['carregar a pilha', false],
                        ['medir a temperatura do resistor', false],
                    ]],
                    ['enunciado' => 'Num circuito em série, a soma das quedas de tensão no resistor e no LED é aproximadamente...', 'alternativas' => [
                        ['a tensão da fonte', true],
                        ['zero', false],
                        ['o dobro da tensão da fonte', false],
                        ['a corrente do circuito', false],
                    ]],
                ],
            ],
        ];
    }

    // ── Programação · Missão 1 ───────────────────────────────────────

    private function progM1(): array
    {
        $descobrir = <<<HTML
<h2>O que é um algoritmo</h2>
<p>Um <strong>algoritmo</strong> é uma sequência de passos <em>ordenados</em> e <em>sem ambiguidade</em> para resolver um problema —
uma receita, o passo a passo de trocar um pneu. A máquina faz <strong>exatamente</strong> o que está escrito, na ordem escrita.</p>
<h2>setup() e loop()</h2>
<p>Num programa de Arduino há duas partes:</p>
<ul>
<li><code>setup()</code> roda <strong>uma vez</strong>, quando a placa liga. É onde a gente configura os pinos.</li>
<li><code>loop()</code> roda <strong>para sempre</strong>, repetindo do começo assim que termina.</li>
</ul>
<p>Comandos básicos: <code>pinMode(pino, OUTPUT)</code> define um pino como saída; <code>digitalWrite(pino, HIGH/LOW)</code>
liga/desliga; <code>delay(ms)</code> espera.</p>
HTML;

        $construir = <<<HTML
<h2>Primeiro programa: piscar um LED</h2>
<p>LED no pino <code>D13</code> (a maioria das placas já tem um embutido nesse pino).</p>
<pre data-arquivo="primeiro_programa.ino"><code class="language-cpp">void setup() {
  pinMode(13, OUTPUT);   // D13 e uma saida
}

void loop() {
  digitalWrite(13, HIGH); // acende
  delay(500);             // espera meio segundo
  digitalWrite(13, LOW);  // apaga
  delay(500);             // espera meio segundo
}
</code></pre>
<p>Leia como uma <strong>sequência</strong>: acende &rarr; espera &rarr; apaga &rarr; espera. O <code>loop()</code> repete isso sem parar.</p>
HTML;

        $testar = <<<HTML
<h2>Testar</h2>
<p>Troque os dois <code>delay(500)</code> por <code>delay(100)</code>: o pisca fica rápido. Por <code>delay(2000)</code>: fica lento.
O programa não "sabe" o tempo certo — ele obedece o número que você escreveu.</p>
<h2>Desafio de extensão</h2>
<p>Faça o LED "falar" <strong>SOS</strong> em código Morse: 3 piscadas curtas, 3 longas, 3 curtas, e uma pausa maior antes de repetir.</p>
<h2>Compartilhar</h2>
<p>Grave 15&nbsp;segundos do seu LED piscando e explique, em uma frase, a diferença entre <code>setup()</code> e <code>loop()</code>.</p>
HTML;

        return [
            'titulo'    => 'Missão 1 — Algoritmo é uma sequência',
            'descricao' => 'Passos ordenados, setup() e loop(), e o primeiro programa que roda numa placa.',
            'objetivo'  => 'Escrever e enviar um programa que pisca um LED, compreendendo algoritmo como sequência ordenada de '
                . 'instruções e o papel de setup() (uma vez) e loop() (repetição).',
            'bncc'      => ['EF06CO02', 'EF06CO03'],
            'xp'        => 3,
            'aulas'     => [
                ['titulo' => 'Descobrir: sequência, setup e loop', 'duracao' => '12 min', 'html' => $descobrir],
                ['titulo' => 'Construir: o primeiro sketch', 'duracao' => '20 min', 'html' => $construir],
                $this->videoAula('primeiro sketch no Arduino'),
                ['titulo' => 'Testar e compartilhar', 'duracao' => '15 min', 'html' => $testar],
            ],
            'quiz' => [
                'titulo'    => 'Quiz — Algoritmo é uma sequência',
                'descricao' => 'Ordem das instruções, setup() e loop().',
                'questoes'  => [
                    ['enunciado' => 'Qual a diferença entre <code>setup()</code> e <code>loop()</code>?', 'alternativas' => [
                        ['setup roda uma vez ao ligar; loop repete sem parar', true],
                        ['os dois rodam uma vez só', false],
                        ['loop roda antes do setup', false],
                        ['não há diferença', false],
                    ]],
                    ['enunciado' => 'O que muda se você trocar a ordem de <code>digitalWrite(13, HIGH)</code> e <code>delay(500)</code>?', 'alternativas' => [
                        ['O tempo em que o LED fica aceso e apagado', true],
                        ['O programa não compila', false],
                        ['O LED queima', false],
                        ['Nada — a ordem não importa', false],
                    ]],
                    ['enunciado' => 'Um algoritmo, por definição, é...', 'alternativas' => [
                        ['uma sequência de passos sem ambiguidade para resolver algo', true],
                        ['um circuito eletrônico', false],
                        ['um tipo de resistor', false],
                        ['um erro no programa', false],
                    ]],
                ],
            ],
        ];
    }

    // ── Programação · Missão 2 ───────────────────────────────────────

    private function progM2(): array
    {
        $descobrir = <<<HTML
<h2>Variáveis</h2>
<p>Uma <strong>variável</strong> é uma caixinha com nome que guarda um valor para você usar depois.
<code>int contador = 0;</code> guarda um número inteiro; <code>bool ligado = false;</code> guarda verdadeiro/falso.</p>
<h2>Entrada: ler um botão</h2>
<p>Até agora o programa só <em>falava</em> (saídas). Um botão é uma <strong>entrada</strong>: <code>digitalRead(pino)</code>
devolve <code>HIGH</code> ou <code>LOW</code>. Com <code>pinMode(pino, INPUT_PULLUP)</code>, o padrão é <strong>solto = HIGH</strong>
e <strong>apertado = LOW</strong>.</p>
<h2>Decisão: if / else</h2>
<p>O <code>if (condição) { ... } else { ... }</code> faz o programa <strong>escolher</strong> um caminho conforme a condição
for verdadeira ou falsa.</p>
HTML;

        $construir = <<<HTML
<h2>Programa: o botão controla o LED</h2>
<p>Botão entre <code>D2</code> e o <code>GND</code>; LED no <code>D13</code>.</p>
<pre data-arquivo="decisao.ino"><code class="language-cpp">const int BOTAO = 2;
const int LED   = 13;

void setup() {
  pinMode(BOTAO, INPUT_PULLUP);  // solto = HIGH, apertado = LOW
  pinMode(LED, OUTPUT);
}

void loop() {
  bool apertado = (digitalRead(BOTAO) == LOW);

  if (apertado) {
    digitalWrite(LED, HIGH);
  } else {
    digitalWrite(LED, LOW);
  }
}
</code></pre>
<p>A variável <code>apertado</code> guarda a leitura; o <code>if / else</code> decide o que fazer com ela.</p>
HTML;

        $testar = <<<HTML
<h2>Testar</h2>
<p>Se o LED fica aceso sozinho sem apertar nada, provavelmente faltou o <code>INPUT_PULLUP</code> ou o botão está no pino errado.</p>
<h2>Desafio de extensão</h2>
<p>Faça o botão <strong>travar</strong>: uma variável <code>bool ligado</code> que <em>inverte</em> a cada aperto — aperta uma vez,
liga e fica ligado; aperta de novo, desliga. (Dica: você vai precisar lembrar o estado do botão no ciclo anterior.)</p>
<h2>Compartilhar</h2>
<p>Explique, em 3 linhas, o papel da <strong>variável</strong> e do <strong>if / else</strong> no seu programa.</p>
HTML;

        return [
            'titulo'    => 'Missão 2 — Variáveis e decisão',
            'descricao' => 'Guardar um valor, ler uma entrada e escolher um caminho com if / else.',
            'objetivo'  => 'Usar uma variável para guardar a leitura de um botão e uma estrutura de seleção (if/else) para o '
                . 'programa reagir a uma condição.',
            'bncc'      => ['EF06CO02', 'EF06CO05'],
            'xp'        => 3,
            'aulas'     => [
                ['titulo' => 'Descobrir: variáveis, entrada e if/else', 'duracao' => '12 min', 'html' => $descobrir],
                ['titulo' => 'Construir: o botão controla o LED', 'duracao' => '22 min', 'html' => $construir],
                $this->videoAula('if / else no Arduino'),
                ['titulo' => 'Testar e compartilhar', 'duracao' => '15 min', 'html' => $testar],
            ],
            'quiz' => [
                'titulo'    => 'Quiz — Variáveis e decisão',
                'descricao' => 'Variável, entrada digital e seleção.',
                'questoes'  => [
                    ['enunciado' => 'Para que serve uma <strong>variável</strong>?', 'alternativas' => [
                        ['Guardar um valor com um nome para usar depois', true],
                        ['Deixar o código mais bonito', false],
                        ['Acender o LED sozinha', false],
                        ['Substituir o resistor', false],
                    ]],
                    ['enunciado' => 'Qual estrutura faz o programa <strong>escolher</strong> entre dois caminhos?', 'alternativas' => [
                        ['if / else', true],
                        ['for', false],
                        ['delay', false],
                        ['pinMode', false],
                    ]],
                    ['enunciado' => 'Com <code>INPUT_PULLUP</code>, <code>digitalRead(BOTAO) == LOW</code> significa que...', 'alternativas' => [
                        ['o botão está apertado', true],
                        ['o botão está solto', false],
                        ['o pino queimou', false],
                        ['o LED está aceso', false],
                    ]],
                ],
            ],
        ];
    }

    // ── Programação · Missão 3 ───────────────────────────────────────

    private function progM3(): array
    {
        $descobrir = <<<HTML
<h2>Repetir sem copiar e colar</h2>
<p>Quando a mesma ação se repete várias vezes, a gente usa um <strong>laço</strong> em vez de duplicar linhas.</p>
<ul>
<li><code>for</code> — para um número <em>conhecido</em> de repetições: <code>for (int i = 0; i &lt; 3; i++) { ... }</code> roda 3 vezes.</li>
<li><code>while</code> — <em>enquanto</em> uma condição for verdadeira.</li>
</ul>
<p>O <code>i</code> é um <strong>contador</strong>: começa em 0, sobe de 1 em 1, e o laço para quando a condição (<code>i &lt; 3</code>) fica falsa.</p>
HTML;

        $construir = <<<HTML
<h2>Programa: piscar N vezes e configurar vários pinos</h2>
<pre data-arquivo="repeticao.ino"><code class="language-cpp">void setup() {
  for (int p = 2; p &lt;= 5; p++) {  // configura D2, D3, D4 e D5 de uma vez
    pinMode(p, OUTPUT);
  }
}

void loop() {
  for (int i = 0; i &lt; 3; i++) {   // 3 piscadas rapidas
    digitalWrite(13, HIGH);
    delay(150);
    digitalWrite(13, LOW);
    delay(150);
  }
  delay(1000);                     // pausa longa antes de repetir
}
</code></pre>
<p>Repare: o primeiro <code>for</code> evita escrever <code>pinMode</code> quatro vezes; o segundo repete o pisca sem copiar/colar.</p>
HTML;

        $testar = <<<HTML
<h2>Testar</h2>
<p>Troque <code>i &lt; 3</code> por <code>i &lt; 10</code>: agora são 10 piscadas antes da pausa. Você mudou o comportamento
alterando <strong>um número</strong>, não dez linhas.</p>
<h2>Desafio de extensão</h2>
<p>Ligue 4 LEDs em <code>D2..D5</code> e faça um <strong>efeito cascata</strong>: acende D2, espera, acende D3, ... usando um
<code>for</code> que percorre os pinos.</p>
<h2>Compartilhar</h2>
<p>Grave o efeito cascata e explique, em uma frase, quando vale a pena usar um <code>for</code> em vez de repetir o comando na mão.</p>
HTML;

        return [
            'titulo'    => 'Missão 3 — Repetição',
            'descricao' => 'for e while: repetir uma ação sem copiar e colar, com um contador.',
            'objetivo'  => 'Usar laços (for/while) e um contador para repetir ações e configurar vários pinos, reconhecendo '
                . 'quando a repetição substitui código duplicado.',
            'bncc'      => ['EF06CO02', 'EF09CO03'],
            'xp'        => 4,
            'aulas'     => [
                ['titulo' => 'Descobrir: laços e contador', 'duracao' => '12 min', 'html' => $descobrir],
                ['titulo' => 'Construir: piscar N vezes com for', 'duracao' => '22 min', 'html' => $construir],
                $this->videoAula('laços for e while'),
                ['titulo' => 'Testar e compartilhar', 'duracao' => '15 min', 'html' => $testar],
            ],
            'quiz' => [
                'titulo'    => 'Quiz — Repetição',
                'descricao' => 'for, while e contador.',
                'questoes'  => [
                    ['enunciado' => 'Quando usar um <code>for</code> em vez de copiar e colar o mesmo comando?', 'alternativas' => [
                        ['Quando a mesma ação se repete um número de vezes', true],
                        ['Nunca — copiar e colar é melhor', false],
                        ['Só quando há um botão no circuito', false],
                        ['Só dentro do setup()', false],
                    ]],
                    ['enunciado' => 'Em <code>for (int i = 0; i &lt; 3; i++)</code>, quantas vezes o bloco roda?', 'alternativas' => [
                        ['3', true],
                        ['2', false],
                        ['4', false],
                        ['infinitas', false],
                    ]],
                    ['enunciado' => 'A diferença entre <code>for</code> e <code>while</code> é que...', 'alternativas' => [
                        ['for é típico para um número conhecido de repetições; while roda enquanto uma condição for verdadeira', true],
                        ['while é sempre mais rápido', false],
                        ['for não funciona no Arduino', false],
                        ['não há diferença nenhuma', false],
                    ]],
                ],
            ],
        ];
    }
}
