<?php

declare(strict_types=1);

namespace App\Models;

final class AccountSession
{
    public function __construct(
        public readonly int $id,
        public readonly string $token,
        public readonly string $userEmail,
        public readonly string $status,
        public readonly ?string $webauthnChallenge,
        public readonly string $createdAt,
        public readonly string $expiresAt,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['token'],
            (string) $row['user_email'],
            (string) $row['status'],
            isset($row['webauthn_challenge']) ? (string) $row['webauthn_challenge'] : null,
            (string) $row['created_at'],
            (string) $row['expires_at'],
        );
    }

    public function isActive(): bool
    {
        return $this->status === 'active' && !$this->isExpired();
    }

    public function isExpired(): bool
    {
        return strtotime($this->expiresAt) < time();
    }
}
