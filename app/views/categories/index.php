<?php
$query = $query ?? '';
$categories = $categories ?? [];
$flash = $flash ?? null;
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<?php $pageTitle = 'Catégories'; $breadcrumb = 'Catégories'; require __DIR__ . '/../partials/admin_shell_start.php'; ?>
        <div class="card">
            <div class="card-header d-flex justify-content-between align-items-center"><h4 class="mb-0">Catégories</h4><?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?><a class="btn btn-primary" href="/categories/nouveau"><i class="bi bi-plus-lg me-1"></i>Nouvelle catégorie</a><?php endif; ?></div>
            <div class="card-body">
        <?php if ($flash !== null): ?>
            <div class="alert alert-<?= ($flash['type'] ?? 'info') === 'success' ? 'success' : 'danger' ?>" role="status"><i class="bi bi-info-circle me-1"></i><?= $escape((string) $flash['message']) ?></div>
        <?php endif; ?>
        <form class="row g-2 mb-3" method="get" action="/categories">
            <div class="col-md-8"><label class="visually-hidden" for="q">Rechercher</label><input class="form-control" id="q" type="search" name="q" placeholder="Rechercher une catégorie" value="<?= $escape($query) ?>"></div>
            <div class="col-auto"><button class="btn btn-outline-primary" type="submit"><i class="bi bi-search me-1"></i>Rechercher</button></div>
        </form>
        <?php if ($categories === []): ?>
            <div class="alert alert-info mb-0" role="status"><i class="bi bi-info-circle me-1"></i>Aucune catégorie trouvée.</div>
        <?php else: ?>
            <div class="table-responsive"><table class="table table-hover align-middle">
                <thead><tr><th>Nom</th><th>État</th><th>Produits actifs</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                <?php foreach ($categories as $category): ?>
                    <tr>
                        <td class="fw-semibold"><?= $escape((string) $category['nom']) ?></td>
                        <td><span class="badge text-bg-<?= (int) $category['actif'] === 1 ? 'success' : 'secondary' ?>"><?= (int) $category['actif'] === 1 ? 'Active' : 'Inactive' ?></span></td>
                        <td><?= (int) $category['produits_actifs'] ?></td>
                        <td class="text-end">
                            <?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?>
                                <a class="btn btn-sm btn-outline-primary" href="/categories/<?= (int) $category['id'] ?>/modifier"><i class="bi bi-pencil me-1"></i>Modifier</a>
                                <form class="d-inline" method="post" action="/categories/<?= (int) $category['id'] ?>/supprimer" data-confirm="Confirmer la suppression de cette catégorie ?">
                                    <input type="hidden" name="csrf_token" value="<?= $escape((string) $csrf_token) ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="bi bi-trash me-1"></i>Supprimer</button>
                                </form>
                            <?php else: ?>
                                <span class="text-secondary small">Lecture seule</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table></div>
        <?php endif; ?>
        <?php if ($totalPages > 1): ?>
            <nav aria-label="Pagination"><ul class="pagination">
                <?php for ($number = 1; $number <= $totalPages; $number++): ?>
                    <li class="page-item<?= $number === $page ? ' active' : '' ?>"><a class="page-link" href="/categories?page=<?= $number ?>&amp;q=<?= urlencode($query) ?>"<?= $number === $page ? ' aria-current="page"' : '' ?>><?= $number ?></a></li>
                <?php endfor; ?>
            </ul></nav>
        <?php endif; ?>
            </div>
        </div>
<?php require __DIR__ . '/../partials/admin_shell_end.php'; ?>
