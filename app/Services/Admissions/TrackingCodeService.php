<?php

namespace App\Services\Admissions;

class TrackingCodeService
{
    private const ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ23456789';

    public function generate(): string
    {
        $code = '';
        $alphabetLength = strlen(self::ALPHABET);

        for ($position = 0; $position < 8; $position++) {
            $code .= self::ALPHABET[random_int(0, $alphabetLength - 1)];
        }

        return $code;
    }

    public function hash(string $code): string
    {
        // L’empreinte HMAC permet de vérifier le code sans conserver sa valeur en clair.
        return hash_hmac('sha256', strtoupper(trim($code)), (string) config('app.key'));
    }
}
