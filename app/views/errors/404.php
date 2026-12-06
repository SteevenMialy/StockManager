<?php
$pageTitle = $pageTitle ?? 'Page introuvable';
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?> - StockManager</title>
</head>
<body>
    <?php require __DIR__ . '/../partials/navigation.php'; ?>
    <main>
        <nav aria-label="Fil d'Ariane"><a href="/">Accueil</a> &gt; Page introuvable</nav>
        <h1>Page introuvable</h1>
        <p>L’adresse demandée n’existe pas.</p>
        <p><a href="/">Retour à l’accueil</a></p>
    </main>
</body>
</html>
