<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Config;
use App\Request;
use App\Response;
use App\Services\SessionService;

final class AuthController
{
    private readonly SessionService $sessionService;
    private readonly Config $config;

    public function __construct(
        ?SessionService $sessionService = null,
        ?Config $config = null,
    ) {
        $this->sessionService = $sessionService ?? new SessionService();
        $this->config = $config ?? Config::getInstance();
    }

    public function create(Request $request): Response
    {
        $userEmail = trim((string) $request->input('user_email', ''));

        if ($userEmail === '') {
            return Response::json(['error' => 'Missing user_email'], 400);
        }

        $userData = $this->config->findUserByEmail($userEmail);

        if ($userData === null) {
            return Response::json(['error' => 'User not found'], 404);
        }

        $session = $this->sessionService->createAccountSession($userEmail);

        return Response::json([
            'account_url' => $this->sessionService->accountUrl($session->token),
            'expires_at' => $this->sessionService->expiresAtIso($session->expiresAt),
        ], 201);
    }
}
