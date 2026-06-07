<?php

declare(strict_types=1);

namespace App\Controllers\Api;

use App\Config;
use App\Models\User;
use App\Request;
use App\Response;
use App\Services\ConfirmationService;

final class ConfirmController
{
    private readonly ConfirmationService $confirmationService;
    private readonly Config $config;

    public function __construct(
        ?ConfirmationService $confirmationService = null,
        ?Config $config = null,
    ) {
        $this->confirmationService = $confirmationService ?? new ConfirmationService();
        $this->config = $config ?? Config::getInstance();
    }

    public function create(Request $request): Response
    {
        $requestId = trim((string) $request->input('request_id', ''));
        $sessionId = trim((string) $request->input('session_id', ''));
        $userEmail = trim((string) $request->input('user_email', ''));

        if ($requestId === '' || $sessionId === '' || $userEmail === '') {
            return Response::json(['error' => 'Missing required fields'], 400);
        }

        $userData = $this->config->findUserByEmail($userEmail);

        if ($userData === null) {
            return Response::json(['error' => 'User not found'], 404);
        }

        User::fromConfig($userData);

        $session = $this->confirmationService->create($requestId, $sessionId, $userEmail);

        return Response::json([
            'short_code' => $session->shortCode,
            'confirm_url' => $this->confirmationService->confirmUrl($session->token),
            'expires_at' => $this->confirmationService->expiresAtIso($session->expiresAt),
        ], 201);
    }

    public function status(Request $request): Response
    {
        $token = (string) $request->param('token', '');

        if ($token === '') {
            return Response::json(['error' => 'Token required'], 400);
        }

        $session = $this->confirmationService->findByToken($token);

        if ($session === null) {
            return Response::json(['error' => 'Not found'], 404);
        }

        $session = $this->confirmationService->expireIfNeeded($session);

        return Response::json([
            'status' => $session->status,
            'short_code' => $session->shortCode,
            'expires_at' => $this->confirmationService->expiresAtIso($session->expiresAt),
        ]);
    }
}
