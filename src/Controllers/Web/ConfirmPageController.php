<?php

declare(strict_types=1);

namespace App\Controllers\Web;

use App\Models\ConfirmationSession;
use App\Request;
use App\Response;
use App\Services\ConfirmationService;
use App\Services\WebhookService;
use App\View;

final class ConfirmPageController
{
    private readonly ConfirmationService $confirmationService;
    private readonly WebhookService $webhookService;

    public function __construct(
        ?ConfirmationService $confirmationService = null,
        ?WebhookService $webhookService = null,
    ) {
        $this->confirmationService = $confirmationService ?? new ConfirmationService();
        $this->webhookService = $webhookService ?? new WebhookService();
    }

    public function show(Request $request): Response
    {
        $token = (string) $request->param('token', '');
        $session = $this->confirmationService->findByToken($token);

        if ($session === null) {
            return Response::html(View::render('error', [
                'title' => 'Ссылка недействительна',
                'message' => 'Ссылка недействительна или истекла',
            ]), 404);
        }

        $session = $this->confirmationService->expireIfNeeded($session);

        if (!$session->isPending()) {
            return Response::html($this->renderResult($session));
        }

        return Response::html(View::render('confirm', [
            'title' => 'Подтверждение команды',
            'session' => $session,
            'codes' => $session->allCodesShuffled(),
            'expiresAt' => $session->expiresAt,
            'requestId' => $session->agentRequestId,
        ]));
    }

    private function renderResult(ConfirmationSession $session): string
    {
        if ($session->status === 'confirmed') {
            return View::render('confirm_result', [
                'title' => 'Подтверждено',
                'type' => 'success',
                'heading' => 'Подтверждено',
                'message' => 'Агент получил уведомление',
            ]);
        }

        if ($session->status === 'failed') {
            return View::render('confirm_result', [
                'title' => 'Ошибка',
                'type' => 'error',
                'heading' => 'НЕВЕРНО',
                'message' => 'Попросите агента выслать повторный запрос',
            ]);
        }

        return View::render('error', [
            'title' => 'Ссылка недействительна',
            'message' => 'Ссылка недействительна или истекла',
        ]);
    }
}
