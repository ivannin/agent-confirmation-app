<?php

declare(strict_types=1);

namespace App\WebAuthn;

use InvalidArgumentException;

final class CoseKey
{
    /**
     * @param array<int|string, mixed> $cose
     */
    public static function toPem(array $cose): string
    {
        $kty = $cose[1] ?? $cose['kty'] ?? null;

        return match ($kty) {
            2 => self::ec2ToPem($cose),
            3 => self::rsaToPem($cose),
            default => throw new InvalidArgumentException('Unsupported COSE key type'),
        };
    }

    public static function algorithm(array $cose): int
    {
        return (int) ($cose[3] ?? $cose['alg'] ?? -7);
    }

    /** @param array<int|string, mixed> $cose */
    private static function ec2ToPem(array $cose): string
    {
        $x = $cose[-2] ?? $cose['x'] ?? null;
        $y = $cose[-3] ?? $cose['y'] ?? null;

        if (!is_string($x) || !is_string($y)) {
            throw new InvalidArgumentException('Invalid EC2 COSE key');
        }

        $point = "\x04" . $x . $y;
        // id-ecPublicKey + prime256v1 (P-256)
        $algorithm = hex2bin('301306072a8648ce3d020106082a8648ce3d030107');
        $bitString = "\x03" . self::derLength(strlen($point) + 1) . "\x00" . $point;
        $spki = self::derSequence($algorithm . $bitString);

        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($spki), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }

    /** @param array<int|string, mixed> $cose */
    private static function rsaToPem(array $cose): string
    {
        $n = $cose[-1] ?? $cose['n'] ?? null;
        $e = $cose[-2] ?? $cose['e'] ?? null;

        if (!is_string($n) || !is_string($e)) {
            throw new InvalidArgumentException('Invalid RSA COSE key');
        }

        $modulus = self::derInteger($n);
        $exponent = self::derInteger($e);
        $sequence = self::derSequence($modulus . $exponent);
        $bitString = "\x03" . self::derLength(strlen($sequence) + 1) . "\x00" . $sequence;
        $oid = hex2bin('300d06092a864886f70d010101');
        $pubKey = self::derSequence($oid . $bitString);

        return "-----BEGIN PUBLIC KEY-----\n"
            . chunk_split(base64_encode($pubKey), 64, "\n")
            . "-----END PUBLIC KEY-----\n";
    }

    public static function derInteger(string $bytes): string
    {
        if ($bytes !== '' && (ord($bytes[0]) & 0x80) !== 0) {
            $bytes = "\x00" . $bytes;
        }

        return "\x02" . self::derLength(strlen($bytes)) . $bytes;
    }

    private static function derSequence(string $content): string
    {
        return "\x30" . self::derLength(strlen($content)) . $content;
    }

    public static function derLength(int $length): string
    {
        if ($length < 0x80) {
            return chr($length);
        }

        $bytes = ltrim(pack('N', $length), "\x00");

        return chr(0x80 | strlen($bytes)) . $bytes;
    }
}
