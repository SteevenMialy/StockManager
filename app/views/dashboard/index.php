<?php
$indicators = $indicators ?? [];
$alerts = $alerts ?? [];
$chart = $chart ?? [];
$period = $period ?? 'month';
$updatedAt = $updated_at ?? '';
$canViewStockValue = $can_view_stock_value ?? true;
$indicatorColumn = $canViewStockValue ? 'col-lg-3' : 'col-lg-4';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$pageTitle = 'Tableau de bord';
$breadcrumb = 'Tableau de bord';
require __DIR__ . '/../partials/admin_shell_start.php';
?>
<div class="row">
    <?php if ($canViewStockValue): ?><div class="col-lg-3 col-6"><div class="small-box text-bg-primary"><div class="inner"><h3><?= number_format((float) ($indicators['stock_value'] ?? 0), 2, ',', ' ') ?> Ar</h3><p>Valeur du stock</p></div><i class="small-box-icon bi bi-box-seam"></i></div></div><?php endif; ?>
    <div class="<?= $indicatorColumn ?> col-6"><div class="small-box text-bg-warning"><div class="inner"><h3><?= (int) ($indicators['alert_count'] ?? 0) ?></h3><p>Produits en alerte</p></div><i class="small-box-icon bi bi-exclamation-triangle"></i></div></div>
    <div class="<?= $indicatorColumn ?> col-6"><div class="small-box text-bg-success"><div class="inner"><h3><?= (int) ($indicators['today_movements'] ?? 0) ?></h3><p>Mouvements aujourd'hui</p></div><i class="small-box-icon bi bi-arrow-left-right"></i></div></div>
    <div class="<?= $indicatorColumn ?> col-6"><div class="small-box text-bg-info"><div class="inner"><h3><?= (int) ($indicators['month_movements'] ?? 0) ?></h3><p>Mouvements ce mois</p></div><i class="small-box-icon bi bi-calendar3"></i></div></div>
</div>
<div class="card card-outline card-primary mb-4"><div class="card-body"><form class="row align-items-end g-2" method="get" action="/"><div class="col-md-4"><label class="form-label" for="period">Période des mouvements</label><select class="form-select" id="period" name="period"><option value="day"<?= $period === 'day' ? ' selected' : '' ?>>Aujourd’hui</option><option value="week"<?= $period === 'week' ? ' selected' : '' ?>>7 derniers jours</option><option value="month"<?= $period === 'month' ? ' selected' : '' ?>>Mois en cours</option></select></div><div class="col-auto"><button class="btn btn-primary" type="submit"><i class="bi bi-filter me-1"></i>Actualiser</button></div><div class="col-auto text-secondary small">Mouvements sur la période : <?= (int) ($indicators['period_movements'] ?? 0) ?></div></form></div></div>
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="bi bi-exclamation-triangle me-2"></i>Alertes de stock</h3><div class="card-tools small text-secondary">Mise à jour : <?= $escape($updatedAt) ?></div></div>
            <div class="card-body p-0">
                <?php if ($alerts === []): ?>
                    <div class="alert alert-info m-3 mb-0"><i class="bi bi-info-circle me-1"></i>Aucune alerte de stock actuellement.</div>
                <?php else: ?>
                    <div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th>Produit</th><th>Catégorie</th><th>Stock</th><th>Seuil</th><th>État</th></tr></thead><tbody>
                    <?php foreach ($alerts as $alert): ?>
                        <tr><td class="fw-semibold"><?= $escape((string) $alert['nom']) ?><br><small class="text-secondary"><?= $escape((string) $alert['reference']) ?></small></td><td><?= $escape((string) $alert['categorie']) ?></td><td><?= (float) $alert['stock_actuel'] ?></td><td><?= (float) $alert['seuil_alerte'] ?></td><td><span class="badge text-bg-<?= (float) $alert['stock_actuel'] <= 0 ? 'danger' : 'warning' ?>"><?= (float) $alert['stock_actuel'] <= 0 ? 'Rupture' : 'Sous le seuil' ?></span></td></tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card"><div class="card-header"><h3 class="card-title"><i class="bi bi-lightning-charge me-2"></i>Actions rapides</h3></div><div class="card-body d-grid gap-2"><?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?><a class="btn btn-primary" href="/categories/nouveau"><i class="bi bi-plus-lg me-1"></i>Nouvelle catégorie</a><?php endif; ?><a class="btn btn-outline-secondary" href="/categories"><i class="bi bi-tags me-1"></i>Consulter les catégories</a></div></div>
        <div class="card"><div class="card-header"><h3 class="card-title"><i class="bi bi-bar-chart me-2"></i>Entrées / sorties</h3></div><div class="card-body"><div class="chart-container"><canvas id="movementChart" aria-label="Graphique des entrées et sorties" role="img"></canvas></div><?php if ($chart === []): ?><p class="text-secondary mb-0 mt-3"><i class="bi bi-info-circle me-1"></i>Aucun mouvement sur cette période.</p><?php endif; ?></div></div>
    </div>
</div>
<?php $cspNonce = \Flight::get('csp_nonce'); ?>
<script nonce="<?= htmlspecialchars((string) $cspNonce, ENT_QUOTES, 'UTF-8') ?>">
new Chart(document.getElementById('movementChart'), { type: 'line', data: { labels: <?= json_encode(array_column($chart, 'jour'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, datasets: [{ label: 'Entrées', data: <?= json_encode(array_map('floatval', array_column($chart, 'entrees'))) ?>, borderColor: '#198754', backgroundColor: '#198754', tension: 0.25 }, { label: 'Sorties', data: <?= json_encode(array_map('floatval', array_column($chart, 'sorties'))) ?>, borderColor: '#dc3545', backgroundColor: '#dc3545', tension: 0.25 }] }, options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } } });
</script>
<?php require __DIR__ . '/../partials/admin_shell_end.php'; ?>
