<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Database;
use App\Request;
use App\Response;
use App\Services\SessionService;
use App\View;
use PDO;

final class AccountController
{
    private readonly SessionService $sessionService;

    public function __construct(?SessionService $sessionService = null)
    {
        $this->sessionService = $sessionService ?? new SessionService();
    }

    public function show(Request $request): Response
    {
        $token = (string) $request->param('token', '');
        $session = $this->sessionService->findAccountByToken($token);

        if ($session === null) {
            return Response::html(View::render('error', [
                'title' => 'Ссылка недействительна',
                'message' => 'Ссылка недействительна или истекла',
            ]), 404);
        }

        $session = $this->sessionService->expireAccountIfNeeded($session);

        if (!$session->isActive()) {
            return Response::html(View::render('error', [
                'title' => 'Ссылка недействительна',
                'message' => 'Ссылка недействительна или истекла',
            ]), 403);
        }

        $passkeys = $this->getPasskeys($session->userEmail);

        return Response::html(View::render('account', [
            'title' => 'Личный кабинет',
            'session' => $session,
            'passkeys' => $passkeys,
            'token' => $token,
            'expiresAt' => $session->expiresAt,
        ]));
    }

    public function deletePasskey(Request $request): Response
    {
        $token = (string) $request->param('token', '');
        $credentialId = (int) $request->input('credential_id', 0);

        $session = $this->sessionService->findAccountByToken($token);

        if ($session === null || !$session->isActive()) {
            return Response::json(['error' => 'Session invalid'], 403);
        }

        $stmt = Database::connection()->prepare(
            'DELETE FROM passkey_credentials WHERE id = :id AND user_email = :email',
        );
        $stmt->execute(['id' => $credentialId, 'email' => $session->userEmail]);

        return Response::redirect('/account/' . $token);
    }

    public function renamePasskey(Request $request): Response
    {
        $token = (string) $request->param('token', '');
        $credentialId = (int) $request->input('credential_id', 0);
        $name = trim((string) $request->input('name', ''));

        $session = $this->sessionService->findAccountByToken($token);

        if ($session === null || !$session->isActive()) {
            return Response::json(['error' => 'Session invalid'], 403);
        }

        if ($credentialId <= 0) {
            return Response::json(['error' => 'Invalid credential'], 400);
        }

        if (mb_strlen($name) > 100) {
            return Response::json(['error' => 'Имя не должно превышать 100 символов'], 400);
        }

        $storedName = $name === '' ? null : $name;

        $stmt = Database::connection()->prepare(
            'UPDATE passkey_credentials SET name = :name WHERE id = :id AND user_email = :email',
        );
        $stmt->execute(['name' => $storedName, 'id' => $credentialId, 'email' => $session->userEmail]);

        if ($stmt->rowCount() === 0) {
            return Response::json(['error' => 'Credential not found'], 404);
        }

        return Response::json([
            'success' => true,
            'name' => $storedName ?? 'Passkey',
        ]);
    }

    /** @return list<array<string, mixed>> */
    private function getPasskeys(string $email): array
    {
        $stmt = Database::connection()->prepare(
            'SELECT id, name, created_at FROM passkey_credentials WHERE user_email = :email ORDER BY created_at DESC',
        );
        $stmt->execute(['email' => $email]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}
