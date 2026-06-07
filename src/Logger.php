<?php

declare(strict_types=1);

namespace App;

final class Logger
{
    private static ?string $path = null;

    public static function error(string $message, array $context = []): void
    {
        self::write('ERROR', $message, $context);
    }

    public static function warning(string $message, array $context = []): void
    {
        self::write('WARNING', $message, $context);
    }

    public static function info(string $message, array $context = []): void
    {
        self::write('INFO', $message, $context);
    }

    private static function write(string $level, string $message, array $context): void
    {
        $path = self::getPath();
        $contextStr = $context !== [] ? ' ' . json_encode($context, JSON_UNESCAPED_UNICODE) : '';
        $line = sprintf("[%s] %s: %s%s\n", date('c'), $level, $message, $contextStr);
        file_put_contents($path, $line, FILE_APPEND | LOCK_EX);
    }

    private static function getPath(): string
    {
        if (self::$path !== null) {
            return self::$path;
        }

        self::$path = dirname(__DIR__) . '/storage/app.log';

        return self::$path;
    }
}
