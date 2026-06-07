<?php

declare(strict_types=1);

namespace App\WebAuthn;

use InvalidArgumentException;
use RuntimeException;

final class SignatureVerifier
{
    public static function verify(string $data, string $signature, string $publicKeyPem, int $algorithm): bool
    {
        $key = openssl_pkey_get_public($publicKeyPem);

        if ($key === false) {
            throw new RuntimeException('Invalid public key');
        }

        if ($algorithm === -7) {
            foreach (self::ecdsaSignatureCandidates($signature) as $candidate) {
                if (openssl_verify($data, $candidate, $key, OPENSSL_ALGO_SHA256) === 1) {
                    return true;
                }
            }

            return false;
        }

        return openssl_verify($data, $signature, $key, OPENSSL_ALGO_SHA256) === 1;
    }

    /** @return list<string> */
    private static function ecdsaSignatureCandidates(string $signature): array
    {
        $candidates = [];

        if (strlen($signature) === 64) {
            $candidates[] = self::ecdsaRawToDer($signature);
        }

        if ($signature !== '' && ord($signature[0]) === 0x30) {
            $candidates[] = $signature;
        }

        if ($candidates === [] && $signature !== '') {
            $candidates[] = $signature;
        }

        return array_values(array_unique($candidates));
    }

    private static function ecdsaRawToDer(string $raw): string
    {
        if (strlen($raw) !== 64) {
            throw new InvalidArgumentException('Invalid ECDSA raw signature length');
        }

        $r = CoseKey::derInteger(substr($raw, 0, 32));
        $s = CoseKey::derInteger(substr($raw, 32, 32));
        $seq = $r . $s;

        return "\x30" . CoseKey::derLength(strlen($seq)) . $seq;
    }
}
