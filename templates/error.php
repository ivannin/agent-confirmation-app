<?php
/** @var string $title */
/** @var string $message */
ob_start();
?>
<section class="card card--center fade-in">
    <div class="icon-circle icon-circle--error">
        <svg width="32" height="32" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
            <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
        </svg>
    </div>
    <h1 class="heading"><?= App\View::e($title) ?></h1>
    <p class="text-secondary"><?= App\View::e($message) ?></p>
</section>
<?php
$content = ob_get_clean();
include __DIR__ . '/layouts/base.php';
