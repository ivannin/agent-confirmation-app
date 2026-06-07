<?php

declare(strict_types=1);

namespace App\Services;

use App\Database;
use App\Models\PasskeyCredential;
use PDO;

final class PasskeyRepository
{
    /** @return list<PasskeyCredential> */
    public function findByUserEmail(string $email): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM passkey_credentials WHERE user_email = :email ORDER BY created_at DESC',
        );
        $stmt->execute(['email' => $email]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn (array $row) => PasskeyCredential::fromRow($row), $rows ?: []);
    }

    public function findByCredentialId(string $credentialId): ?PasskeyCredential
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM passkey_credentials WHERE credential_id = :id LIMIT 1',
        );
        $stmt->execute(['id' => $credentialId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? PasskeyCredential::fromRow($row) : null;
    }

    public function save(
        string $userEmail,
        string $credentialId,
        string $publicKeyPem,
        int $signCount,
        ?string $name = null,
    ): PasskeyCredential {
        $stmt = Database::connection()->prepare(
            'INSERT INTO passkey_credentials (user_email, credential_id, public_key, sign_count, created_at, name)
             VALUES (:email, :credential_id, :public_key, :sign_count, :created_at, :name)',
        );
        $stmt->execute([
            'email' => $userEmail,
            'credential_id' => $credentialId,
            'public_key' => $publicKeyPem,
            'sign_count' => $signCount,
            'created_at' => gmdate('Y-m-d H:i:s'),
            'name' => $name,
        ]);

        $id = (int) Database::connection()->lastInsertId();

        return new PasskeyCredential(
            $id,
            $userEmail,
            $credentialId,
            $publicKeyPem,
            $signCount,
            gmdate('Y-m-d H:i:s'),
            $name,
        );
    }

    public function updateSignCount(int $id, int $signCount): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE passkey_credentials SET sign_count = :count WHERE id = :id',
        );
        $stmt->execute(['count' => $signCount, 'id' => $id]);
    }
}
