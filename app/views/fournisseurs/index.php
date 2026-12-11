<?php
$sortUrl = function (string $col) use ($search, $sort, $dir): string {
	$newDir = ($col === $sort && $dir === 'ASC') ? 'DESC' : 'ASC';
	return '/fournisseurs?sort=' . urlencode($col) . '&dir=' . $newDir . '&q=' . urlencode($search);
};
$pageUrl = static fn(int $number): string => '/fournisseurs?' . http_build_query([
	'page' => $number,
	'sort' => $sort,
	'dir' => strtolower($dir),
	'q' => $search,
]);
$th = function (string $label, string $col) use ($sortUrl, $sort, $dir): string {
	$isSorted = $col === $sort;
	$arrow = $isSorted ? ($dir === 'ASC' ? ' ▲' : ' ▼') : '';
	$href = $sortUrl($col);
	return '<th><a href="' . $href . '">' . htmlspecialchars($label) . $arrow . '</a></th>';
};
$canManage = in_array($user['role'] ?? '', ['admin', 'gestionnaire'], true);
$isAdmin = ($user['role'] ?? '') === 'admin';
?>
<?php if ($canManage): ?>
	<div class="text-right" style="margin-bottom:0.75rem;">
		<a href="/fournisseurs/ajouter" class="btn">+ Nouveau fournisseur</a>
	</div>
<?php endif; ?>
<div class="form" style="max-width:760px;">
	<form method="get" action="/fournisseurs" style="display:flex; gap:0.5rem; margin-bottom:1rem;">
		<input type="text" name="q" placeholder="Rechercher nom, contact, téléphone…" value="<?= htmlspecialchars($search) ?>" style="flex:1; padding:0.55rem; border:1px solid #d1d5db; border-radius:6px;">
		<button type="submit" class="btn">Rechercher</button>
		<?php if ($search !== ''): ?>
			<a href="/fournisseurs" class="btn ghost">Effacer</a>
		<?php endif; ?>
	</form>
</div>
<?php if (empty($rows)): ?>
	<div class="empty">Aucun fournisseur trouvé<?= $search !== '' ? ' correspondant à votre recherche' : '' ?>.</div>
<?php else: ?>
	<div class="stock-table-wrap">
	<table>
		<thead>
			<tr>
				<?= $th('Nom', 'nom') ?>
				<?= $th('Contact', 'contact') ?>
				<?= $th('Téléphone', 'telephone') ?>
				<th style="width:220px;">Actions</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ($rows as $r): ?>
				<tr>
					<td><a href="/fournisseurs/<?= (int) $r['id_fournisseur'] ?>"><?= htmlspecialchars($r['nom']) ?></a></td>
					<td><?= htmlspecialchars($r['contact'] ?? '') ?></td>
					<td><?= htmlspecialchars($r['telephone'] ?? '') ?></td>
					<td class="text-right" style="white-space:nowrap;">
						<a href="/fournisseurs/<?= (int) $r['id_fournisseur'] ?>" class="btn ghost">Détail</a>
						<?php if ($canManage): ?>
							<a href="/fournisseurs/<?= (int) $r['id_fournisseur'] ?>/modifier" class="btn ghost">Modifier</a>
						<?php endif; ?>
						<?php if ($isAdmin): ?>
							<form action="/fournisseurs/<?= (int) $r['id_fournisseur'] ?>/supprimer" method="post" style="display:inline;" onsubmit="return confirm('Supprimer ce fournisseur ? Cette action est irréversible.');">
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
	<?php if ($totalPages > 1): ?>
		<nav class="pagination-nav" aria-label="Pagination des fournisseurs">
			<p class="small text-center">Page <?= (int) $page ?> sur <?= (int) $totalPages ?> · <?= (int) $total ?> fournisseur(s)</p>
			<div style="display:flex; gap:0.35rem; justify-content:center; flex-wrap:wrap;">
				<?php if ($page > 1): ?><a class="btn ghost" href="<?= htmlspecialchars($pageUrl($page - 1), ENT_QUOTES, 'UTF-8') ?>" rel="prev">Précédent</a><?php endif; ?>
				<?php for ($number = 1; $number <= $totalPages; $number++): ?>
					<a class="<?= $number === $page ? 'btn' : 'btn ghost' ?>" href="<?= htmlspecialchars($pageUrl($number), ENT_QUOTES, 'UTF-8') ?>"<?= $number === $page ? ' aria-current="page"' : '' ?>><?= $number ?></a>
				<?php endfor; ?>
				<?php if ($page < $totalPages): ?><a class="btn ghost" href="<?= htmlspecialchars($pageUrl($page + 1), ENT_QUOTES, 'UTF-8') ?>" rel="next">Suivant</a><?php endif; ?>
			</div>
		</nav>
	<?php endif; ?>
<?php endif; ?>
