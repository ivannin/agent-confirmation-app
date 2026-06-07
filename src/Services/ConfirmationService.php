<?php

declare(strict_types=1);

namespace App\Services;

use App\Config;
use App\Database;
use App\Models\ConfirmationSession;
use PDO;

final class ConfirmationService
{
    private readonly CodeGenerator $codeGenerator;
    private readonly Config $config;

    public function __construct(
        ?CodeGenerator $codeGenerator = null,
        ?Config $config = null,
    ) {
        $this->codeGenerator = $codeGenerator ?? new CodeGenerator();
        $this->config = $config ?? Config::getInstance();
    }

    public function create(string $requestId, string $sessionId, string $userEmail): ConfirmationSession
    {
        $shortCode = $this->codeGenerator->generateUnique();
        $fakeCodes = $this->codeGenerator->generateFakeCodes($shortCode);
        $token = TokenGenerator::generate();
        $now = gmdate('Y-m-d H:i:s');
        $ttl = $this->config->getInt('CONFIRM_LINK_TTL', 600);
        $expiresAt = gmdate('Y-m-d H:i:s', time() + $ttl);

        $stmt = Database::connection()->prepare(
            'INSERT INTO confirmation_sessions
             (token, agent_request_id, agent_session_id, user_email, short_code, fake_codes, status, attempts, created_at, expires_at)
             VALUES (:token, :request_id, :session_id, :email, :short_code, :fake_codes, "pending", 0, :created_at, :expires_at)',
        );

        $stmt->execute([
            'token' => $token,
            'request_id' => $requestId,
            'session_id' => $sessionId,
            'email' => $userEmail,
            'short_code' => $shortCode,
            'fake_codes' => json_encode($fakeCodes),
            'created_at' => $now,
            'expires_at' => $expiresAt,
        ]);

        $session = $this->findByToken($token);

        if ($session === null) {
            throw new \RuntimeException('Failed to create confirmation session');
        }

        return $session;
    }

    public function findByToken(string $token): ?ConfirmationSession
    {
        $stmt = Database::connection()->prepare(
            'SELECT * FROM confirmation_sessions WHERE token = :token LIMIT 1',
        );
        $stmt->execute(['token' => $token]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? ConfirmationSession::fromRow($row) : null;
    }

    public function expireIfNeeded(ConfirmationSession $session): ConfirmationSession
    {
        if ($session->isPending() && $session->isExpired()) {
            $this->updateStatus($session->token, 'expired');

            return $this->findByToken($session->token) ?? $session;
        }

        return $session;
    }

    public function updateStatus(string $token, string $status): void
    {
        $stmt = Database::connection()->prepare(
            'UPDATE confirmation_sessions SET status = :status WHERE token = :token',
        );
        $stmt->execute(['status' => $status, 'token' => $token]);
    }

    public function incrementAttempts(string $token): int
    {
        $stmt = Database::connection()->prepare(
            'UPDATE confirmation_sessions SET attempts = attempts + 1 WHERE token = :token',
        );
        $stmt->execute(['token' => $token]);

        $session = $this->findByToken($token);

        return $session?->attempts ?? 0;
    }

    public function confirmUrl(string $token): string
    {
        $base = rtrim($this->config->get('APP_URL', 'http://localhost:8080'), '/');

        return $base . '/confirm/' . $token;
    }

    public function expiresAtIso(string $expiresAt): string
    {
        return gmdate('Y-m-d\TH:i:s\Z', strtotime($expiresAt));
    }
}
