<?php
$pageTitle = 'Commandes';
$breadcrumb = 'Commandes';
$orders = $orders ?? [];
$flash = $flash ?? null;
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$total = (int) ($total ?? 0);
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$statusLabels = ['nouvelle' => 'Nouvelle', 'confirmee' => 'Confirmée', 'preparation' => 'En préparation', 'expediee' => 'Expédiée', 'livree' => 'Livrée', 'annulee' => 'Annulée'];
require __DIR__ . '/../partials/admin_shell_start.php';
?>
<div class="card">
    <div class="card-header"><h4 class="mb-0">Commandes clients</h4></div>
    <div class="card-body p-0">
        <?php if ($flash !== null): ?><div class="alert alert-<?= ($flash['type'] ?? '') === 'success' ? 'success' : 'danger' ?> m-3" role="status"><?= $escape((string) ($flash['message'] ?? '')) ?></div><?php endif; ?>
        <?php if ($orders === []): ?><div class="alert alert-info m-3" role="status">Aucune commande enregistrée.</div>
        <?php else: ?><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Commande</th><th>Client</th><th>Date</th><th>Statut</th><th>Total</th><th></th></tr></thead><tbody>
            <?php foreach ($orders as $order): ?><tr><td>#<?= (int) $order['id'] ?></td><td><?= $escape((string) $order['client']) ?><br><small class="text-secondary"><?= $escape((string) $order['email']) ?></small></td><td><?= $escape((string) $order['created_at']) ?></td><td><span class="badge text-bg-primary"><?= $escape($statusLabels[$order['statut']] ?? (string) $order['statut']) ?></span></td><td><?= number_format((float) $order['total'], 2, ',', ' ') ?> Ar</td><td class="text-end"><a class="btn btn-sm btn-outline-primary" href="/commandes/<?= (int) $order['id'] ?>">Traiter</a></td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
    </div>
</div>
<?php if ($totalPages > 1): ?><nav class="mt-3" aria-label="Pagination des commandes"><p class="small text-secondary">Page <?= $page ?> sur <?= $totalPages ?> · <?= $total ?> commande(s)</p><ul class="pagination justify-content-center"><?php if ($page > 1): ?><li class="page-item"><a class="page-link" href="/commandes?page=<?= $page - 1 ?>" rel="prev">Précédent</a></li><?php endif; ?><?php for ($number = 1; $number <= $totalPages; $number++): ?><li class="page-item<?= $number === $page ? ' active' : '' ?>"><a class="page-link" href="/commandes?page=<?= $number ?>"<?= $number === $page ? ' aria-current="page"' : '' ?>><?= $number ?></a></li><?php endfor; ?><?php if ($page < $totalPages): ?><li class="page-item"><a class="page-link" href="/commandes?page=<?= $page + 1 ?>" rel="next">Suivant</a></li><?php endif; ?></ul></nav><?php endif; ?>
<?php require __DIR__ . '/../partials/admin_shell_end.php'; ?>
