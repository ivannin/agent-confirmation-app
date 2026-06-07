<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= App\View::e($title ?? 'Agent Confirmation') ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=JetBrains+Mono:wght@500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/main.css">
    <script src="/assets/js/utils.js" defer></script>
    <script src="/assets/js/passkey.js" defer></script>
    <?php if (!empty($pageScript)): ?>
    <script src="/assets/js/<?= App\View::e($pageScript) ?>" defer></script>
    <?php endif; ?>
</head>
<body>
    <div class="page-bg">
        <div class="orb orb--1"></div>
        <div class="orb orb--2"></div>
    </div>
    <main class="container">
        <?= $content ?? '' ?>
    </main>
    <footer class="footer">
        <span class="footer__logo">🛡 Guardian</span>
        <span class="footer__text">Agent Confirmation</span>
    </footer>
</body>
</html>
