<?php

declare(strict_types=1);

namespace App;

use Throwable;

final class ErrorHandler
{
    public static function register(): void
    {
        set_exception_handler([self::class, 'handleException']);
        set_error_handler([self::class, 'handleError']);
    }

    public static function handleException(Throwable $e): void
    {
        Logger::error($e->getMessage(), [
            'file' => $e->getFile(),
            'line' => $e->getLine(),
            'trace' => $e->getTraceAsString(),
        ]);

        $debug = Config::getInstance()->getBool('APP_DEBUG', false);

        if ($debug) {
            Response::html(
                '<h1>500 Internal Server Error</h1><pre>' . htmlspecialchars($e->__toString()) . '</pre>',
                500,
            )->send();

            return;
        }

        Response::html('<h1>500 Internal Server Error</h1>', 500)->send();
    }

    public static function handleError(int $severity, string $message, string $file, int $line): bool
    {
        if (!(error_reporting() & $severity)) {
            return false;
        }

        throw new \ErrorException($message, 0, $severity, $file, $line);
    }
}
