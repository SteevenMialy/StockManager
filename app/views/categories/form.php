<?php
$category = $category ?? [];
$errors = $errors ?? [];
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$id = $category['id'] ?? null;
$action = $id === null ? '/categories' : '/categories/' . (int) $id;
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $escape((string) $title) ?> - StockManager</title>
</head>
<body>
    <?php require __DIR__ . '/../partials/navigation.php'; ?>
    <main>
        <nav aria-label="Fil d'Ariane"><a href="/categories">Catégories</a> &gt; <?= $escape((string) $title) ?></nav>
        <h1><?= $escape((string) $title) ?></h1>
        <?php if ($errors !== []): ?>
            <div role="alert"><ul><?php foreach ($errors as $error): ?><li><?= $escape((string) $error) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" action="<?= $escape($action) ?>">
            <input type="hidden" name="csrf_token" value="<?= $escape((string) $csrf_token) ?>">
            <p>
                <label for="nom">Nom</label>
                <input id="nom" type="text" name="nom" maxlength="100" value="<?= $escape((string) ($category['nom'] ?? '')) ?>" required autofocus>
            </p>
            <p>
                <label><input type="checkbox" name="actif" value="1"<?= (int) ($category['actif'] ?? 1) === 1 ? ' checked' : '' ?>> Catégorie active</label>
            </p>
            <button type="submit">Enregistrer</button>
            <a href="/categories">Annuler</a>
        </form>
    </main>
</body>
</html>
