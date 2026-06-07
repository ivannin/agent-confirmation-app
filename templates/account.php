<?php
/** @var App\Models\AccountSession $session */
/** @var list<array<string, mixed>> $passkeys */
/** @var string $token */
/** @var string $expiresAt */
/** @var string $title */
ob_start();
$expiresTimestamp = strtotime($expiresAt);
?>
<section class="account-page fade-in" data-token="<?= App\View::e($token) ?>" data-expires="<?= $expiresTimestamp ?>">
    <header class="account-header">
        <div>
            <h1 class="heading">Личный кабинет</h1>
            <p class="text-secondary"><?= App\View::e($session->userEmail) ?></p>
        </div>
        <p class="countdown" id="account-countdown">Сессия истечёт через —:——</p>
    </header>

    <section class="card">
        <div class="section-header">
            <h2 class="subheading">Ключи безопасности</h2>
            <button type="button" class="btn btn--primary" id="add-passkey">Добавить Passkey</button>
        </div>

        <?php if ($passkeys === []): ?>
        <div class="empty-state">
            <div class="icon-circle icon-circle--muted">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/>
                </svg>
            </div>
            <p class="text-secondary">У вас пока нет ключей безопасности</p>
            <p class="text-muted">Добавьте Passkey для быстрого подтверждения</p>
        </div>
        <?php else: ?>
        <ul class="passkey-list">
            <?php foreach ($passkeys as $passkey): ?>
            <li class="passkey-item" data-credential-id="<?= (int) $passkey['id'] ?>">
                <div class="passkey-info">
                    <div class="passkey-name-row">
                        <span class="passkey-name"><?= App\View::e($passkey['name'] ?: 'Passkey') ?></span>
                    </div>
                    <span class="passkey-date text-muted">Добавлен <?= App\View::e(date('d.m.Y', strtotime($passkey['created_at']))) ?></span>
                </div>
                <div class="passkey-actions">
                    <button type="button" class="btn btn--secondary btn--small passkey-rename-btn">Переименовать</button>
                    <form method="POST" action="/account/<?= App\View::e($token) ?>/passkey/delete" class="passkey-delete-form">
                        <input type="hidden" name="credential_id" value="<?= (int) $passkey['id'] ?>">
                        <button type="submit" class="btn btn--danger btn--small">Удалить</button>
                    </form>
                </div>
            </li>
            <?php endforeach; ?>
        </ul>
        <?php endif; ?>
    </section>
</section>
<?php
$content = ob_get_clean();
$pageScript = 'account.js';
include __DIR__ . '/layouts/base.php';
