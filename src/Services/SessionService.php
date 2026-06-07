<?php

declare(strict_types=1);

namespace App\Services;

use App\Config;
use App\Database;
use App\Models\AccountSession;
use PDO;

final class SessionService
{
    private readonly Config $config;

    public function __construct(?Config $config = null)
    {
        $this->config = $config ?? Config::getInstance();
    }

    public function createAccountSession(string $userEmail): AccountSession
    {
        $token = TokenGenerator::generate();
        $now = gmdate('Y-m-d H:i:s');
        $ttl = $this->config->getInt('ACCOUNT_LINK_TTL', 1800);
        $expiresAt = gmdate('Y-m-d H:i:s', time() + $ttl);

        $stmt = Database::connection()->prepare(
            'INSERT INTO account_sessions (token, user_email, status, created_at, expires_at)
             VALUES (:token, :email, "active", :created_at, :expires_at)',
        );

        $stmt->execute([
            'token' => $token,
            'email' => $userEmail,
            'created_at' => $now,
            'expires_at' => $expiresAt,
        ]);

        $session = $this->findAccountByToken($token);

        if ($session === null) {
            throw new \RuntimeException('Failed to create account session');
        }

        return $session;
    }

    public function findAccountByToken(string $token): ?AccountSession
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM account_sessions WHERE token = :token LIMIT 1',
        );
        $stmt->execute(['token' => $token]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? AccountSession::fromRow($row) : null;
    }

    public function expireAccountIfNeeded(AccountSession $session): AccountSession
    {
        if ($session->status === 'active' && $session->isExpired()) {
            $this->closeAccountSession($session->token);

            return $this->findAccountByToken($session->token) ?? $session;
        }

        return $session;
    }

    public function closeAccountSession(string $token): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE account_sessions SET status = "expired" WHERE token = :token',
        );
        $stmt->execute(['token' => $token]);
    }

    public function accountUrl(string $token): string
    {
        $base = rtrim($this->config->get('APP_URL', 'http://localhost:8080'), '/');

        return $base . '/account/' . $token;
    }

    public function expiresAtIso(string $expiresAt): string
    {
        return gmdate('Y-m-d\TH:i:s\Z', strtotime($expiresAt));
    }

    public function setAccountChallenge(string $token, string $challenge): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE account_sessions SET webauthn_challenge = :challenge WHERE token = :token',
        );
        $stmt->execute(['challenge' => $challenge, 'token' => $token]);
    }
}
