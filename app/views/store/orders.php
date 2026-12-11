<?php
$orders = $orders ?? [];
$flash = $flash ?? null;
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$total = (int) ($total ?? 0);
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$statusLabels = ['nouvelle' => 'Nouvelle', 'confirmee' => 'Confirmée', 'preparation' => 'En préparation', 'expediee' => 'Expédiée', 'livree' => 'Livrée', 'annulee' => 'Annulée'];
?>
<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Mes commandes - StockManager</title><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css"><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css"></head>
<body class="bg-body-tertiary"><main class="container py-4">
    <a href="/boutique" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Boutique</a>
    <h1 class="h2 mt-3">Mes commandes</h1>
    <?php if ($flash !== null): ?><div class="alert alert-<?= ($flash['type'] ?? '') === 'success' ? 'success' : 'danger' ?>" role="status"><?= $escape((string) ($flash['message'] ?? '')) ?></div><?php endif; ?>
    <div class="card"><div class="card-body p-0">
        <?php if ($orders === []): ?><p class="p-4 mb-0 text-secondary">Vous n’avez pas encore passé de commande.</p>
        <?php else: ?><div class="table-responsive"><table class="table table-hover align-middle mb-0"><thead><tr><th>Commande</th><th>Date</th><th>Statut</th><th>Total</th><th></th></tr></thead><tbody>
            <?php foreach ($orders as $order): ?><tr><td>#<?= (int) $order['id'] ?></td><td><?= $escape((string) $order['created_at']) ?></td><td><?= $escape($statusLabels[$order['statut']] ?? (string) $order['statut']) ?></td><td><?= number_format((float) $order['total'], 2, ',', ' ') ?> Ar</td><td><a class="btn btn-sm btn-outline-primary" href="/mes-commandes/<?= (int) $order['id'] ?>">Détails</a></td></tr><?php endforeach; ?>
        </tbody></table></div><?php endif; ?>
    </div></div>
    <?php if ($totalPages > 1): ?><nav class="mt-3" aria-label="Pagination de mes commandes"><p class="small text-secondary">Page <?= $page ?> sur <?= $totalPages ?> · <?= $total ?> commande(s)</p><ul class="pagination justify-content-center"><?php if ($page > 1): ?><li class="page-item"><a class="page-link" href="/mes-commandes?page=<?= $page - 1 ?>" rel="prev">Précédent</a></li><?php endif; ?><?php for ($number = 1; $number <= $totalPages; $number++): ?><li class="page-item<?= $number === $page ? ' active' : '' ?>"><a class="page-link" href="/mes-commandes?page=<?= $number ?>"<?= $number === $page ? ' aria-current="page"' : '' ?>><?= $number ?></a></li><?php endfor; ?><?php if ($page < $totalPages): ?><li class="page-item"><a class="page-link" href="/mes-commandes?page=<?= $page + 1 ?>" rel="next">Suivant</a></li><?php endif; ?></ul></nav><?php endif; ?>
</main></body></html>
