<?php
$message = $message ?? 'Accès interdit.';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Accès interdit - StockManager</title>
</head>
<body>
    <?php require __DIR__ . '/../partials/navigation.php'; ?>
    <main>
        <h1>Accès interdit</h1>
        <p><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
        <p><a href="/">Retour à l'accueil</a></p>
    </main>
</body>
</html>
