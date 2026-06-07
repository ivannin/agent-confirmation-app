<?php
/** @var string $title */
/** @var string $type */
/** @var string $heading */
/** @var string $message */
ob_start();
$iconClass = $type === 'success' ? 'icon-circle--success' : 'icon-circle--error';
?>
<section class="card card--center fade-in">
    <div class="icon-circle <?= $iconClass ?>">
        <?php if ($type === 'success'): ?>
        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <path d="M20 6 9 17l-5-5"/>
        </svg>
        <?php else: ?>
        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/>
        </svg>
        <?php endif; ?>
    </div>
    <h1 class="heading"><?= App\View::e($heading) ?></h1>
    <p class="text-secondary"><?= App\View::e($message) ?></p>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/layouts/base.php';
