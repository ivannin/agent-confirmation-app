<?php

declare(strict_types=1);

namespace App\Models;

final class ConfirmationSession
{
    public function __construct(
        public readonly int $id,
        public readonly string $token,
        public readonly string $agentRequestId,
        public readonly string $agentSessionId,
        public readonly string $userEmail,
        public readonly string $shortCode,
        /** @var list<string> */
        public readonly array $fakeCodes,
        public readonly string $status,
        public readonly int $attempts,
        public readonly ?string $webauthnChallenge,
        public readonly string $createdAt,
        public readonly string $expiresAt,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        $fakeCodes = json_decode((string) ($row['fake_codes'] ?? '[]'), true);

        return new self(
            (int) $row['id'],
            (string) $row['token'],
            (string) $row['agent_request_id'],
            (string) $row['agent_session_id'],
            (string) $row['user_email'],
            (string) $row['short_code'],
            is_array($fakeCodes) ? $fakeCodes : [],
            (string) $row['status'],
            (int) $row['attempts'],
            isset($row['webauthn_challenge']) ? (string) $row['webauthn_challenge'] : null,
            (string) $row['created_at'],
            (string) $row['expires_at'],
        );
    }

    public function isPending(): bool
    {
        return $this->status === 'pending';
    }

    public function isExpired(): bool
    {
        return strtotime($this->expiresAt) < time();
    }

    /** @return list<string> */
    public function allCodesShuffled(): array
    {
        $codes = array_merge([$this->shortCode], $this->fakeCodes);
        shuffle($codes);

        return $codes;
    }
}
