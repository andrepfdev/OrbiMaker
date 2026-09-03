<?php

namespace App\Config;

/**
 * Lista fixa de anos escolares para o perfil do aluno (`users.ano_escolar`).
 * Espelha `web/src/data/anosEscolares.ts` — mantenha os dois em sincronia.
 */
final class AnosEscolares
{
    /** code => rótulo legível */
    public const LABELS = [
        'infantil' => 'Educação Infantil',
        'ef1'      => '1º ano (Fundamental)',
        'ef2'      => '2º ano (Fundamental)',
        'ef3'      => '3º ano (Fundamental)',
        'ef4'      => '4º ano (Fundamental)',
        'ef5'      => '5º ano (Fundamental)',
        'ef6'      => '6º ano (Fundamental)',
        'ef7'      => '7º ano (Fundamental)',
        'ef8'      => '8º ano (Fundamental)',
        'ef9'      => '9º ano (Fundamental)',
        'em1'      => '1ª série (Médio)',
        'em2'      => '2ª série (Médio)',
        'em3'      => '3ª série (Médio)',
    ];

    /** @return list<string> */
    public static function codes(): array
    {
        return array_keys(self::LABELS);
    }

    public static function label(?string $code): ?string
    {
        return $code === null ? null : (self::LABELS[$code] ?? $code);
    }

    public static function isValid(?string $code): bool
    {
        return $code !== null && isset(self::LABELS[$code]);
    }
}
