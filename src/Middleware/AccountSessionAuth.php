<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Request;
use App\Response;
use App\Services\SessionService;
use App\View;

final class AccountSessionAuth
{
    private readonly SessionService $sessionService;

    public function __construct(?SessionService $sessionService = null)
    {
        $this->sessionService = $sessionService ?? new SessionService();
    }

    public function __invoke(Request $request): ?Response
    {
        $token = $request->param('token');

        if ($token === null) {
            return Response::html($this->errorPage('Сессия не найдена'), 404);
        }

        $session = $this->sessionService->findAccountByToken($token);
        $session = $session ? $this->sessionService->expireAccountIfNeeded($session) : null;

        if ($session === null || !$session->isActive()) {
            return Response::html($this->errorPage('Ссылка недействительна или истекла'), 403);
        }

        return null;
    }

    private function errorPage(string $message): string
    {
        return View::render('error', ['title' => 'Ошибка', 'message' => $message]);
    }
}
