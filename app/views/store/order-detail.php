<?php
$flash = $flash ?? null;
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$statusLabels = ['nouvelle' => 'Nouvelle', 'confirmee' => 'Confirmée', 'preparation' => 'En préparation', 'expediee' => 'Expédiée', 'livree' => 'Livrée', 'annulee' => 'Annulée'];
$canCancel = in_array($order['statut'], ['nouvelle', 'confirmee'], true);
?>
<!doctype html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Commande #<?= (int) $order['id'] ?> - StockManager</title><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css"><link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css"></head>
<body class="bg-body-tertiary"><main class="container py-4">
    <a href="/mes-commandes" class="text-decoration-none"><i class="bi bi-arrow-left me-1"></i>Mes commandes</a>
    <div class="d-flex flex-wrap justify-content-between gap-2 align-items-center mt-3"><h1 class="h2 mb-0">Commande #<?= (int) $order['id'] ?></h1><span class="badge text-bg-primary fs-6"><?= $escape($statusLabels[$order['statut']] ?? (string) $order['statut']) ?></span></div>
    <?php if ($flash !== null): ?><div class="alert alert-<?= ($flash['type'] ?? '') === 'success' ? 'success' : 'danger' ?> mt-3" role="status"><?= $escape((string) ($flash['message'] ?? '')) ?></div><?php endif; ?>
    <div class="row g-4 mt-1">
        <section class="col-lg-8"><div class="card"><div class="card-header"><h2 class="h5 mb-0">Articles commandés</h2></div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Produit</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th></tr></thead><tbody>
            <?php foreach ($lines as $line): ?><tr><td><?= $escape((string) $line['reference_produit']) ?> — <?= $escape((string) $line['nom_produit']) ?></td><td><?= (int) $line['quantite'] ?></td><td><?= number_format((float) $line['prix_unitaire'], 2, ',', ' ') ?> Ar</td><td><?= number_format((float) $line['prix_unitaire'] * (int) $line['quantite'], 2, ',', ' ') ?> Ar</td></tr><?php endforeach; ?>
        </tbody><tfoot><tr><th colspan="3" class="text-end">Total (paiement à la livraison)</th><th><?= number_format((float) $order['total'], 2, ',', ' ') ?> Ar</th></tr></tfoot></table></div></div>
            <div class="card mt-4"><div class="card-header"><h2 class="h5 mb-0">Suivi</h2></div><ul class="list-group list-group-flush"><?php foreach ($history as $event): ?><li class="list-group-item d-flex justify-content-between gap-2"><span><?php if ($event['ancien_statut'] !== null): ?><?= $escape($statusLabels[$event['ancien_statut']] ?? (string) $event['ancien_statut']) ?> → <?php endif; ?><strong><?= $escape($statusLabels[$event['nouveau_statut']] ?? (string) $event['nouveau_statut']) ?></strong> · <?= $escape((string) $event['acteur']) ?></span><small class="text-secondary text-nowrap"><?= $escape((string) $event['date_locale']) ?></small></li><?php endforeach; ?></ul></div>
        </section>
        <aside class="col-lg-4"><div class="card"><div class="card-header"><h2 class="h5 mb-0">Livraison</h2></div><div class="card-body"><p class="fw-semibold mb-1"><?= $escape((string) $order['nom_livraison']) ?></p><p><?= $escape((string) $order['telephone_livraison']) ?><br><?= nl2br($escape((string) $order['adresse_livraison'])) ?></p><p class="small text-secondary mb-0">Paiement à la livraison.</p>
            <?php if ($canCancel): ?><form class="mt-3" method="post" action="/mes-commandes/<?= (int) $order['id'] ?>/annuler" onsubmit="return confirm('Annuler cette commande ? Le stock réservé sera libéré.');"><input type="hidden" name="csrf_token" value="<?= $escape((string) $csrf_token) ?>"><button class="btn btn-outline-danger w-100" type="submit">Annuler la commande</button></form><?php endif; ?>
        </div></div></aside>
    </div>
</main></body></html>
