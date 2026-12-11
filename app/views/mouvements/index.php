<?php
$movements = $movements ?? [];
$filters = $filters ?? [];
$products = $products ?? [];
$suppliers = $suppliers ?? [];
$users = $users ?? [];
$canViewAll = $can_view_all ?? false;
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$pageTitle = 'Historique des mouvements';
$breadcrumb = 'Mouvements';
$queryString = http_build_query(array_filter($filters, static fn($value): bool => $value !== '' && $value !== null));
$sortLink = static function (string $column) use ($filters): string {
    $nextDirection = ($filters['sort'] ?? 'date') === $column && ($filters['direction'] ?? 'desc') === 'asc' ? 'desc' : 'asc';
    $params = $filters;
    $params['sort'] = $column;
    $params['direction'] = $nextDirection;
    return '/mouvements?' . http_build_query(array_filter($params, static fn($value): bool => $value !== '' && $value !== null));
};
require __DIR__ . '/../partials/admin_shell_start.php';
?>
<div class="card card-outline card-primary mb-4"><div class="card-header"><h3 class="card-title"><i class="bi bi-funnel me-2"></i>Filtres</h3></div><div class="card-body">
    <form class="row g-3" method="get" action="/mouvements">
        <div class="col-md-2"><label class="form-label" for="type">Type</label><select class="form-select" id="type" name="type"><option value="">Tous</option><option value="entree"<?= ($filters['type'] ?? '') === 'entree' ? ' selected' : '' ?>>Entrée</option><option value="sortie"<?= ($filters['type'] ?? '') === 'sortie' ? ' selected' : '' ?>>Sortie</option></select></div>
        <div class="col-md-3"><label class="form-label" for="product_id">Produit</label><select class="form-select" id="product_id" name="product_id"><option value="">Tous</option><?php foreach ($products as $product): ?><option value="<?= (int) $product['id'] ?>"<?= (string) $product['id'] === ($filters['product_id'] ?? '') ? ' selected' : '' ?>><?= $escape((string) $product['reference'] . ' - ' . $product['nom']) ?></option><?php endforeach; ?></select></div>
        <div class="col-md-2"><label class="form-label" for="supplier_id">Fournisseur</label><select class="form-select" id="supplier_id" name="supplier_id"><option value="">Tous</option><?php foreach ($suppliers as $supplier): ?><option value="<?= (int) $supplier['id'] ?>"<?= (string) $supplier['id'] === ($filters['supplier_id'] ?? '') ? ' selected' : '' ?>><?= $escape((string) $supplier['nom']) ?></option><?php endforeach; ?></select></div>
        <?php if ($canViewAll): ?><div class="col-md-2"><label class="form-label" for="user_id">Utilisateur</label><select class="form-select" id="user_id" name="user_id"><option value="">Tous</option><?php foreach ($users as $user): ?><option value="<?= (int) $user['id'] ?>"<?= (string) $user['id'] === ($filters['user_id'] ?? '') ? ' selected' : '' ?>><?= $escape((string) $user['nom']) ?></option><?php endforeach; ?></select></div><?php endif; ?>
        <div class="col-md-3"><label class="form-label" for="date_from">Du / au</label><div class="input-group"><input class="form-control" id="date_from" type="date" name="date_from" value="<?= $escape((string) ($filters['date_from'] ?? '')) ?>"><input class="form-control" type="date" name="date_to" value="<?= $escape((string) ($filters['date_to'] ?? '')) ?>"></div></div>
    <div class="col-12"><button class="btn btn-primary" type="submit"><i class="bi bi-search me-1"></i>Filtrer</button> <a class="btn btn-outline-secondary" href="/mouvements">Réinitialiser</a></div>
    </form>
</div></div>
<div class="card"><div class="card-header"><h3 class="card-title">Mouvements enregistrés</h3></div><div class="card-body p-0">
<?php if ($movements === []): ?><div class="alert alert-info m-3" role="status"><i class="bi bi-info-circle me-1"></i>Aucun mouvement trouvé pour ces filtres.</div><?php else: ?><div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th><a href="<?= $escape($sortLink('date')) ?>">Date <i class="bi bi-arrow-down-up"></i></a></th><th><a href="<?= $escape($sortLink('type')) ?>">Type <i class="bi bi-arrow-down-up"></i></a></th><th><a href="<?= $escape($sortLink('produit')) ?>">Produit <i class="bi bi-arrow-down-up"></i></a></th><th><a href="<?= $escape($sortLink('quantite')) ?>">Quantité <i class="bi bi-arrow-down-up"></i></a></th><th>Fournisseur</th><th>Utilisateur</th><th>Motif</th></tr></thead><tbody><?php foreach ($movements as $movement): ?><tr><td><?= $escape((string) $movement['date_mouvement']) ?></td><td><span class="badge text-bg-<?= $movement['type_code'] === 'entree' ? 'success' : 'danger' ?>"><?= $escape((string) $movement['type']) ?></span></td><td><span class="fw-semibold"><?= $escape((string) $movement['produit']) ?></span><br><small class="text-secondary"><?= $escape((string) $movement['reference']) ?></small></td><td><?= (float) $movement['quantite'] ?></td><td><?= $escape((string) ($movement['fournisseur'] ?? '-')) ?></td><td><?= $escape((string) $movement['utilisateur']) ?></td><td><?= $escape((string) $movement['motif']) ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
</div></div>
<?php if ($totalPages > 1): ?><nav class="mt-3" aria-label="Pagination"><ul class="pagination"><?php for ($number = 1; $number <= $totalPages; $number++): ?><li class="page-item<?= $number === $page ? ' active' : '' ?>"><a class="page-link" href="/mouvements?page=<?= $number ?>&amp;<?= $escape($queryString) ?>"><?= $number ?></a></li><?php endfor; ?></ul></nav><?php endif; ?>
<?php require __DIR__ . '/../partials/admin_shell_end.php'; ?>
