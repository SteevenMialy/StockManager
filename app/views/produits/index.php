<?php
$q = htmlspecialchars($q);
$base = '/produits';
$sortUrl = function (string $col) use ($base, $q, $categorie, $sort, $dir): string {
	$newDir = ($col === $sort && $dir === 'ASC') ? 'DESC' : 'ASC';
	return $base . '?sort=' . urlencode($col) . '&dir=' . $newDir . '&q=' . urlencode($q) . '&categorie=' . (int) $categorie;
};
$th = function (string $label, string $col) use ($sortUrl, $sort, $dir): string {
	$arrow = ($col === $sort) ? ($dir === 'ASC' ? ' ▲' : ' ▼') : '';
	return '<th><a href="' . $sortUrl($col) . '">' . htmlspecialchars($label) . $arrow . '</a></th>';
};
$pageUrl = function (int $p) use ($base, $q, $categorie, $sort, $dir): string {
	return $base . '?page=' . $p . '&sort=' . urlencode($sort) . '&dir=' . $dir . '&q=' . urlencode($q) . '&categorie=' . (int) $categorie;
};
$canManage = in_array($user['role'] ?? '', ['admin', 'gestionnaire'], true);
$isAdmin = ($user['role'] ?? '') === 'admin';
?>
<?php if ($canManage): ?>
	<div class="text-right" style="margin-bottom:0.75rem;">
		<a href="/produits/ajouter" class="btn">+ Nouveau produit</a>
	</div>
<?php endif; ?>
<div class="form" style="max-width:900px;">
	<form method="get" action="/produits">
		<input type="hidden" name="sort" value="<?= htmlspecialchars($sort) ?>">
		<input type="hidden" name="dir" value="<?= htmlspecialchars($dir) ?>">
		<input type="hidden" name="categorie" value="<?= (int) $categorie ?>">
		<div style="display:flex; gap:0.5rem; flex-wrap:wrap; align-items:center; margin-bottom:0.75rem;">
			<input type="text" name="q" placeholder="Rechercher référence ou nom…" value="<?= $q ?>" style="flex:1; min-width:220px; padding:0.55rem; border:1px solid #d1d5db; border-radius:6px;">
			<select name="categorie" style="padding:0.55rem; border:1px solid #d1d5db; border-radius:6px;">
				<option value="0">Toutes catégories</option>
				<?php foreach ($cats as $cat): ?>
					<option value="<?= (int) $cat['id_categorie'] ?>" <?= $categorie == $cat['id_categorie'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['nom']) ?></option>
				<?php endforeach; ?>
			</select>
			<button type="submit" class="btn">Filtrer</button>
			<?php if ($q !== '' || $categorie > 0): ?>
				<a href="/produits" class="btn ghost">Effacer</a>
			<?php endif; ?>
		</div>
	</form>
</div>
<?php if (empty($rows)): ?>
	<div class="empty">Aucun produit trouvé<?= $q !== '' ? ' correspondant à votre recherche' : '' ?>.</div>
<?php else: ?>
	<div class="stock-table-wrap">
	<table>
		<thead>
			<tr>
				<?= $th('Référence', 'reference') ?>
				<?= $th('Nom', 'nom') ?>
				<?= $th('Catégorie', 'categorie') ?>
				<?php if ($canManage): ?><?= $th('Prix achat', 'prix_achat') ?><?php endif; ?>
				<?= $th('Prix vente', 'prix_vente') ?>
				<?= $th('Stock', 'stock_actuel') ?>
				<?= $th('Seuil alerte', 'seuil_alerte') ?>
				<th style="width:200px;">Actions</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ($rows as $r): 
				$stock = $r['stock_actuel'] ?? null;
				$statut = $r['statut'] ?? 'Tous';
				$badgeClass = $statut === 'Rupture' ? 'badge alert' : ($statut === 'En alerte' ? 'badge watch' : 'badge ok');
			?>
				<tr>
					<td><code><?= htmlspecialchars($r['reference']) ?></code></td>
					<td><a href="/produits/<?= (int) $r['id_produit'] ?>"><?= htmlspecialchars($r['nom']) ?></a></td>
					<td><?= htmlspecialchars($r['categorie'] ?? '-') ?></td>
					<?php if ($canManage): ?><td><?= number_format((float) $r['prix_achat'], 2) ?> Ar</td><?php endif; ?>
					<td><?= number_format((float) $r['prix_vente'], 2) ?> Ar</td>
					<td><span class="<?= $badgeClass ?>"><?= htmlspecialchars($statut) ?> <?= $stock !== null ? '(' . (int) $stock . ')' : '' ?></span></td>
					<td><?= (int) $r['seuil_alerte'] ?></td>
					<td class="text-right" style="white-space:nowrap;">
						<a href="/produits/<?= (int) $r['id_produit'] ?>" class="btn ghost">Détail</a>
						<?php if ($canManage): ?><a href="/produits/<?= (int) $r['id_produit'] ?>/modifier" class="btn ghost">Modifier</a><?php endif; ?>
						<?php if ($isAdmin): ?>
							<form action="/produits/<?= (int) $r['id_produit'] ?>/supprimer" method="post" style="display:inline;" onsubmit="return confirm('Supprimer ce produit ? Irréversible s\'il a des mouvements.');">
									<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
								<button type="submit" class="btn danger" style="padding:0.35rem 0.6rem; font-size:0.85rem;">Supprimer</button>
							</form>
						<?php endif; ?>
					</td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	</div>
	<?php if ($pages > 1): ?>
		<div style="display:flex; gap:0.3rem; justify-content:center; margin-top:1rem; font-size:0.9rem;">
			<?php for ($p = 1; $p <= $pages; $p++): ?>
				<a href="<?= $pageUrl($p) ?>" class="<?= $p === $page ? 'btn' : 'btn ghost' ?>" style="padding:0.35rem 0.7rem; border-radius:4px; <?= $p === $page ? 'background:#2563eb;color:#fff' : '' ?>"><?= $p ?></a>
			<?php endfor; ?>
		</div>
		<p class="small" style="text-align:center;"><?= $total ?> produit(s) au total.</p>
	<?php endif; ?>
<?php endif; ?>
