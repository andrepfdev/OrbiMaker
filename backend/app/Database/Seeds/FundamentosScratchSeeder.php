<?php

namespace App\Database\Seeds;

use App\Models\JornadaModel;
use CodeIgniter\Database\Seeder;

/**
 * Jornada "Fundamentos de Scratch (TurboWarp)" — demonstração, não roda em produção.
 * Sem região. Área "Programação em Blocos". 5 missões, ~10 aulas cada (curtas).
 *
 * Mesma infra dos outros seeders de jornada (limparJornada, inserirMissao,
 * inserirMaterial, inserirQuiz). Idempotente pelo slug.
 * Uso: php spark db:seed FundamentosScratchSeeder   (ou via DemoOrbiSeeder)
 */
class FundamentosScratchSeeder extends Seeder
{
    private const SLUG      = 'fundamentos-scratch';
    private const VIDEO_YT  = 'https://www.youtube.com/watch?v=zJ-LqeX_fLU';

    public function run()
    {
        if (ENVIRONMENT === 'production') {
            throw new \RuntimeException('FundamentosScratchSeeder não roda em produção.');
        }

        $db = $this->db;

        $autorId = (int) ($db->table('users')->where('email', 'formador@orbimaker.com.br')->get()->getRowArray()['id']
            ?? $db->table('users')->where('email', 'professor@orbimaker.com.br')->get()->getRowArray()['id']
            ?? 0);
        if (!$autorId) {
            throw new \RuntimeException('Rode o OrbiCitySeeder/FormadorDemoSeeder antes.');
        }

        $areaId = (int) ($db->table('area_conhecimento')->where('area', 'Programação em Blocos')->get()->getRowArray()['id']
            ?? $db->table('area_conhecimento')->where('area', 'Computação')->get()->getRowArray()['id']
            ?? $db->table('area_conhecimento')->get()->getRowArray()['id']);
        $etapaId = (int) ($db->table('etapa_ensino')->where('etapa', 'Ensino Fundamental')->get()->getRowArray()['id']
            ?? $db->table('etapa_ensino')->get()->getRowArray()['id']);

        $this->limparJornada($db);

        $jornadaModel = new JornadaModel();
        $jornadaModel->insert([
            'titulo'               => 'Fundamentos de Scratch (TurboWarp)',
            'descricao'            => 'Programar arrastando blocos, com o TurboWarp — o Scratch turbinado que roda direto '
                . 'no navegador, sem instalar nada. Cinco missões e dezenas de aulas curtas: do primeiro movimento do gato '
                . 'até um mini-jogo publicado, cada conceito destrinchado passo a passo no ritmo do Método Orbi Maker.',
            'area_conhecimento_id' => $areaId,
            'etapa_ensino_id'      => $etapaId,
            'regiao'               => null,
            'nivel'                => 'iniciante',
            'criado_por'           => $autorId,
            'slug'                 => self::SLUG,
            'area_color'           => 'teal',
            'publicada'            => 1,
            'restrita'             => 0,
            'duracao'              => '8h',
            'capa_url'             => 'capa-fundamentos-scratch.webp',
        ]);
        $jornadaId = (int) $jornadaModel->getInsertID();

        $missoes = [$this->missao1(), $this->missao2(), $this->missao3(), $this->missao4(), $this->missao5()];
        $totalAulas = 0;
        foreach ($missoes as $ordem => $missao) {
            $missaoId = $this->inserirMissao($db, $jornadaId, $ordem + 1, $missao);
            foreach ($missao['aulas'] as $ordemAula => $aula) {
                $this->inserirMaterial($db, $missaoId, $ordemAula + 1, $aula);
                $totalAulas++;
            }
            $this->inserirQuiz($db, $missaoId, $missao['quiz']);
        }

        echo "FundamentosScratchSeeder: 'Fundamentos de Scratch (TurboWarp)' — 5 missões, {$totalAulas} aulas.\n";
    }

    // ─────────────────────────────────────────────────────────────────
    //  Infra
    // ─────────────────────────────────────────────────────────────────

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
            'duracao'        => $a['duracao'] ?? '8 min',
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
            'duracao'   => '9 min',
            'url'       => self::VIDEO_YT,
            'descricao' => 'Vídeo de apoio (material emprestado — placeholder).',
        ];
    }

    /** Aula de texto curta. */
    private function t(string $titulo, string $html, string $duracao = '8 min'): array
    {
        return ['titulo' => $titulo, 'duracao' => $duracao, 'html' => $html];
    }

    // ─────────────────────────────────────────────────────────────────
    //  Missão 1 — O palco e o primeiro movimento
    // ─────────────────────────────────────────────────────────────────

    private function missao1(): array
    {
        return [
            'titulo'    => 'Missão 1 — O palco e o primeiro movimento',
            'descricao' => 'Abrir o TurboWarp, conhecer a tela e fazer o primeiro sprite se mexer ao clicar na bandeira.',
            'objetivo'  => 'Reconhecer os elementos da tela do TurboWarp, montar uma pilha de blocos que executa em sequência '
                . 'a partir do evento "quando a bandeira verde for clicada" e usar blocos de movimento, aparência e posição.',
            'bncc'      => ['EF06CO02', 'EF06CO03'],
            'xp'        => 3,
            'aulas'     => [
                $this->t('Descobrir: o que é programar com blocos',
                    '<h2>Programar arrastando peças</h2>'
                    . '<p>Programar com blocos é montar um comando encaixando peças que se conectam como um quebra-cabeça. '
                    . 'Cada bloco é uma instrução; a pilha de blocos é o seu <strong>algoritmo</strong>. Você não escreve '
                    . 'texto: você <em>arrasta</em> e <em>encaixa</em>, e o computador faz exatamente o que a pilha diz, na ordem.</p>'
                    . '<p>É a mesma ideia da programação "de verdade" — sequência, repetição, decisão — só que sem se preocupar '
                    . 'com ponto e vírgula. Depois de dominar aqui, os conceitos passam para qualquer linguagem.</p>'),
                $this->t('Descobrir: o TurboWarp',
                    '<h2>O que é o TurboWarp</h2>'
                    . '<p>O <strong>TurboWarp</strong> é o Scratch "turbinado": mesma linguagem de blocos, roda <strong>direto no '
                    . 'navegador</strong> em <code>turbowarp.org</code>, sem instalar nada, é mais rápido e tem blocos e '
                    . 'recursos a mais. Projetos são compatíveis com o Scratch (arquivo <code>.sb3</code>).</p>'
                    . '<h2>Comece assim</h2>'
                    . '<ol><li>Abra <code>turbowarp.org</code>.</li><li>Clique em <strong>Criar</strong>.</li>'
                    . '<li>Pronto — você já está num projeto novo, com o gato no palco.</li></ol>'),
                $this->videoAula('um passeio pela tela do TurboWarp'),
                $this->t('Construir: a tela por partes',
                    '<h2>Os quatro cantos</h2>'
                    . '<ul>'
                    . '<li><strong>Palco</strong> (canto superior direito): onde o projeto acontece. Botão <span>⚑ verde</span> '
                    . 'inicia, <span>⏹ vermelho</span> para tudo.</li>'
                    . '<li><strong>Sprites</strong> (abaixo do palco): a lista de "atores". Cada sprite tem seus próprios blocos.</li>'
                    . '<li><strong>Paleta de blocos</strong> (esquerda): as categorias coloridas — Movimento, Aparência, Som, '
                    . 'Eventos, Controle, Sensores, Operadores, Variáveis.</li>'
                    . '<li><strong>Área de código</strong> (centro): onde você solta e encaixa os blocos.</li>'
                    . '</ul>'),
                $this->t('Construir: o primeiro bloco',
                    '<h2>Fazer o gato andar</h2>'
                    . '<ol>'
                    . '<li>Clique na categoria <strong>Movimento</strong> (azul).</li>'
                    . '<li>Arraste <code>mova 10 passos</code> para a área de código.</li>'
                    . '<li>Clique no bloco. O gato dá um pulinho para a direita.</li>'
                    . '<li>Troque o <code>10</code> por <code>50</code> e clique de novo — anda mais.</li>'
                    . '</ol>'
                    . '<p>Clicar num bloco solto o executa uma vez. É ótimo pra testar rápido.</p>'),
                $this->t('Construir: encaixar blocos vira sequência',
                    '<h2>Uma pilha executa de cima pra baixo</h2>'
                    . '<p>Arraste mais blocos e encaixe embaixo do primeiro (eles "grudam" com um encaixe):</p>'
                    . '<ol><li><code>mova 50 passos</code></li><li><code>gire ↻ 90 graus</code></li>'
                    . '<li><code>mova 50 passos</code></li><li><code>gire ↻ 90 graus</code></li></ol>'
                    . '<p>Clique na pilha: o gato faz meio quadrado. A ordem importa — troque dois blocos de lugar e o '
                    . 'caminho muda. Isso é <strong>sequência</strong>.</p>'),
                $this->t('Construir: o gatilho — quando ⚑ clicada',
                    '<h2>Começar do jeito certo</h2>'
                    . '<p>Clicar na pilha na mão serve pra testar, mas o projeto precisa começar sozinho. Na categoria '
                    . '<strong>Eventos</strong> (amarela), pegue <code>quando ⚑ clicada</code> e encaixe <em>no topo</em> da '
                    . 'sua pilha.</p>'
                    . '<p>Agora, ao clicar na bandeira verde acima do palco, a pilha inteira roda. Todo script "de verdade" '
                    . 'começa com um bloco de evento.</p>'),
                $this->t('Construir: aparência',
                    '<h2>Falar, pensar, trocar de visual</h2>'
                    . '<p>Na categoria <strong>Aparência</strong> (roxa):</p>'
                    . '<ul><li><code>diga "Olá!" por 2 segundos</code> — balão de fala temporário.</li>'
                    . '<li><code>pense "hmm..."</code> — balão de pensamento.</li>'
                    . '<li><code>próximo traje</code> — troca a imagem do sprite (útil pra animar um caminhar).</li>'
                    . '<li><code>mude tamanho para 50</code> — 50% do tamanho.</li></ul>'
                    . '<p>Monte: <code>quando ⚑ clicada</code> → <code>diga "Vou andar!" por 1 s</code> → <code>mova 100 passos</code>.</p>'),
                $this->t('Construir: onde as coisas ficam (x, y)',
                    '<h2>O palco é uma grade</h2>'
                    . '<p>O centro do palco é o ponto <strong>x: 0, y: 0</strong>. <code>x</code> cresce para a direita '
                    . '(até ~240) e diminui para a esquerda (até ~-240). <code>y</code> cresce para cima (~180) e diminui '
                    . 'para baixo (~-180).</p>'
                    . '<p>Blocos úteis de Movimento: <code>vá para x: 0 y: 0</code> (volta ao centro), '
                    . '<code>deslize 1 s para x: 100 y: 50</code> (movimento suave), <code>adicione 10 a x</code>.</p>'),
                $this->t('Testar e compartilhar',
                    '<h2>Rodar, observar, ajustar</h2>'
                    . '<ul><li>O gato some da tela? Comece o script com <code>vá para x: 0 y: 0</code>.</li>'
                    . '<li>Nada acontece ao clicar na ⚑? Confira se a pilha começa com <code>quando ⚑ clicada</code>.</li>'
                    . '<li>Vai rápido demais? Ponha <code>espere 0.5 segundos</code> entre os passos.</li></ul>'
                    . '<h2>Compartilhar</h2>'
                    . '<p>Salve o projeto: <strong>Arquivo → Salvar no computador</strong> (gera um <code>.sb3</code>). '
                    . 'Escreva em uma frase a diferença entre "clicar em blocos soltos" e "ter um script que começa na bandeira".</p>'),
            ],
            'quiz' => [
                'titulo'    => 'Quiz — O palco e o primeiro movimento',
                'descricao' => 'Tela do TurboWarp, sequência e o bloco de evento.',
                'questoes'  => [
                    ['enunciado' => 'O que o bloco <code>quando ⚑ clicada</code> faz?', 'alternativas' => [
                        ['Inicia a pilha de blocos abaixo dele quando a bandeira verde é clicada', true],
                        ['Faz o sprite andar 10 passos', false],
                        ['Salva o projeto', false],
                        ['Apaga todos os blocos', false],
                    ]],
                    ['enunciado' => 'Numa pilha de blocos, a ordem de execução é...', 'alternativas' => [
                        ['de cima para baixo', true],
                        ['de baixo para cima', false],
                        ['aleatória', false],
                        ['todos ao mesmo tempo', false],
                    ]],
                    ['enunciado' => 'No palco do Scratch/TurboWarp, o ponto x: 0, y: 0 fica...', 'alternativas' => [
                        ['no centro do palco', true],
                        ['no canto inferior esquerdo', false],
                        ['fora da tela', false],
                        ['onde o sprite nasceu, sempre', false],
                    ]],
                ],
            ],
        ];
    }

    // ─────────────────────────────────────────────────────────────────
    //  Missão 2 — Repetir sem cansar
    // ─────────────────────────────────────────────────────────────────

    private function missao2(): array
    {
        return [
            'titulo'    => 'Missão 2 — Repetir sem cansar',
            'descricao' => 'Os três laços do Scratch e a extensão Caneta para desenhar com repetição.',
            'objetivo'  => 'Usar os blocos de repetição (repita N, sempre, repita até que), inclusive aninhados, para evitar '
                . 'código duplicado, e aplicar isso desenhando polígonos com a extensão Caneta.',
            'bncc'      => ['EF06CO02', 'EF06CO04'],
            'xp'        => 3,
            'aulas'     => [
                $this->t('Descobrir: o problema de copiar e colar',
                    '<h2>Dez blocos iguais é sinal de alerta</h2>'
                    . '<p>Para o gato dar 10 pulinhos você poderia empilhar <code>mova 20 passos</code> dez vezes. Funciona — '
                    . 'mas se quiser mudar para 12 pulos, ou trocar 20 por 25, dá um trabalho enorme. Sempre que a mesma ação '
                    . 'se repete, existe um bloco melhor: o <strong>laço</strong>.</p>'),
                $this->t('Descobrir: os três laços',
                    '<h2>Categoria Controle (laranja)</h2>'
                    . '<ul>'
                    . '<li><code>repita 10</code> — roda o que está dentro <strong>10 vezes</strong> e para.</li>'
                    . '<li><code>sempre</code> — roda <strong>para sempre</strong> (não tem fim; o script fica "vivo").</li>'
                    . '<li><code>repita até que &lt;...&gt;</code> — roda <strong>enquanto a condição for falsa</strong> e para quando ela vira verdadeira.</li>'
                    . '</ul>'
                    . '<p>Os blocos "abraçam" os comandos de dentro — repare no encaixe em formato de C.</p>'),
                $this->t('Construir: um quadrado com repita',
                    '<h2>4 lados iguais</h2>'
                    . '<pre data-arquivo="quadrado.txt"><code class="language-cpp">quando bandeira clicada'
                    . "\n" . 'vá para x: 0 y: 0'
                    . "\n" . 'repita 4 vezes {'
                    . "\n" . '  mova 80 passos'
                    . "\n" . '  gire 90 graus'
                    . "\n" . '}'
                    . '</code></pre>'
                    . '<p>Quatro repetições de "anda e vira 90°" fecham um quadrado. Um bloco no lugar de oito.</p>'),
                $this->t('Construir: ângulo = 360 ÷ lados',
                    '<h2>Trocar a forma trocando dois números</h2>'
                    . '<p>Para qualquer polígono regular, o giro é <strong>360 dividido pelo número de lados</strong>:</p>'
                    . '<ul><li>Triângulo: <code>repita 3</code>, <code>gire 120</code>.</li>'
                    . '<li>Pentágono: <code>repita 5</code>, <code>gire 72</code>.</li>'
                    . '<li>Círculo (quase): <code>repita 36</code>, <code>gire 10</code>.</li></ul>'
                    . '<p>Mude só os dois números e a forma muda. Isso é o poder do laço.</p>'),
                $this->t('Construir: sempre + tocar na borda',
                    '<h2>O gato que não para</h2>'
                    . '<pre data-arquivo="anda_sempre.txt"><code class="language-cpp">quando bandeira clicada'
                    . "\n" . 'sempre {'
                    . "\n" . '  mova 4 passos'
                    . "\n" . '  se tocando na borda, volte'
                    . "\n" . '}'
                    . '</code></pre>'
                    . '<p>O <code>sempre</code> mantém o gato andando; <code>se tocando na borda, volte</code> faz ele quicar. '
                    . 'Sem o <code>sempre</code>, ele daria só 4 passos.</p>'),
                $this->t('Construir: espere para controlar o ritmo',
                    '<h2>Segurar entre uma volta e outra</h2>'
                    . '<p>Dentro de um laço, o computador roda tão rápido que você nem vê. Ponha <code>espere 0.2 segundos</code> '
                    . 'dentro do <code>repita</code> para acompanhar cada passo. Diminua o número para acelerar, aumente para '
                    . 'devagar. Bom para animações e para depurar.</p>'),
                $this->t('Construir: a extensão Caneta',
                    '<h2>Desenhar por onde o sprite passa</h2>'
                    . '<p>Clique no botão <strong>Adicionar Extensão</strong> (canto inferior esquerdo) e escolha '
                    . '<strong>Caneta</strong>. Aparecem blocos verdes:</p>'
                    . '<ul><li><code>apague tudo</code> — limpa o palco.</li>'
                    . '<li><code>use a caneta</code> — começa a desenhar.</li>'
                    . '<li><code>levante a caneta</code> — para de desenhar.</li>'
                    . '<li><code>mude a cor da caneta</code>, <code>mude a espessura</code>.</li></ul>'
                    . '<p>Ponha <code>apague tudo</code> e <code>use a caneta</code> antes do seu <code>repita</code> do polígono.</p>'),
                $this->t('Construir: laço dentro de laço',
                    '<h2>Aninhar repetições</h2>'
                    . '<p>Um <code>repita</code> pode ficar dentro de outro. Para carimbar uma <strong>grade</strong> de 5×5:</p>'
                    . '<pre data-arquivo="grade.txt"><code class="language-cpp">repita 5 vezes {         // linhas'
                    . "\n" . '  repita 5 vezes {       // colunas'
                    . "\n" . '    carimbe'
                    . "\n" . '    adicione 40 a x'
                    . "\n" . '  }'
                    . "\n" . '  adicione 40 a y'
                    . "\n" . '  mude x para -80'
                    . "\n" . '}'
                    . '</code></pre>'
                    . '<p>O laço de dentro faz uma linha; o de fora repete a linha, descendo.</p>'),
                $this->videoAula('fazendo um espirógrafo com repetição'),
                $this->t('Testar e compartilhar',
                    '<h2>O desenho não fecha</h2>'
                    . '<p>Se o polígono fica "aberto", o ângulo está errado — confira <code>360 ÷ lados</code>. Se some tudo, '
                    . 'você esqueceu o <code>use a caneta</code> ou o sprite está fora do palco.</p>'
                    . '<h2>Compartilhar</h2>'
                    . '<p>Faça um <strong>espirógrafo</strong>: um <code>repita 20</code> que, a cada volta, desenha um polígono '
                    . 'e gira um pouco o sprite (<code>gire 18 graus</code>). Publique e explique por que <code>repita</code> é '
                    . 'melhor do que dezenas de blocos iguais.</p>'),
            ],
            'quiz' => [
                'titulo'    => 'Quiz — Repetir sem cansar',
                'descricao' => 'Os três laços, ângulo do polígono e laços aninhados.',
                'questoes'  => [
                    ['enunciado' => 'Qual laço roda o conteúdo um número fixo de vezes e depois para?', 'alternativas' => [
                        ['<code>repita 10</code>', true],
                        ['<code>sempre</code>', false],
                        ['<code>quando ⚑ clicada</code>', false],
                        ['<code>diga</code>', false],
                    ]],
                    ['enunciado' => 'Para desenhar um pentágono regular com <code>repita 5</code>, o giro a cada lado é...', 'alternativas' => [
                        ['72 graus (360 ÷ 5)', true],
                        ['90 graus', false],
                        ['5 graus', false],
                        ['360 graus', false],
                    ]],
                    ['enunciado' => 'O bloco <code>sempre</code> serve para...', 'alternativas' => [
                        ['repetir o conteúdo sem fim, mantendo o script ativo', true],
                        ['rodar o conteúdo uma única vez', false],
                        ['parar o projeto', false],
                        ['esperar o usuário clicar', false],
                    ]],
                ],
            ],
        ];
    }

    // ─────────────────────────────────────────────────────────────────
    //  Missão 3 — Eventos e mensagens
    // ─────────────────────────────────────────────────────────────────

    private function missao3(): array
    {
        return [
            'titulo'    => 'Missão 3 — Eventos e mensagens',
            'descricao' => 'Reagir a teclas e cliques, rodar vários scripts ao mesmo tempo e fazer sprites conversarem por mensagens.',
            'objetivo'  => 'Usar blocos de evento (tecla, clique) para disparar scripts, entender scripts paralelos e '
                . 'coordenar sprites e cenários com "transmita" / "quando eu receber" e "transmita e espere".',
            'bncc'      => ['EF06CO03', 'EF09CO03'],
            'xp'        => 4,
            'aulas'     => [
                $this->t('Descobrir: o que é um evento',
                    '<h2>"Quando isto acontecer, faça aquilo"</h2>'
                    . '<p>Um <strong>evento</strong> é algo que acontece e faz um script começar: clicar na bandeira, apertar '
                    . 'uma tecla, clicar num sprite, o palco trocar de cenário, receber uma mensagem. Cada evento é um bloco '
                    . 'amarelo com o topo arredondado — ele fica no <em>começo</em> de uma pilha.</p>'
                    . '<p>Um mesmo sprite pode ter <strong>vários</strong> scripts, cada um começando com um evento diferente.</p>'),
                $this->t('Descobrir: vários scripts ao mesmo tempo',
                    '<h2>Paralelismo</h2>'
                    . '<p>No Scratch, se você tem dois scripts que começam com <code>quando ⚑ clicada</code>, os dois rodam '
                    . '<strong>ao mesmo tempo</strong>. Um pode ficar animando o traje num <code>sempre</code> enquanto o '
                    . 'outro move o sprite. Pense em cada script como um "trabalhador" independente.</p>'),
                $this->t('Construir: quando tecla pressionada',
                    '<h2>Pular com a barra de espaço</h2>'
                    . '<pre data-arquivo="pular.txt"><code class="language-cpp">quando tecla [espaço] pressionada'
                    . "\n" . 'repita 10 { adicione 10 a y }   // sobe'
                    . "\n" . 'repita 10 { adicione -10 a y }  // desce'
                    . '</code></pre>'
                    . '<p>Troque <code>[espaço]</code> por <code>[seta para cima]</code> ou qualquer letra. Cada tecla pode '
                    . 'disparar um script.</p>'),
                $this->t('Construir: quando este sprite for clicado',
                    '<h2>O sprite responde ao clique</h2>'
                    . '<p>Use <code>quando este sprite for clicado</code> (Eventos) para um botão ou um personagem clicável:</p>'
                    . '<pre data-arquivo="clique.txt"><code class="language-cpp">quando este sprite for clicado'
                    . "\n" . 'toque o som [Pop]'
                    . "\n" . 'mude o efeito [cor] por 25'
                    . "\n" . 'espere 0.3 segundos'
                    . "\n" . 'remova efeitos gráficos'
                    . '</code></pre>'),
                $this->t('Construir: um segundo sprite',
                    '<h2>Cada sprite tem sua própria área de código</h2>'
                    . '<p>Clique no botão <strong>Escolher um Sprite</strong> (canto inferior direito) e adicione outro. '
                    . 'Ao selecionar um sprite na lista, a área de código mostra <em>só os blocos dele</em>. Blocos não são '
                    . 'compartilhados — cada ator tem seu roteiro.</p>'),
                $this->t('Construir: transmita e quando eu receber',
                    '<h2>Um sprite avisa o outro</h2>'
                    . '<p>Sprites conversam por <strong>mensagens</strong> (Eventos):</p>'
                    . '<ul><li>Num sprite: <code>transmita [abrir_porta]</code> — envia o aviso para todo mundo.</li>'
                    . '<li>Noutro: <code>quando eu receber [abrir_porta]</code> → faz a porta abrir.</li></ul>'
                    . '<p>Crie o nome da mensagem no menu do bloco ("Nova mensagem"). É assim que uma ação de um sprite '
                    . 'dispara a reação de outro.</p>'),
                $this->t('Construir: transmita e espere',
                    '<h2>Cena em ordem</h2>'
                    . '<p><code>transmita [x]</code> envia e <strong>segue na hora</strong> (não espera). <code>transmita [x] e '
                    . 'espere</code> envia e <strong>só continua quando todos os "quando eu receber [x]" terminarem</strong>.</p>'
                    . '<p>Para um diálogo em ordem (A fala, depois B responde), use <code>transmita e espere</code> entre as '
                    . 'falas — senão os dois falam por cima.</p>'),
                $this->t('Construir: trocar de cenário',
                    '<h2>O palco também recebe mensagens</h2>'
                    . '<p>Selecione o <strong>Palco</strong> (à direita da lista de sprites). Ele tem cenários (fundos). Monte:</p>'
                    . '<pre data-arquivo="cenario.txt"><code class="language-cpp">quando eu receber [fase2]'
                    . "\n" . 'mude o cenário para [floresta]'
                    . '</code></pre>'
                    . '<p>Assim uma mensagem muda a cena inteira do projeto.</p>'),
                $this->videoAula('uma cena com dois personagens conversando'),
                $this->t('Testar e compartilhar',
                    '<h2>Falas atropeladas</h2>'
                    . '<p>Se os personagens falam ao mesmo tempo, faltou <code>transmita e espere</code> (ou um <code>espere</code> '
                    . 'entre as falas). Se a mensagem "não chega", confira se o nome dela é <em>exatamente</em> o mesmo nos dois '
                    . 'blocos.</p>'
                    . '<h2>Compartilhar</h2>'
                    . '<p>Monte uma cena curta: dois sprites que conversam <strong>em ordem</strong> (3 ou 4 falas) e, ao final, '
                    . 'uma mensagem troca o cenário. Publique e explique o papel da mensagem.</p>'),
            ],
            'quiz' => [
                'titulo'    => 'Quiz — Eventos e mensagens',
                'descricao' => 'Eventos, paralelismo e comunicação entre sprites.',
                'questoes'  => [
                    ['enunciado' => 'Dois scripts que começam com <code>quando ⚑ clicada</code> no mesmo sprite...', 'alternativas' => [
                        ['rodam ao mesmo tempo (em paralelo)', true],
                        ['nunca podem existir juntos', false],
                        ['o de baixo espera o de cima terminar', false],
                        ['cancelam um ao outro', false],
                    ]],
                    ['enunciado' => 'Como um sprite dispara uma reação em outro sprite?', 'alternativas' => [
                        ['com <code>transmita [mensagem]</code> e o outro usa <code>quando eu receber [mensagem]</code>', true],
                        ['clicando no outro sprite manualmente', false],
                        ['copiando os blocos para o outro', false],
                        ['não é possível — sprites são isolados', false],
                    ]],
                    ['enunciado' => 'Qual a diferença de <code>transmita e espere</code> para o <code>transmita</code> comum?', 'alternativas' => [
                        ['"e espere" só continua depois que todos os "quando eu receber" terminarem', true],
                        ['"e espere" envia a mensagem duas vezes', false],
                        ['não há diferença', false],
                        ['"e espere" só funciona no Palco', false],
                    ]],
                ],
            ],
        ];
    }

    // ─────────────────────────────────────────────────────────────────
    //  Missão 4 — Guardar e decidir
    // ─────────────────────────────────────────────────────────────────

    private function missao4(): array
    {
        return [
            'titulo'    => 'Missão 4 — Guardar e decidir',
            'descricao' => 'Variáveis para guardar valores (placar, vidas) e o bloco "se... então" para o projeto tomar decisões.',
            'objetivo'  => 'Criar e atualizar variáveis, usar "se / se-senão" com operadores de comparação e lógicos, e ler '
                . 'uma entrada do usuário com "pergunte e espere".',
            'bncc'      => ['EF06CO02', 'EF06CO05'],
            'xp'        => 4,
            'aulas'     => [
                $this->t('Descobrir: o que é uma variável',
                    '<h2>Uma caixa com nome</h2>'
                    . '<p>Uma <strong>variável</strong> guarda um valor que pode mudar durante o projeto: <code>pontos</code>, '
                    . '<code>vidas</code>, <code>tempo</code>, <code>nome</code>. Ela tem um <em>nome</em> e um <em>valor '
                    . 'atual</em>. Você lê o valor usando o bloquinho oval com o nome da variável.</p>'),
                $this->t('Descobrir: o que é uma condição',
                    '<h2>Verdadeiro ou falso</h2>'
                    . '<p>Uma <strong>condição</strong> é uma pergunta que só tem duas respostas: <em>sim/verdadeiro</em> ou '
                    . '<em>não/falso</em>. Ex.: "tocando no alvo?", "pontos = 10?". Os blocos de decisão são o '
                    . '<code>se &lt;condição&gt; então</code> e o <code>se &lt;condição&gt; então ... senão ...</code> '
                    . '(Controle, laranja). Condições vêm em blocos com pontas <strong>hexagonais</strong>.</p>'),
                $this->t('Construir: criar a variável pontos',
                    '<h2>Categoria Variáveis</h2>'
                    . '<ol><li>Clique em <strong>Variáveis</strong> → <strong>Criar uma variável</strong> → nome <code>pontos</code>.</li>'
                    . '<li>Aparecem os blocos: <code>mude pontos para 0</code>, <code>adicione 1 a pontos</code>, e o oval '
                    . '<code>pontos</code>.</li>'
                    . '<li>No <code>quando ⚑ clicada</code>, ponha <code>mude pontos para 0</code> — sempre zere no início.</li></ol>'),
                $this->t('Construir: um "clicker"',
                    '<h2>Cada clique vale um ponto</h2>'
                    . '<pre data-arquivo="clicker.txt"><code class="language-cpp">quando este sprite for clicado'
                    . "\n" . 'adicione 1 a pontos'
                    . "\n" . 'toque o som [Pop]'
                    . '</code></pre>'
                    . '<p><code>adicione 1 a pontos</code> soma ao valor que já existe. Clique várias vezes e veja subir.</p>'),
                $this->t('Construir: mostrar a variável no palco',
                    '<h2>O monitor</h2>'
                    . '<p>Marque a caixinha ao lado de <code>pontos</code> na paleta: aparece um <strong>monitor</strong> no '
                    . 'palco mostrando o valor em tempo real. Clique com o botão direito nele para trocar entre "normal", '
                    . '"leitura grande" e "controle deslizante". Use <code>mostre a variável</code> / <code>esconda</code> '
                    . 'para controlá-lo por blocos.</p>'),
                $this->t('Construir: se tocando em...',
                    '<h2>Reagir a um encontro</h2>'
                    . '<pre data-arquivo="colisao.txt"><code class="language-cpp">quando bandeira clicada'
                    . "\n" . 'sempre {'
                    . "\n" . '  se <tocando em [Alvo]?> então {'
                    . "\n" . '    adicione 1 a pontos'
                    . "\n" . '    vá para x: (número aleatório entre -200 e 200) y: (número aleatório entre -140 e 140)'
                    . "\n" . '  }'
                    . "\n" . '}'
                    . '</code></pre>'
                    . '<p>O <code>tocando em [Alvo]?</code> (Sensores) é a condição; dentro do <code>se</code> vai a reação.</p>'),
                $this->t('Construir: se... então... senão',
                    '<h2>Dois caminhos</h2>'
                    . '<p>Quando há uma resposta para "sim" <em>e outra</em> para "não", use o <code>se ... então ... senão</code>:</p>'
                    . '<pre data-arquivo="acertou.txt"><code class="language-cpp">se <resposta = "42"> então {'
                    . "\n" . '  diga "Acertou!" por 2 s'
                    . "\n" . '} senão {'
                    . "\n" . '  diga "Tente de novo." por 2 s'
                    . "\n" . '}'
                    . '</code></pre>'),
                $this->t('Construir: operadores',
                    '<h2>Comparar e combinar (Operadores, verde-claro)</h2>'
                    . '<ul><li>Comparação: <code>&lt;</code> , <code>=</code> , <code>&gt;</code> — ex.: <code>pontos &gt; 9</code>.</li>'
                    . '<li>Lógicos: <code>&lt;...&gt; e &lt;...&gt;</code> (as duas), <code>&lt;...&gt; ou &lt;...&gt;</code> (pelo menos uma), '
                    . '<code>não &lt;...&gt;</code> (inverte).</li>'
                    . '<li>Matemática: <code>+ - × /</code>, <code>número aleatório entre 1 e 6</code>, <code>resto da divisão</code>.</li></ul>'
                    . '<p>Ex.: <code>se &lt;pontos = 10&gt; então diga "Você venceu!"</code>.</p>'),
                $this->t('Construir: pergunte e espere',
                    '<h2>Ler uma resposta do usuário</h2>'
                    . '<p><code>pergunte "Qual seu nome?" e espere</code> (Sensores) mostra uma caixinha de texto e pausa até o '
                    . 'usuário responder. A resposta fica no bloco <code>resposta</code>. Guarde-a numa variável: '
                    . '<code>mude nome para (resposta)</code> e depois <code>diga (junte "Oi, " (nome))</code>.</p>'),
                $this->t('Testar e compartilhar',
                    '<h2>O placar não zera ao reiniciar</h2>'
                    . '<p>Se ao clicar na bandeira os pontos continuam do jogo anterior, falta <code>mude pontos para 0</code> '
                    . 'no início. Se o <code>se</code> "nunca acontece", teste a condição isolada (clique nela — ela acende '
                    . 'verdadeiro/falso).</p>'
                    . '<h2>Compartilhar</h2>'
                    . '<p>Faça um mini "quiz de 3 perguntas": usa <code>pergunte e espere</code>, compara a <code>resposta</code> '
                    . 'com <code>se ... senão</code>, soma <code>pontos</code> e mostra o total no fim. Publique.</p>'),
            ],
            'quiz' => [
                'titulo'    => 'Quiz — Guardar e decidir',
                'descricao' => 'Variáveis, condições e operadores.',
                'questoes'  => [
                    ['enunciado' => 'Para o placar começar do zero a cada partida, você precisa...', 'alternativas' => [
                        ['pôr <code>mude pontos para 0</code> logo após o <code>quando ⚑ clicada</code>', true],
                        ['criar a variável de novo toda vez', false],
                        ['esconder o monitor do palco', false],
                        ['usar <code>sempre</code> em vez de <code>repita</code>', false],
                    ]],
                    ['enunciado' => 'Qual bloco você usa quando há uma ação para "sim" <strong>e outra</strong> para "não"?', 'alternativas' => [
                        ['<code>se &lt;...&gt; então ... senão ...</code>', true],
                        ['<code>repita até que</code>', false],
                        ['<code>transmita</code>', false],
                        ['<code>sempre</code>', false],
                    ]],
                    ['enunciado' => 'O operador <code>&lt;A&gt; e &lt;B&gt;</code> é verdadeiro quando...', 'alternativas' => [
                        ['A e B são, os dois, verdadeiros', true],
                        ['pelo menos um dos dois é verdadeiro', false],
                        ['os dois são falsos', false],
                        ['A é falso', false],
                    ]],
                ],
            ],
        ];
    }

    // ─────────────────────────────────────────────────────────────────
    //  Missão 5 — Projeto: um mini-jogo
    // ─────────────────────────────────────────────────────────────────

    private function missao5(): array
    {
        return [
            'titulo'    => 'Missão 5 — Projeto: um mini-jogo',
            'descricao' => 'Juntar tudo — sprites, eventos, variáveis e decisões — num jogo de coletar, com inimigo, vidas, fim de jogo, e publicar.',
            'objetivo'  => 'Decompor um jogo em partes, implementá-las com os blocos aprendidos (movimento por teclas, alvo '
                . 'aleatório, colisão, perseguição, placar e vidas, fim de jogo) e empacotar/publicar o resultado no TurboWarp.',
            'bncc'      => ['EF06CO04', 'EF07CO05', 'EF07CO02', 'EF07CO11'],
            'xp'        => 5,
            'aulas'     => [
                $this->t('Descobrir: decompor o jogo',
                    '<h2>Quebrar em pedaços</h2>'
                    . '<p>Antes de arrastar bloco nenhum, liste o que o jogo precisa ter:</p>'
                    . '<ul><li>um <strong>herói</strong> que o jogador controla;</li>'
                    . '<li>um <strong>alvo</strong> para coletar, que reaparece em outro lugar;</li>'
                    . '<li>um <strong>placar</strong> (variável <code>pontos</code>);</li>'
                    . '<li>um <strong>inimigo</strong> e as <strong>vidas</strong>;</li>'
                    . '<li>uma condição de <strong>fim de jogo</strong>.</li></ul>'
                    . '<p>Cada item vira um script pequeno. Isso é <strong>decomposição</strong>.</p>'),
                $this->t('Descobrir: rascunho no papel',
                    '<h2>Planejar antes de programar</h2>'
                    . '<p>Desenhe o palco. Anote: quais <strong>sprites</strong>, quais <strong>variáveis</strong>, quais '
                    . '<strong>eventos</strong> disparam o quê, e as <strong>regras</strong> ("tocou no alvo → +1 ponto e alvo '
                    . 'reaparece"). Com o plano na mão, montar os blocos vira quase transcrição.</p>'),
                $this->t('Construir: herói pelas setas',
                    '<h2>Movimento com o teclado</h2>'
                    . '<pre data-arquivo="heroi.txt"><code class="language-cpp">quando bandeira clicada'
                    . "\n" . 'vá para x: 0 y: -120'
                    . "\n" . 'sempre {'
                    . "\n" . '  se <tecla [seta direita] pressionada?> então { adicione 5 a x }'
                    . "\n" . '  se <tecla [seta esquerda] pressionada?> então { adicione -5 a x }'
                    . "\n" . '  se <tecla [seta para cima] pressionada?> então { adicione 5 a y }'
                    . "\n" . '  se <tecla [seta para baixo] pressionada?> então { adicione -5 a y }'
                    . "\n" . '}'
                    . '</code></pre>'),
                $this->t('Construir: alvo em posição aleatória',
                    '<h2>Reaparecer em qualquer lugar</h2>'
                    . '<p>Crie um bloco personalizado <strong>Meus Blocos → Criar um Bloco</strong> chamado <code>reposicionar</code>:</p>'
                    . '<pre data-arquivo="alvo.txt"><code class="language-cpp">defina reposicionar'
                    . "\n" . 'vá para x: (número aleatório entre -200 e 200) y: (número aleatório entre -130 e 130)'
                    . '</code></pre>'
                    . '<p>Chame <code>reposicionar</code> no início e toda vez que o alvo for coletado. Bloco personalizado = reúso.</p>'),
                $this->t('Construir: coletar o alvo',
                    '<h2>Colisão herói × alvo</h2>'
                    . '<pre data-arquivo="coletar.txt"><code class="language-cpp">// no sprite Alvo'
                    . "\n" . 'quando bandeira clicada'
                    . "\n" . 'mude pontos para 0'
                    . "\n" . 'sempre {'
                    . "\n" . '  se <tocando em [Herói]?> então {'
                    . "\n" . '    adicione 1 a pontos'
                    . "\n" . '    toque o som [Coin]'
                    . "\n" . '    reposicionar'
                    . "\n" . '  }'
                    . "\n" . '}'
                    . '</code></pre>'),
                $this->t('Construir: inimigo que persegue',
                    '<h2>Ir na direção do herói</h2>'
                    . '<pre data-arquivo="inimigo.txt"><code class="language-cpp">quando bandeira clicada'
                    . "\n" . 'vá para x: 0 y: 150'
                    . "\n" . 'sempre {'
                    . "\n" . '  aponte para [Herói]'
                    . "\n" . '  mova 2 passos'
                    . "\n" . '}'
                    . '</code></pre>'
                    . '<p>Deixe o inimigo mais lento que o herói (2 contra 5) para o jogo ser justo.</p>'),
                $this->t('Construir: vidas',
                    '<h2>Perder uma vida ao ser pego</h2>'
                    . '<p>Crie a variável <code>vidas</code>. No inimigo (ou no herói):</p>'
                    . '<pre data-arquivo="vidas.txt"><code class="language-cpp">quando bandeira clicada'
                    . "\n" . 'mude vidas para 3'
                    . "\n" . 'sempre {'
                    . "\n" . '  se <tocando em [Herói]?> então {'
                    . "\n" . '    mude vidas por -1'
                    . "\n" . '    vá para x: 0 y: 150'
                    . "\n" . '    espere 1 segundo'
                    . "\n" . '  }'
                    . "\n" . '}'
                    . '</code></pre>'),
                $this->t('Construir: fim de jogo',
                    '<h2>Quando as vidas acabam</h2>'
                    . '<pre data-arquivo="fim.txt"><code class="language-cpp">quando bandeira clicada'
                    . "\n" . 'sempre {'
                    . "\n" . '  se <vidas = 0> então {'
                    . "\n" . '    transmita [fim de jogo]'
                    . "\n" . '    pare [todos]'
                    . "\n" . '  }'
                    . "\n" . '}'
                    . '</code></pre>'
                    . '<p>Outro sprite com <code>quando eu receber [fim de jogo]</code> mostra "Fim! Pontos: (pontos)".</p>'),
                $this->t('Construir: polimento',
                    '<h2>O que faz parecer um jogo de verdade</h2>'
                    . '<ul><li>Tela inicial: um sprite "Clique para começar" que, ao ser clicado, <code>transmita [começar]</code>; '
                    . 'os outros scripts começam com <code>quando eu receber [começar]</code> em vez da bandeira.</li>'
                    . '<li>Sons em cada evento (coletar, perder vida, fim).</li>'
                    . '<li>Mensagem de vitória: <code>se &lt;pontos = 20&gt; então transmita [venceu]</code>.</li>'
                    . '<li>Esconda os monitores de variável que o jogador não precisa ver.</li></ul>'),
                $this->t('Compartilhar: empacotar e publicar',
                    '<h2>Transformar em um site jogável</h2>'
                    . '<p>No TurboWarp: <strong>Arquivo → Empacotar projeto</strong>. Escolha <strong>HTML</strong>, ajuste o '
                    . 'título e o botão de "tela cheia", e baixe. Você recebe um arquivo <code>.html</code> que roda em qualquer '
                    . 'navegador — dá para hospedar e mandar o link.</p>'
                    . '<p>Também vale salvar o <code>.sb3</code> (Arquivo → Salvar no computador) como backup editável.</p>'
                    . '<h2>Entregar</h2>'
                    . '<p>Publique o jogo e escreva um "manual" curto: objetivo, controles, o que dá ponto, como se perde. '
                    . 'Liste dois bugs que você encontrou no caminho e como corrigiu (isso é <strong>depuração</strong>).</p>'),
            ],
            'quiz' => [
                'titulo'    => 'Quiz — Projeto: um mini-jogo',
                'descricao' => 'Decomposição, reúso, perseguição e publicação.',
                'questoes'  => [
                    ['enunciado' => 'Criar um bloco personalizado <code>reposicionar</code> e chamá-lo em vários lugares é um exemplo de...', 'alternativas' => [
                        ['decomposição e reúso', true],
                        ['paralelismo', false],
                        ['evento de teclado', false],
                        ['erro de lógica', false],
                    ]],
                    ['enunciado' => 'Para o inimigo ir sempre na direção do herói, você usa...', 'alternativas' => [
                        ['<code>aponte para [Herói]</code> seguido de <code>mova</code>, dentro de um <code>sempre</code>', true],
                        ['<code>vá para x: 0 y: 0</code> uma vez', false],
                        ['<code>diga "peguei você"</code>', false],
                        ['<code>pare todos</code>', false],
                    ]],
                    ['enunciado' => 'Como transformar o projeto num site jogável para enviar o link?', 'alternativas' => [
                        ['Arquivo → Empacotar projeto → HTML, no TurboWarp', true],
                        ['Arquivo → Salvar no computador (.sb3)', false],
                        ['tirar um print da tela', false],
                        ['copiar os blocos para um documento', false],
                    ]],
                ],
            ],
        ];
    }
}
