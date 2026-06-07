<?php

declare(strict_types=1);

namespace App\Models;

final class PasskeyCredential
{
    public function __construct(
        public readonly int $id,
        public readonly string $userEmail,
        public readonly string $credentialId,
        public readonly string $publicKey,
        public readonly int $signCount,
        public readonly string $createdAt,
        public readonly ?string $name,
    ) {
    }

    /** @param array<string, mixed> $row */
    public static function fromRow(array $row): self
    {
        return new self(
            (int) $row['id'],
            (string) $row['user_email'],
            (string) $row['credential_id'],
            (string) $row['public_key'],
            (int) $row['sign_count'],
            (string) $row['created_at'],
            isset($row['name']) ? (string) $row['name'] : null,
        );
    }
}
