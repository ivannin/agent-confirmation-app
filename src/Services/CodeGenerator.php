<?php

declare(strict_types=1);

namespace App\Services;

use App\Database;
use PDO;

final class CodeGenerator
{
    private const string ALPHABET = 'ABCDEFGHJKLMNPQRSTUVWXYZ';
    private const int CODE_LENGTH = 4;

    public function generateUnique(): string
    {
        do {
            $code = $this->generate();
        } while ($this->isActiveCode($code));

        return $code;
    }

    /** @return list<string> */
    public function generateFakeCodes(string $exclude, int $count = 2): array
    {
        $codes = [];

        while (count($codes) < $count) {
            $code = $this->generate();

            if ($code === $exclude || in_array($code, $codes, true)) {
                continue;
            }

            $codes[] = $code;
        }

        return $codes;
    }

    private function generate(): string
    {
        $alphabet = self::ALPHABET;
        $length = strlen($alphabet);
        $code = '';

        for ($i = 0; $i < self::CODE_LENGTH; $i++) {
            $code .= $alphabet[random_int(0, $length - 1)];
        }

        return $code;
    }

    private function isActiveCode(string $code): bool
    {
        $stmt = Database::connection()->prepare(
            'SELECT COUNT(*) FROM confirmation_sessions
             WHERE short_code = :code AND status = "pending" AND expires_at > :now',
        );
        $stmt->execute(['code' => $code, 'now' => gmdate('Y-m-d H:i:s')]);

        return (int) $stmt->fetchColumn() > 0;
    }
}
