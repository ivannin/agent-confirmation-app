<?php

declare(strict_types=1);

namespace App\WebAuthn;

use InvalidArgumentException;
use RuntimeException;

final class ClientData
{
    /** @param array<string, mixed> $data */
    private function __construct(private readonly array $data)
    {
    }

    public static function parse(string $json): self
    {
        $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

        if (!is_array($data)) {
            throw new InvalidArgumentException('Invalid client data JSON');
        }

        return new self($data);
    }

    public function type(): string
    {
        return (string) ($this->data['type'] ?? '');
    }

    public function challenge(): string
    {
        return (string) ($this->data['challenge'] ?? '');
    }

    public function origin(): string
    {
        return (string) ($this->data['origin'] ?? '');
    }

    public function verify(string $expectedType, string $expectedChallenge, string $expectedOrigin): void
    {
        if ($this->type() !== $expectedType) {
            throw new RuntimeException('Invalid client data type');
        }

        if (!hash_equals($expectedChallenge, $this->challenge())) {
            try {
                $expectedBytes = Base64Url::decode($expectedChallenge);
                $clientBytes = Base64Url::decode($this->challenge());

                if (!hash_equals($expectedBytes, $clientBytes)) {
                    throw new RuntimeException('Challenge mismatch');
                }
            } catch (InvalidArgumentException) {
                throw new RuntimeException('Challenge mismatch');
            }
        }

        if ($this->origin() !== $expectedOrigin) {
            throw new RuntimeException('Origin mismatch');
        }
    }
}
