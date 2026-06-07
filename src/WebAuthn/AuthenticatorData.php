<?php

declare(strict_types=1);

namespace App\WebAuthn;

use InvalidArgumentException;
use RuntimeException;

final class AuthenticatorData
{
    private readonly string $rpIdHash;
    private readonly int $flags;
    private readonly int $signCount;
    private readonly ?string $credentialId;
    private readonly ?string $cosePublicKey;

    public function __construct(string $authData)
    {
        if (strlen($authData) < 37) {
            throw new InvalidArgumentException('Authenticator data too short');
        }

        $this->rpIdHash = substr($authData, 0, 32);
        $this->flags = ord($authData[32]);
        $this->signCount = unpack('N', substr($authData, 33, 4))[1];

        $credentialId = null;
        $cosePublicKey = null;

        if (($this->flags & 0x40) !== 0) {
            if (strlen($authData) < 55) {
                throw new InvalidArgumentException('Attested credential data missing');
            }

            $credIdLen = unpack('n', substr($authData, 53, 2))[1];
            $credStart = 55;
            $credEnd = $credStart + $credIdLen;

            if (strlen($authData) < $credEnd) {
                throw new InvalidArgumentException('Credential ID truncated');
            }

            $credentialId = substr($authData, $credStart, $credIdLen);
            $cosePublicKey = substr($authData, $credEnd);
        }

        $this->credentialId = $credentialId;
        $this->cosePublicKey = $cosePublicKey;
    }

    public function verifyRpId(string $rpId): void
    {
        $expected = hash('sha256', $rpId, true);

        if (!hash_equals($expected, $this->rpIdHash)) {
            throw new RuntimeException('RP ID hash mismatch');
        }
    }

    public function verifyUserPresent(): void
    {
        if (($this->flags & 0x01) === 0) {
            throw new RuntimeException('User not present');
        }
    }

    public function verifyUserVerified(): void
    {
        if (($this->flags & 0x04) === 0) {
            throw new RuntimeException('User not verified');
        }
    }

    public function signCount(): int
    {
        return $this->signCount;
    }

    public function credentialId(): ?string
    {
        return $this->credentialId;
    }

    public function cosePublicKey(): ?string
    {
        return $this->cosePublicKey;
    }
}
