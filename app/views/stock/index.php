<?php
$sortUrl = function (string $col) use ($statut, $sort, $dir): string {
	$newDir = ($col === $sort && $dir === 'ASC') ? 'DESC' : 'ASC';
	return '/stock?sort=' . urlencode($col) . '&dir=' . $newDir . '&statut=' . urlencode($statut);
};
$th = function (string $label, string $col) use ($sortUrl, $sort, $dir): string {
	$arrow = ($col === $sort) ? ($dir === 'ASC' ? ' ▲' : ' ▼') : '';
	return '<th><a href="' . $sortUrl($col) . '">' . htmlspecialchars($label) . $arrow . '</a></th>';
};
?>
<div class="kpi">
	<div class="card">
		<div class="v"><?= (int) ($totaux['tous'] ?? 0) ?></div>
		<div class="l">Produits référencés</div>
	</div>
	<div class="card">
		<div class="v"><?= (int) ($totaux['stock_total'] ?? 0) ?></div>
		<div class="l">Unités en stock (total)</div>
	</div>
	<div class="card">
		<div class="v"><span class="badge alert"><?= (int) ($totaux['rupture'] ?? 0) ?></span></div>
		<div class="l">En rupture de stock</div>
	</div>
	<div class="card">
		<div class="v"><span class="badge watch"><?= (int) ($totaux['alerte'] ?? 0) ?></span></div>
		<div class="l">Sous le seuil d'alerte</div>
	</div>
</div>
<form method="get" action="/stock" style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:center; margin-bottom:1rem;">
	<select name="statut" onchange="this.form.submit()">
		<option value="Tous" <?= $statut === 'Tous' ? 'selected' : '' ?>>Tous</option>
		<option value="En alerte" <?= $statut === 'En alerte' ? 'selected' : '' ?>>En alerte</option>
		<option value="Rupture" <?= $statut === 'Rupture' ? 'selected' : '' ?>>Rupture</option>
	</select>
	<input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
	<input type="hidden" name="dir" value="<?= htmlspecialchars($dir) ?>">
</form>
<?php if (empty($rows)): ?>
	<div class="empty">Aucun produit<?= $statut !== 'Tous' ? ' correspondant au statut « ' . htmlspecialchars($statut) . ' »' : '' ?>.</div>
<?php else: ?>
	<div class="stock-table-wrap">
	<table>
		<thead>
			<tr>
				<?= $th('Référence', 'reference') ?>
				<?= $th('Produit', 'nom_produit') ?>
				<?= $th('Catégorie', 'categorie') ?>
				<?= $th('Stock actuel', 'stock_actuel') ?>
				<?= $th('Seuil alerte', 'seuil_alerte') ?>
				<?= $th('Statut', 'statut') ?>
				<th style="width:140px;">Action</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ($rows as $r): 
				$statutR = $r['statut'];
				$badgeClass = $statutR === 'Rupture' ? 'badge alert' : ($statutR === 'En alerte' ? 'badge watch' : 'badge ok');
			?>
				<tr>
					<td><code><?= htmlspecialchars($r['reference']) ?></code></td>
					<td><a href="/produits/<?= (int) $r['id_produit'] ?>"><?= htmlspecialchars($r['nom_produit']) ?></a></td>
					<td><?= htmlspecialchars($r['categorie'] ?? '-') ?></td>
					<td><?= (int) ($r['stock_actuel'] ?? 0) ?></td>
					<td><?= (int) $r['seuil_alerte'] ?></td>
					<td><span class="<?= $badgeClass ?>"><?= htmlspecialchars($statutR) ?></span></td>
					<td><a href="/produits/<?= (int) $r['id_produit'] ?>" class="btn ghost">Détail</a></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	</div>
<?php endif; ?>
