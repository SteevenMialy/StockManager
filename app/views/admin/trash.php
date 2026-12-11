<?php
$pageTitle = 'Corbeille';
$breadcrumb = 'Corbeille';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$csrfToken = (string) ($csrf_token ?? '');
$pageUrl = static fn(int $target): string => '/admin/corbeille?' . http_build_query(array_filter(['type' => $type, 'page' => $target]));
require __DIR__ . '/../partials/admin_shell_start.php';
?>
<div class="alert alert-warning" role="status">
    Les éléments supprimés logiquement restent restaurables. La suppression définitive est réservée à l'administrateur, elle est irréversible et elle est bloquée si des données sont encore liées.
</div>
<?php if ($flash !== null): ?>
    <div class="alert alert-<?= ($flash['type'] ?? '') === 'success' ? 'success' : 'danger' ?>" role="alert"><?= $escape((string) ($flash['message'] ?? '')) ?></div>
<?php endif; ?>

<ul class="nav nav-pills mb-3" aria-label="Filtrer par type">
    <li class="nav-item"><a class="nav-link<?= $type === '' ? ' active' : '' ?>" href="/admin/corbeille">Tout</a></li>
    <?php foreach ($types as $code => $label): ?>
        <li class="nav-item"><a class="nav-link<?= $type === $code ? ' active' : '' ?>" href="/admin/corbeille?type=<?= $escape($code) ?>"><?= $escape($label) ?>s</a></li>
    <?php endforeach; ?>
</ul>

<div class="card">
    <div class="card-header"><h4 class="mb-0"><?= (int) $total ?> élément(s) dans la corbeille</h4></div>
    <div class="card-body">
        <?php if ($items === []): ?>
            <p class="text-secondary mb-0">Aucun élément supprimé.</p>
        <?php else: ?>
            <div class="table-responsive"><table class="table align-middle mb-0">
                <thead><tr><th>Type</th><th>Élément</th><th>Supprimé le</th><th>Par</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <?php $action = '/admin/corbeille/' . $escape((string) $item['type']) . '/' . (int) $item['id']; ?>
                    <tr>
                        <td><span class="badge text-bg-secondary"><?= $escape($types[$item['type']] ?? (string) $item['type']) ?></span></td>
                        <td>
                            <?= $escape(($item['reference'] !== null ? $item['reference'] . ' — ' : '') . $item['nom']) ?>
                            <?php if ($item['categorie_supprimee'] !== null): ?>
                                <div class="small text-danger"><i class="bi bi-exclamation-triangle me-1"></i>Sa catégorie « <?= $escape((string) $item['categorie_supprimee']) ?> » est aussi dans la corbeille : restaurez-la d'abord.</div>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap"><?= $escape((string) $item['supprime_le']) ?></td>
                        <td><?= $item['supprime_par'] !== null ? $escape((string) $item['supprime_par']) : '<span class="text-secondary">—</span>' ?></td>
                        <td class="text-end text-nowrap">
                            <form class="d-inline" method="post" action="<?= $action ?>/restaurer">
                                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                                <button class="btn btn-sm btn-outline-success" type="submit"<?= $item['categorie_supprimee'] !== null ? ' disabled' : '' ?>>Restaurer</button>
                            </form>
                            <form class="d-inline" method="post" action="<?= $action ?>/supprimer-definitivement" data-confirm="Supprimer définitivement « <?= $escape((string) $item['nom']) ?> » ? Cette action est irréversible.">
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
    <?php if ($totalPages > 1): ?>
        <div class="card-footer">
            <nav aria-label="Pagination de la corbeille"><ul class="pagination pagination-sm mb-0 justify-content-end">
                <li class="page-item<?= $page <= 1 ? ' disabled' : '' ?>"><a class="page-link" href="<?= $escape($pageUrl(max(1, $page - 1))) ?>">Précédent</a></li>
                <li class="page-item disabled"><span class="page-link">Page <?= (int) $page ?> / <?= (int) $totalPages ?></span></li>
                <li class="page-item<?= $page >= $totalPages ? ' disabled' : '' ?>"><a class="page-link" href="<?= $escape($pageUrl(min($totalPages, $page + 1))) ?>">Suivant</a></li>
            </ul></nav>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../partials/admin_shell_end.php'; ?>
