<?php
$pageTitle = 'Administration';
$breadcrumb = 'Administration';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$roleLabels = [
    'admin' => 'Administrateur',
    'gestionnaire' => 'Gestionnaire',
    'utilisateur' => 'Utilisateur',
    'visiteur' => 'Visiteur',
];
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$total = (int) ($total ?? 0);
require __DIR__ . '/../partials/admin_shell_start.php';
?>
<div class="card">
    <div class="card-header">
        <h4 class="mb-0"><i class="bi bi-people me-2"></i>Comptes et rôles</h4>
    </div>
    <div class="card-body">
        <?php if ($flash !== null): ?>
            <div class="alert alert-<?= ($flash['type'] ?? '') === 'success' ? 'success' : (($flash['type'] ?? '') === 'info' ? 'info' : 'danger') ?>" role="status">
                <?= $escape((string) ($flash['message'] ?? '')) ?>
            </div>
        <?php endif; ?>
        <p class="text-secondary">Attribuez à chaque compte le rôle de visiteur, utilisateur ou gestionnaire. Les comptes administrateurs ne peuvent pas être modifiés ici.</p>
        <?php if ($users === []): ?>
            <div class="alert alert-info mb-0" role="status">Aucun utilisateur enregistré.</div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Nom</th>
                            <th>Adresse e-mail</th>
                            <th>Rôle</th>
                            <th>État</th>
                            <th class="text-end">Gestion du rôle</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $account): ?>
                            <?php $role = (string) $account['role']; ?>
                            <tr>
                                <td class="fw-semibold"><?= $escape((string) $account['nom']) ?></td>
                                <td><?= $escape((string) $account['email']) ?></td>
                                <td><span class="badge text-bg-<?= $role === 'admin' ? 'danger' : ($role === 'gestionnaire' ? 'primary' : 'secondary') ?>"><?= $escape($roleLabels[$role] ?? $role) ?></span></td>
                                <td><span class="badge text-bg-<?= (int) $account['actif'] === 1 ? 'success' : 'secondary' ?>"><?= (int) $account['actif'] === 1 ? 'Actif' : 'Inactif' ?></span></td>
                                <td class="text-end">
                                    <?php if ($role === 'admin'): ?>
                                        <span class="text-secondary small">Rôle protégé</span>
                                    <?php else: ?>
                                        <form class="d-inline-flex flex-wrap justify-content-end gap-2" method="post" action="/admin/users/<?= (int) $account['id'] ?>/role">
                                            <input type="hidden" name="csrf_token" value="<?= $escape((string) $csrf_token) ?>">
                                            <label class="visually-hidden" for="role-<?= (int) $account['id'] ?>">Rôle de <?= $escape((string) $account['nom']) ?></label>
                                            <select class="form-select form-select-sm w-auto" id="role-<?= (int) $account['id'] ?>" name="role">
                                                <option value="visiteur" <?= $role === 'visiteur' ? 'selected' : '' ?>>Visiteur</option>
                                                <option value="utilisateur" <?= $role === 'utilisateur' ? 'selected' : '' ?>>Utilisateur</option>
                                                <option value="gestionnaire" <?= $role === 'gestionnaire' ? 'selected' : '' ?>>Gestionnaire</option>
                                            </select>
                                            <button class="btn btn-sm btn-outline-primary" type="submit"><i class="bi bi-arrow-repeat me-1"></i>Appliquer</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($totalPages > 1): ?>
                                        <nav class="mt-3" aria-label="Pagination des comptes">
                                            <p class="small text-secondary">Page <?= $page ?> sur <?= $totalPages ?> · <?= $total ?> compte(s)</p>
                                            <ul class="pagination justify-content-center">
                                                <?php if ($page > 1): ?><li class="page-item"><a class="page-link" href="/admin?page=<?= $page - 1 ?>" rel="prev">Précédent</a></li><?php endif; ?>
                                                <?php for ($number = 1; $number <= $totalPages; $number++): ?><li class="page-item<?= $number === $page ? ' active' : '' ?>"><a class="page-link" href="/admin?page=<?= $number ?>"<?= $number === $page ? ' aria-current="page"' : '' ?>><?= $number ?></a></li><?php endfor; ?>
                                                <?php if ($page < $totalPages): ?><li class="page-item"><a class="page-link" href="/admin?page=<?= $page + 1 ?>" rel="next">Suivant</a></li><?php endif; ?>
                                            </ul>
                                        </nav>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>
<?php require __DIR__ . '/../partials/admin_shell_end.php'; ?>
