<?php
$pageTitle = 'Commande #' . (int) $order['id'];
$breadcrumb = [
    ['url' => '/commandes', 'label' => 'Commandes'],
    ['label' => '#' . (int) $order['id']],
];
$flash = $flash ?? null;
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$statusLabels = ['nouvelle' => 'Nouvelle', 'confirmee' => 'Confirmée', 'preparation' => 'En préparation', 'expediee' => 'Expédiée', 'livree' => 'Livrée', 'annulee' => 'Annulée'];
$nextStatuses = \app\models\Order::TRANSITIONS;
require __DIR__ . '/../partials/admin_shell_start.php';
?>
<?php if ($flash !== null): ?><div class="alert alert-<?= ($flash['type'] ?? '') === 'success' ? 'success' : 'danger' ?>" role="status"><?= $escape((string) ($flash['message'] ?? '')) ?></div><?php endif; ?>
<div class="row g-4">
    <section class="col-lg-8">
        <div class="card"><div class="card-header"><h4 class="mb-0">Articles de la commande</h4></div><div class="table-responsive"><table class="table mb-0"><thead><tr><th>Produit</th><th>Quantité</th><th>Prix unitaire</th><th>Sous-total</th></tr></thead><tbody>
            <?php foreach ($lines as $line): ?><tr><td><?= $escape((string) $line['reference_produit']) ?> — <?= $escape((string) $line['nom_produit']) ?></td><td><?= (int) $line['quantite'] ?></td><td><?= number_format((float) $line['prix_unitaire'], 2, ',', ' ') ?> Ar</td><td><?= number_format((float) $line['prix_unitaire'] * (int) $line['quantite'], 2, ',', ' ') ?> Ar</td></tr><?php endforeach; ?>
        </tbody><tfoot><tr><th colspan="3" class="text-end">Total à payer à la livraison</th><th><?= number_format((float) $order['total'], 2, ',', ' ') ?> Ar</th></tr></tfoot></table></div></div>
        <div class="card mt-4"><div class="card-header"><h4 class="mb-0">Historique du suivi</h4></div><ul class="list-group list-group-flush"><?php foreach ($history as $event): ?><li class="list-group-item d-flex justify-content-between gap-2"><span><?php if ($event['ancien_statut'] !== null): ?><?= $escape($statusLabels[$event['ancien_statut']] ?? (string) $event['ancien_statut']) ?> → <?php endif; ?><strong><?= $escape($statusLabels[$event['nouveau_statut']] ?? (string) $event['nouveau_statut']) ?></strong> · <?= $escape((string) $event['acteur']) ?></span><small class="text-secondary text-nowrap"><?= $escape((string) $event['date_locale']) ?></small></li><?php endforeach; ?></ul></div>
    </section>
    <aside class="col-lg-4">
        <div class="card"><div class="card-header"><h4 class="mb-0">Client et livraison</h4></div><div class="card-body">
            <p class="fw-semibold mb-1"><?= $escape((string) $order['nom_livraison']) ?></p><p><?= $escape((string) $order['email']) ?><br><?= $escape((string) $order['telephone_livraison']) ?><br><?= nl2br($escape((string) $order['adresse_livraison'])) ?></p>
            <p><span class="badge text-bg-primary"><?= $escape($statusLabels[$order['statut']] ?? (string) $order['statut']) ?></span></p>
            <?php if (($nextStatuses[$order['statut']] ?? []) !== []): ?>
                <form method="post" action="/commandes/<?= (int) $order['id'] ?>/statut" data-resilient>
                    <input type="hidden" name="csrf_token" value="<?= $escape((string) $csrf_token) ?>"><?= \app\utils\Idempotency::field() ?>
                    <label class="form-label" for="statut">Prochaine étape</label>
                    <select class="form-select mb-3" id="statut" name="statut" required><?php foreach ($nextStatuses[$order['statut']] as $nextStatus): ?><option value="<?= $escape($nextStatus) ?>"><?= $escape($statusLabels[$nextStatus]) ?></option><?php endforeach; ?></select>
                    <button class="btn btn-primary w-100" type="submit">Mettre à jour</button>
                </form>
            <?php else: ?><p class="text-secondary mb-0">Cette commande est terminée.</p><?php endif; ?>
        </div></div>
    </aside>
</div>
<?php require __DIR__ . '/../partials/admin_shell_end.php'; ?>
