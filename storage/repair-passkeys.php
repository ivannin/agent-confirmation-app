<?php

declare(strict_types=1);

require dirname(__DIR__) . '/vendor/autoload.php';

use App\Database;
use App\WebAuthn\CoseKey;

$pdo = Database::connection();
$rows = $pdo->query('SELECT id, public_key FROM passkey_credentials')->fetchAll(PDO::FETCH_ASSOC);

foreach ($rows as $row) {
    if (openssl_pkey_get_public($row['public_key']) !== false) {
        echo "ID {$row['id']}: already valid\n";
        continue;
    }

    $b64 = preg_replace('#-----BEGIN PUBLIC KEY-----|-----END PUBLIC KEY-----|\s#', '', $row['public_key']);
    $der = base64_decode((string) $b64, true);

    if ($der === false) {
        echo "ID {$row['id']}: cannot decode PEM\n";
        continue;
    }

    $pos = strrpos($der, "\x04");

    if ($pos === false || strlen($der) < $pos + 65) {
        echo "ID {$row['id']}: cannot extract EC point\n";
        continue;
    }

    $point = substr($der, $pos, 65);
    $x = substr($point, 1, 32);
    $y = substr($point, 33, 32);
    $fixedPem = CoseKey::toPem(['kty' => 2, -2 => $x, -3 => $y]);

    if (openssl_pkey_get_public($fixedPem) === false) {
        echo "ID {$row['id']}: rebuilt PEM still invalid\n";
        continue;
    }

    $stmt = $pdo->prepare('UPDATE passkey_credentials SET public_key = :pk WHERE id = :id');
    $stmt->execute(['pk' => $fixedPem, 'id' => $row['id']]);
    echo "ID {$row['id']}: repaired\n";
}
