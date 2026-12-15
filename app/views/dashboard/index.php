<?php
$indicators = $indicators ?? [];
$alerts = $alerts ?? [];
$alertSummary = $alert_summary ?? ['rupture' => 0, 'low_stock' => 0, 'late_orders' => null];
// Chaque alerte : texte + icône (pas la couleur seule) + lien vers la liste filtrée correspondante.
$alertItems = [];
if ($alertSummary['rupture'] > 0) {
    $alertItems[] = ['icon' => 'bi-x-octagon-fill', 'class' => 'danger', 'url' => '/stock?statut=Rupture',
        'text' => t('dashboard.alert_rupture', ['count' => $alertSummary['rupture']]), 'label' => t('dashboard.badge_rupture')];
}
if ($alertSummary['low_stock'] > 0) {
    $alertItems[] = ['icon' => 'bi-exclamation-triangle-fill', 'class' => 'warning', 'url' => '/stock?statut=En+alerte',
        'text' => t('dashboard.alert_low', ['count' => $alertSummary['low_stock']]), 'label' => t('dashboard.badge_low')];
}
if (($alertSummary['late_orders'] ?? 0) > 0) {
    $alertItems[] = ['icon' => 'bi-clock-history', 'class' => 'danger', 'url' => '/commandes?retard=1',
        'text' => t('dashboard.alert_late', ['count' => $alertSummary['late_orders']]), 'label' => t('dashboard.badge_late')];
}
$chart = $chart ?? [];
$period = $period ?? 'month';
$updatedAt = $updated_at ?? '';
$canViewStockValue = $can_view_stock_value ?? true;
$indicatorColumn = $canViewStockValue ? 'col-lg-3' : 'col-lg-4';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$pageTitle = t('dashboard.title');
$breadcrumb = t('dashboard.title');
require __DIR__ . '/../partials/admin_shell_start.php';
?>
<div class="row">
    <?php if ($canViewStockValue): ?><div class="col-lg-3 col-6"><div class="small-box text-bg-primary"><div class="inner"><h3><?= number_format((float) ($indicators['stock_value'] ?? 0), 2, ',', ' ') ?> Ar</h3><p><?= $escape(t('dashboard.stock_value')) ?></p></div><i class="small-box-icon bi bi-box-seam"></i></div></div><?php endif; ?>
    <div class="<?= $indicatorColumn ?> col-6"><div class="small-box text-bg-warning"><div class="inner"><h3><?= (int) ($indicators['alert_count'] ?? 0) ?></h3><p><?= $escape(t('dashboard.products_alert')) ?></p></div><i class="small-box-icon bi bi-exclamation-triangle"></i></div></div>
    <div class="<?= $indicatorColumn ?> col-6"><div class="small-box text-bg-success"><div class="inner"><h3><?= (int) ($indicators['today_movements'] ?? 0) ?></h3><p><?= $escape(t('dashboard.movements_today')) ?></p></div><i class="small-box-icon bi bi-arrow-left-right"></i></div></div>
    <div class="<?= $indicatorColumn ?> col-6"><div class="small-box text-bg-info"><div class="inner"><h3><?= (int) ($indicators['month_movements'] ?? 0) ?></h3><p><?= $escape(t('dashboard.movements_month')) ?></p></div><i class="small-box-icon bi bi-calendar3"></i></div></div>
</div>
<section class="card card-outline card-danger mb-4" aria-labelledby="alerts-title">
    <div class="card-header"><h3 class="card-title" id="alerts-title"><i class="bi bi-bell me-2"></i><?= $escape(t('dashboard.alerts')) ?></h3><div class="card-tools small text-secondary"><?= $escape(t('dashboard.updated_at', ['date' => $updatedAt])) ?></div></div>
    <?php if ($alertItems === []): ?>
        <div class="card-body"><p class="mb-0 text-success"><i class="bi bi-check-circle me-1"></i><?= $escape(t($alertSummary['late_orders'] !== null ? 'dashboard.no_alert_orders' : 'dashboard.no_alert')) ?></p></div>
    <?php else: ?>
        <ul class="list-group list-group-flush">
            <?php foreach ($alertItems as $item): ?>
                <li class="list-group-item d-flex flex-wrap align-items-center gap-2">
                    <span class="badge text-bg-<?= $item['class'] ?>"><i class="bi <?= $item['icon'] ?> me-1" aria-hidden="true"></i><?= $escape($item['label']) ?></span>
                    <span class="fw-semibold"><?= $escape($item['text']) ?></span>
                    <a class="ms-auto btn btn-sm btn-outline-<?= $item['class'] ?>" href="<?= $escape($item['url']) ?>"><?= $escape(t('dashboard.see_list')) ?><i class="bi bi-arrow-right ms-1" aria-hidden="true"></i></a>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
<div class="card card-outline card-primary mb-4"><div class="card-body"><form class="row align-items-end g-2" method="get" action="/"><div class="col-md-4"><label class="form-label" for="period"><?= $escape(t('dashboard.period')) ?></label><select class="form-select" id="period" name="period"><option value="day"<?= $period === 'day' ? ' selected' : '' ?>><?= $escape(t('dashboard.period_day')) ?></option><option value="week"<?= $period === 'week' ? ' selected' : '' ?>><?= $escape(t('dashboard.period_week')) ?></option><option value="month"<?= $period === 'month' ? ' selected' : '' ?>><?= $escape(t('dashboard.period_month')) ?></option></select></div><div class="col-auto"><button class="btn btn-primary" type="submit"><i class="bi bi-filter me-1"></i><?= $escape(t('dashboard.refresh')) ?></button></div><div class="col-auto text-secondary small"><?= $escape(t('dashboard.period_count', ['count' => (int) ($indicators['period_movements'] ?? 0)])) ?></div></form></div></div>
<div class="row">
    <div class="col-lg-8">
        <div class="card">
            <div class="card-header"><h3 class="card-title"><i class="bi bi-exclamation-triangle me-2"></i><?= $escape(t('dashboard.stock_alerts')) ?></h3><div class="card-tools small text-secondary"><?= $escape(t('dashboard.updated_at', ['date' => $updatedAt])) ?></div></div>
            <div class="card-body p-0">
                <?php if ($alerts === []): ?>
                    <div class="alert alert-info m-3 mb-0"><i class="bi bi-info-circle me-1"></i><?= $escape(t('dashboard.no_stock_alert')) ?></div>
                <?php else: ?>
                    <div class="table-responsive"><table class="table table-hover mb-0"><thead><tr><th><?= $escape(t('dashboard.col_product')) ?></th><th><?= $escape(t('dashboard.col_category')) ?></th><th><?= $escape(t('dashboard.col_stock')) ?></th><th><?= $escape(t('dashboard.col_threshold')) ?></th><th><?= $escape(t('dashboard.col_state')) ?></th></tr></thead><tbody>
                    <?php foreach ($alerts as $alert): ?>
                        <?php $isRupture = $alert['statut'] === 'Rupture'; ?>
                        <tr><td class="fw-semibold"><a href="/produits/<?= (int) $alert['id_produit'] ?>"><?= $escape((string) $alert['nom']) ?></a><br><small class="text-secondary"><?= $escape((string) $alert['reference']) ?></small></td><td><?= $escape((string) ($alert['categorie'] ?? t('dashboard.no_category'))) ?></td><td><?= (float) $alert['stock_actuel'] ?></td><td><?= (float) $alert['seuil_alerte'] ?></td><td><span class="badge text-bg-<?= $isRupture ? 'danger' : 'warning' ?>"><i class="bi <?= $isRupture ? 'bi-x-octagon-fill' : 'bi-exclamation-triangle-fill' ?> me-1" aria-hidden="true"></i><?= $escape(t($isRupture ? 'dashboard.badge_rupture' : 'dashboard.badge_under')) ?></span></td></tr>
                    <?php endforeach; ?>
                    </tbody></table></div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card"><div class="card-header"><h3 class="card-title"><i class="bi bi-lightning-charge me-2"></i><?= $escape(t('dashboard.quick_actions')) ?></h3></div><div class="card-body d-grid gap-2"><?php if (($_SESSION['user']['role'] ?? '') === 'admin'): ?><a class="btn btn-primary" href="/categories/nouveau"><i class="bi bi-plus-lg me-1"></i><?= $escape(t('dashboard.new_category')) ?></a><?php endif; ?><a class="btn btn-outline-secondary" href="/categories"><i class="bi bi-tags me-1"></i><?= $escape(t('dashboard.see_categories')) ?></a></div></div>
        <div class="card"><div class="card-header"><h3 class="card-title"><i class="bi bi-bar-chart me-2"></i><?= $escape(t('dashboard.chart')) ?></h3></div><div class="card-body"><div class="chart-container"><canvas id="movementChart" aria-label="Graphique des entrées et sorties" role="img"></canvas></div><?php if ($chart === []): ?><p class="text-secondary mb-0 mt-3"><i class="bi bi-info-circle me-1"></i><?= $escape(t('dashboard.chart_empty')) ?></p><?php endif; ?></div></div>
    </div>
</div>
<?php $cspNonce = \Flight::get('csp_nonce'); ?>
<script nonce="<?= htmlspecialchars((string) $cspNonce, ENT_QUOTES, 'UTF-8') ?>">
new Chart(document.getElementById('movementChart'), { type: 'line', data: { labels: <?= json_encode(array_column($chart, 'jour'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, datasets: [{ label: <?= json_encode(t('dashboard.chart_in'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, data: <?= json_encode(array_map('floatval', array_column($chart, 'entrees'))) ?>, borderColor: '#198754', backgroundColor: '#198754', tension: 0.25 }, { label: <?= json_encode(t('dashboard.chart_out'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>, data: <?= json_encode(array_map('floatval', array_column($chart, 'sorties'))) ?>, borderColor: '#dc3545', backgroundColor: '#dc3545', tension: 0.25 }] }, options: { responsive: true, maintainAspectRatio: false, scales: { y: { beginAtZero: true } } } });
</script>
<?php require __DIR__ . '/../partials/admin_shell_end.php'; ?>
