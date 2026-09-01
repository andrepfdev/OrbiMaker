<?php

namespace App\Libraries;

class HashGenerator
{
    private const ALPHABET = '0123456789abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ';
    private const LENGTH = 20;

    public static function generate(): string
    {
        $hash = '';
        $alphabetLength = strlen(self::ALPHABET);

        for ($i = 0; $i < self::LENGTH; $i++) {
            $hash .= self::ALPHABET[random_int(0, $alphabetLength - 1)];
        }

        return $hash;
    }

    public static function generateUnique(callable $existsCallback): string
    {
        do {
            $hash = self::generate();
        } while ($existsCallback($hash));

        return $hash;
    }
}
