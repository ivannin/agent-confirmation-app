<?php

declare(strict_types=1);

namespace App;

use PDO;
use PDOException;
use RuntimeException;

final class Database
{
    private static ?PDO $connection = null;

    public static function connection(): PDO
    {
        if (self::$connection !== null) {
            return self::$connection;
        }

        $config = Config::getInstance();
        $dbPath = $config->get('DB_PATH', 'storage/.db.sqlite');

        if (!str_starts_with($dbPath, '/') && !preg_match('#^[A-Za-z]:\\\\#', $dbPath)) {
            $dbPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . $dbPath;
        }

        $dir = dirname($dbPath);

        if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
            throw new RuntimeException('Cannot create database directory: ' . $dir);
        }

        try {
            self::$connection = new PDO('sqlite:' . $dbPath);
            self::$connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            self::$connection->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            self::migrate(self::$connection);
        } catch (PDOException $e) {
            throw new RuntimeException('Database connection failed: ' . $e->getMessage(), 0, $e);
        }

        return self::$connection;
    }

    private static function migrate(PDO $pdo): void
    {
        $pdo->exec('
            CREATE TABLE IF NOT EXISTS confirmation_sessions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                token TEXT NOT NULL UNIQUE,
                agent_request_id TEXT NOT NULL,
                agent_session_id TEXT NOT NULL,
                user_email TEXT NOT NULL,
                short_code TEXT NOT NULL,
                fake_codes TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT "pending",
                attempts INTEGER NOT NULL DEFAULT 0,
                webauthn_challenge TEXT,
                created_at TEXT NOT NULL,
                expires_at TEXT NOT NULL
            )
        ');

        $pdo->exec('
            CREATE TABLE IF NOT EXISTS account_sessions (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                token TEXT NOT NULL UNIQUE,
                user_email TEXT NOT NULL,
                status TEXT NOT NULL DEFAULT "active",
                webauthn_challenge TEXT,
                created_at TEXT NOT NULL,
                expires_at TEXT NOT NULL
            )
        ');

        $pdo->exec('
            CREATE TABLE IF NOT EXISTS passkey_credentials (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                user_email TEXT NOT NULL,
                credential_id TEXT NOT NULL UNIQUE,
                public_key TEXT NOT NULL,
                sign_count INTEGER NOT NULL DEFAULT 0,
                created_at TEXT NOT NULL,
                name TEXT
            )
        ');

        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_confirmation_status ON confirmation_sessions(status)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_confirmation_short_code ON confirmation_sessions(short_code)');
        $pdo->exec('CREATE INDEX IF NOT EXISTS idx_passkey_user ON passkey_credentials(user_email)');
    }
}
