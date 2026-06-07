<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Logger;
use App\Request;
use App\Response;
use App\Services\PasskeyService;
use InvalidArgumentException;
use RuntimeException;

final class PasskeyController
{
    private readonly PasskeyService $passkeyService;

    public function __construct(?PasskeyService $passkeyService = null)
    {
        $this->passkeyService = $passkeyService ?? new PasskeyService();
    }

    public function registerOptions(Request $request): Response
    {
        $token = trim((string) $request->input('token', ''));

        if ($token === '') {
            return Response::json(['error' => 'Missing token'], 400);
        }

        try {
            return Response::json($this->passkeyService->createRegistrationOptions($token));
        } catch (RuntimeException $e) {
            return Response::json(['error' => $e->getMessage()], 403);
        }
    }

    public function registerVerify(Request $request): Response
    {
        $token = trim((string) $request->input('token', ''));
        /** @var array<string, mixed> $credential */
        $credential = $request->input('credential', []);

        if ($token === '' || $credential === []) {
            return Response::json(['error' => 'Missing token or credential'], 400);
        }

        try {
            $origin = PasskeyService::resolveOrigin($request->header('origin'));
            $this->passkeyService->verifyRegistration($token, $credential, $origin);

            return Response::json(['success' => true]);
        } catch (RuntimeException $e) {
            Logger::warning('Passkey registration failed', ['error' => $e->getMessage()]);

            return Response::json(['error' => $e->getMessage()], 400);
        }
    }

    public function authOptions(Request $request): Response
    {
        $token = trim((string) $request->input('token', ''));

        if ($token === '') {
            return Response::json(['error' => 'Missing token'], 400);
        }

        try {
            return Response::json($this->passkeyService->createAuthenticationOptions($token));
        } catch (RuntimeException $e) {
            return Response::json(['error' => $e->getMessage()], 403);
        }
    }

    public function authVerify(Request $request): Response
    {
        $token = trim((string) $request->input('token', ''));
        $selectedCode = trim((string) $request->input('selected_code', ''));
        /** @var array<string, mixed> $credential */
        $credential = $request->input('credential', []);

        if ($token === '' || $selectedCode === '' || $credential === []) {
            return Response::json(['error' => 'Missing required fields'], 400);
        }

        try {
            $origin = PasskeyService::resolveOrigin($request->header('origin'));
            $result = $this->passkeyService->verifyAuthentication(
                $token,
                $selectedCode,
                $credential,
                $origin,
            );

            return Response::json($result, $result['success'] ? 200 : 422);
        } catch (RuntimeException | InvalidArgumentException $e) {
            Logger::warning('Passkey authentication failed', ['error' => $e->getMessage()]);

            return Response::json(['error' => $e->getMessage(), 'success' => false], 400);
        }
    }
}
