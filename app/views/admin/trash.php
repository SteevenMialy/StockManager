<?php
$pageTitle = 'Corbeille';
$breadcrumb = 'Corbeille';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$csrfToken = (string) ($csrf_token ?? '');
require __DIR__ . '/../partials/admin_shell_start.php';
?>
<div class="alert alert-warning" role="status">
    Les éléments supprimés logiquement restent restaurables. La suppression définitive est réservée à l'administrateur et est bloquée si des données sont encore liées.
</div>
<?php if ($flash !== null): ?>
    <div class="alert alert-<?= ($flash['type'] ?? '') === 'success' ? 'success' : 'danger' ?>" role="alert"><?= $escape((string) ($flash['message'] ?? '')) ?></div>
<?php endif; ?>

<?php foreach ([
    'categories' => ['label' => 'Catégories', 'type' => 'categorie', 'name' => static fn(array $row): string => (string) $row['nom']],
    'produits' => ['label' => 'Produits', 'type' => 'produit', 'name' => static fn(array $row): string => (string) ($row['reference'] . ' — ' . $row['nom'])],
    'fournisseurs' => ['label' => 'Fournisseurs', 'type' => 'fournisseur', 'name' => static fn(array $row): string => (string) $row['nom']],
] as $key => $section): ?>
    <div class="card mb-4">
        <div class="card-header"><h4 class="mb-0"><?= $escape($section['label']) ?></h4></div>
        <div class="card-body">
            <?php if (($$key ?? []) === []): ?>
                <p class="text-secondary mb-0">Aucun élément supprimé.</p>
            <?php else: ?>
                <div class="table-responsive"><table class="table align-middle mb-0">
                    <thead><tr><th>Élément</th><th>Date de suppression</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($$key as $row): ?>
                        <tr>
                            <td><?= $escape($section['name']($row)) ?></td>
                            <td><?= $escape((string) $row['deleted_at']) ?></td>
                            <td class="text-end">
                                <form class="d-inline" method="post" action="/admin/corbeille/<?= $section['type'] ?>/<?= (int) $row['id'] ?>/restaurer">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                    <button class="btn btn-sm btn-outline-success" type="submit">Restaurer</button>
                                </form>
                                <form class="d-inline" method="post" action="/admin/corbeille/<?= $section['type'] ?>/<?= (int) $row['id'] ?>/supprimer-definitivement" onsubmit="return confirm('Cette suppression est définitive. Continuer ?');">
                                    <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Supprimer définitivement</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table></div>
            <?php endif; ?>
        </div>
    </div>
<?php endforeach; ?>
<?php require __DIR__ . '/../partials/admin_shell_end.php'; ?>
