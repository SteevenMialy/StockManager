<?php
$query = $query ?? '';
$categories = $categories ?? [];
$flash = $flash ?? null;
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Catégories - StockManager</title>
</head>
<body>
    <?php require __DIR__ . '/../partials/navigation.php'; ?>
    <main>
        <nav aria-label="Fil d'Ariane"><a href="/">Accueil</a> &gt; Catégories</nav>
        <h1>Catégories</h1>
        <?php if ($flash !== null): ?>
            <p role="status"><?= $escape((string) $flash['message']) ?></p>
        <?php endif; ?>
        <form method="get" action="/categories">
            <label for="q">Rechercher</label>
            <input id="q" type="search" name="q" value="<?= $escape($query) ?>">
            <button type="submit">Rechercher</button>
        </form>
        <p><a href="/categories/nouveau">+ Nouvelle catégorie</a></p>
        <?php if ($categories === []): ?>
            <p>Aucune catégorie trouvée.</p>
        <?php else: ?>
            <table>
                <thead><tr><th>Nom</th><th>État</th><th>Produits actifs</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td><?= $escape((string) $category['nom']) ?></td>
                        <td><?= (int) $category['actif'] === 1 ? 'Active' : 'Inactive' ?></td>
                        <td><?= (int) $category['produits_actifs'] ?></td>
                        <td>
                            <a href="/categories/<?= (int) $category['id'] ?>/modifier">Modifier</a>
                            <?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?>
                                <form method="post" action="/categories/<?= (int) $category['id'] ?>/supprimer" style="display:inline" onsubmit="return confirm('Confirmer la suppression de cette catégorie ?');">
                                    <input type="hidden" name="csrf_token" value="<?= $escape((string) $csrf_token) ?>">
                                    <button type="submit">Supprimer</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        <?php endif; ?>
        <?php if ($totalPages > 1): ?>
            <nav aria-label="Pagination">
                <?php for ($number = 1; $number <= $totalPages; $number++): ?>
                    <a href="/categories?page=<?= $number ?>&amp;q=<?= urlencode($query) ?>"<?= $number === $page ? ' aria-current="page"' : '' ?>><?= $number ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </main>
</body>
</html>
