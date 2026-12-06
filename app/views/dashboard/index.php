<?php
$indicators = $indicators ?? [];
$alerts = $alerts ?? [];
$updatedAt = $updated_at ?? '';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Tableau de bord - StockManager</title>
</head>
<body>
    <?php require __DIR__ . '/../partials/navigation.php'; ?>
    <main>
        <nav aria-label="Fil d'Ariane"><a href="/">Accueil</a> &gt; Tableau de bord</nav>
        <h1>Tableau de bord</h1>
        <p>Indicateurs mis à jour le <?= $escape($updatedAt) ?></p>
        <section aria-label="Indicateurs clés">
            <article><h2>Valeur du stock</h2><p><?= number_format((float) ($indicators['stock_value'] ?? 0), 2, ',', ' ') ?> €</p></article>
            <article><h2>Produits en alerte</h2><p><?= (int) ($indicators['alert_count'] ?? 0) ?></p></article>
            <article><h2>Mouvements aujourd'hui</h2><p><?= (int) ($indicators['today_movements'] ?? 0) ?></p></article>
            <article><h2>Mouvements ce mois</h2><p><?= (int) ($indicators['month_movements'] ?? 0) ?></p></article>
        </section>
        <section aria-labelledby="alerts-title">
            <h2 id="alerts-title">Alertes de stock</h2>
            <?php if ($alerts === []): ?>
                <p>Aucune alerte de stock actuellement.</p>
            <?php else: ?>
                <table>
                    <thead><tr><th>Produit</th><th>Catégorie</th><th>Stock actuel</th><th>Seuil</th><th>État</th></tr></thead>
                    <tbody>
                    <?php foreach ($alerts as $alert): ?>
                        <tr>
                            <td><?= $escape((string) $alert['nom']) ?> (<?= $escape((string) $alert['reference']) ?>)</td>
                            <td><?= $escape((string) $alert['categorie']) ?></td>
                            <td><?= (float) $alert['stock_actuel'] ?></td>
                            <td><?= (float) $alert['seuil_alerte'] ?></td>
                            <td><?= (float) $alert['stock_actuel'] <= 0 ? 'Rupture' : 'Sous le seuil' ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </section>
        <section aria-labelledby="charts-title">
            <h2 id="charts-title">Graphiques</h2>
            <p>Les graphiques seront disponibles après l’enregistrement des premiers mouvements de stock.</p>
        </section>
    </main>
</body>
</html>
