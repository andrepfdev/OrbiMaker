<?php

/**
 * gen-bncc.php — extrai as habilidades da BNCC Computação de material-base/
 * e grava app/Database/Seeds/data/bncc-habilidades.php (array PHP commitado).
 *
 * O BnccHabilidadesSeeder lê esse arquivo — assim o seed não depende de
 * material-base/ estar presente em deploy.
 *
 * Uso:  php backend/scripts/gen-bncc.php        (a partir da raiz do repo)
 *       php scripts/gen-bncc.php                (a partir de backend/)
 */

$repoRoot = is_dir(__DIR__ . '/../../material-base')
    ? realpath(__DIR__ . '/../..')
    : realpath(__DIR__ . '/..');

$base = $repoRoot . '/material-base/bncc-computacao';
if (!is_dir($base)) {
    fwrite(STDERR, "erro: não encontrei material-base/bncc-computacao em {$repoRoot}\n");
    exit(1);
}

$globs = [
    "$base/educacao-infantil/EI*.md",
    "$base/ensino-fundamental/[1-9]-ano/EF*.md",
    "$base/ensino-fundamental/por-etapa-1-ao-5-ano/EF15*.md",
    "$base/ensino-fundamental/por-etapa-6-ao-9-ano/EF69*.md",
    "$base/ensino-medio/EM*.md",
];

$eixoMap = [
    'PENSAMENTO COMPUTACIONAL' => 'Pensamento Computacional',
    'MUNDO DIGITAL'            => 'Mundo Digital',
    'CULTURA DIGITAL'          => 'Cultura Digital',
];

function frontmatter(string $md): array
{
    if (!preg_match('/^---\R(.*?)\R---/s', $md, $m)) {
        return [];
    }
    $fm = [];
    foreach (preg_split('/\R/', $m[1]) as $line) {
        if (!preg_match('/^([a-z_]+):\s*(.*)$/', trim($line), $kv)) {
            continue;
        }
        $val = trim($kv[2], " \t\"'");
        $fm[$kv[1]] = ($val === '' || strtolower($val) === 'null') ? null : $val;
    }
    return $fm;
}

function habilidadeTexto(string $md, string $codigo): ?string
{
    if (preg_match('/##\s*Habilidade\s*\R+\(' . preg_quote($codigo, '/') . '\)\s*(.+?)(?:\R\R|\R##|\z)/s', $md, $m)) {
        return trim(preg_replace('/\s+/', ' ', $m[1]));
    }
    return null;
}

$rows = [];
foreach ($globs as $pattern) {
    foreach (glob($pattern) ?: [] as $file) {
        $md = file_get_contents($file);
        $fm = frontmatter($md);
        $codigo = $fm['codigo'] ?? null;
        if (!$codigo || isset($rows[$codigo])) {
            continue;
        }

        $prefix = substr($codigo, 0, 2);
        $nivel  = ['EI' => 'infantil', 'EF' => 'fundamental', 'EM' => 'medio'][$prefix] ?? 'outro';
        $ano    = preg_match('/^EF(0[1-9])CO/', $codigo, $a) ? (int) $a[1] : null;
        $eixoUp = strtoupper((string) ($fm['eixo'] ?? ''));

        $rows[$codigo] = [
            'codigo' => $codigo,
            'nivel'  => $nivel,
            'ano'    => $ano,
            'etapa'  => $fm['etapa'] ?? '',
            'eixo'   => $eixoMap[$eixoUp] ?? '',
            'tema'   => $fm['tema'] ?? null,
            'texto'  => habilidadeTexto($md, $codigo) ?? '',
        ];
    }
}

ksort($rows);
$rows = array_values($rows);

$out = $repoRoot . '/backend/app/Database/Seeds/data/bncc-habilidades.php';
@mkdir(dirname($out), 0775, true);

$php = "<?php\n\n/**\n * Habilidades da BNCC Computação — GERADO por backend/scripts/gen-bncc.php\n"
     . " * a partir de material-base/bncc-computacao/. Não editar à mão.\n"
     . " * Consumido por App\\Database\\Seeds\\BnccHabilidadesSeeder.\n */\n\n"
     . "return " . var_export($rows, true) . ";\n";

file_put_contents($out, $php);

$semTexto = array_filter($rows, static fn ($r) => $r['texto'] === '');
printf(
    "gerado %s\n  %d habilidades (infantil=%d, fundamental=%d, medio=%d)%s\n",
    str_replace($repoRoot . '/', '', $out),
    count($rows),
    count(array_filter($rows, static fn ($r) => $r['nivel'] === 'infantil')),
    count(array_filter($rows, static fn ($r) => $r['nivel'] === 'fundamental')),
    count(array_filter($rows, static fn ($r) => $r['nivel'] === 'medio')),
    $semTexto ? "\n  AVISO: " . count($semTexto) . " sem texto: " . implode(', ', array_column($semTexto, 'codigo')) : ''
);
