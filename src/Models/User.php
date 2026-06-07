<?php

declare(strict_types=1);

namespace App\Models;

final class User
{
    public function __construct(
        public readonly string $email,
        public readonly string $webhookUrl,
        public readonly string $webhookKey,
    ) {
    }

    /** @param array{email: string, webhook_url: string, webhook_key: string} $data */
    public static function fromConfig(array $data): self
    {
        return new self(
            $data['email'],
            $data['webhook_url'],
            $data['webhook_key'],
        );
    }
}
