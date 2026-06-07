<?php
/** @var App\Models\ConfirmationSession $session */
/** @var list<string> $codes */
/** @var string $expiresAt */
/** @var string $requestId */
/** @var string $title */
ob_start();
$expiresTimestamp = strtotime($expiresAt);
?>
<section class="confirm-page fade-in" data-token="<?= App\View::e($session->token) ?>" data-expires="<?= $expiresTimestamp ?>">
    <div class="step-indicator">
        <span class="step step--active" data-step="1"></span>
        <span class="step-line"></span>
        <span class="step" data-step="2"></span>
        <span class="step-line"></span>
        <span class="step" data-step="3"></span>
    </div>

    <div class="step-panel step-panel--active" id="step-code">
        <section class="card">
            <h1 class="heading">Подтверждение команды</h1>
            <p class="text-secondary">Выберите код, который сообщил вам агент (в e-mail или сообщении от агента)</p>
            <p class="text-muted">На экране три варианта в случайном порядке — правильный только один.</p>

            <div class="context-card">
                <span class="context-label">Запрос агента</span>
                <span class="context-value mono"><?= App\View::e($requestId) ?></span>
            </div>

            <p class="countdown" id="countdown">Истечёт через —:——</p>

            <div class="code-grid" role="group" aria-label="Выбор кода подтверждения">
                <?php foreach ($codes as $code): ?>
                <button type="button" class="code-card" data-code="<?= App\View::e($code) ?>">
                    <?= App\View::e($code) ?>
                </button>
                <?php endforeach; ?>
            </div>
        </section>
    </div>

    <div class="step-panel" id="step-passkey">
        <section class="card card--center">
            <div class="icon-circle icon-circle--passkey pulse">
                <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                    <path d="M12 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6Z"/>
                    <path d="M12 14c-4 0-7 2-7 5v1h14v-1c0-3-3-5-7-5Z"/>
                </svg>
            </div>
            <h2 class="heading">Подтвердите с помощью Passkey</h2>
            <p class="text-secondary">Используйте Face ID, Touch ID или ключ безопасности</p>
            <button type="button" class="btn btn--primary" id="passkey-retry">Попробовать снова</button>
        </section>
    </div>

    <div class="step-panel" id="step-result">
        <section class="card card--center" id="result-card"></section>
    </div>
</section>
<?php
$content = ob_get_clean();
$pageScript = 'confirm.js';
include __DIR__ . '/layouts/base.php';
