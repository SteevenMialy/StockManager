<?php
$pageTitle = $pageTitle ?? 'Accueil';
$breadcrumb = $breadcrumb ?? $pageTitle;
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> - StockManager</title>
</head>
<body>
    <?php require __DIR__ . '/partials/navigation.php'; ?>
    <main>
        <nav aria-label="Fil d'Ariane"><a href="/">Accueil</a> &gt; <?= htmlspecialchars($breadcrumb, ENT_QUOTES, 'UTF-8') ?></nav>
        <h1><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></h1>
        <?php if (!empty($message)): ?>
            <p><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>
    </main>
</body>
</html>
