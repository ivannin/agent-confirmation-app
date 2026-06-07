<?php

declare(strict_types=1);

namespace App\Services;

use App\Config;
use App\Logger;

final class WebhookService
{
    private readonly Config $config;

    public function __construct(?Config $config = null)
    {
        $this->config = $config ?? Config::getInstance();
    }

    public function sendSuccess(string $userEmail, string $requestId, string $sessionId): void
    {
        $userData = $this->config->findUserByEmail($userEmail);

        if ($userData === null) {
            Logger::warning('Webhook skipped: user not found', ['email' => $userEmail]);

            return;
        }

        $templatePath = dirname(__DIR__, 2) . '/webhooks/success.json';

        if (!is_readable($templatePath)) {
            Logger::error('Webhook template not found', ['path' => $templatePath]);

            return;
        }

        $body = (string) file_get_contents($templatePath);
        $body = str_replace(['%XXX%', '%YYY%'], [$requestId, $sessionId], $body);

        $ch = curl_init($userData['webhook_url']);

        if ($ch === false) {
            Logger::error('Failed to init curl for webhook', ['url' => $userData['webhook_url']]);

            return;
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/json',
                'Authorization: Bearer ' . $userData['webhook_key'],
            ],
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 10,
        ]);

        $response = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);

        if ($response === false || $httpCode >= 400) {
            $logPath = dirname(__DIR__, 2) . '/storage/webhook_errors.log';
            $message = sprintf(
                "[%s] Webhook failed for %s: HTTP %d, error: %s, response: %s\n",
                date('c'),
                $userEmail,
                $httpCode,
                $error,
                is_string($response) ? $response : '',
            );
            file_put_contents($logPath, $message, FILE_APPEND | LOCK_EX);
            Logger::error('Webhook call failed', [
                'email' => $userEmail,
                'http_code' => $httpCode,
                'curl_error' => $error,
            ]);
        } else {
            Logger::info('Webhook sent successfully', ['email' => $userEmail]);
        }
    }
}
