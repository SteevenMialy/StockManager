<?php
$page = (int) ($page ?? 1);
$totalPages = (int) ($totalPages ?? 1);
$total = (int) ($total ?? 0);
?>
<div class="text-right" style="margin-bottom:0.75rem;">
	<a href="/entrees/ajouter" class="btn">+ Nouvelle entrée</a>
</div>
<?php if (empty($rows)): ?>
	<div class="empty">Aucune entrée de stock enregistrée.</div>
<?php else: ?>
	<div class="stock-table-wrap">
	<table>
		<thead>
			<tr>
				<th>Produit</th>
				<th>Fournisseur</th>
				<th>Quantité</th>
				<th>Prix unitaire</th>
				<th>Motif</th>
				<th>Date</th>
			</tr>
		</thead>
		<tbody>
			<?php foreach ($rows as $r): ?>
				<tr>
					<td><code><?= htmlspecialchars($r['reference']) ?></code> — <?= htmlspecialchars($r['produit']) ?></td>
					<td><?= htmlspecialchars($r['fournisseur'] ?? '-') ?></td>
					<td>+ <?= (int) $r['quantite'] ?></td>
					<td><?= $r['prix_unitaire'] !== null ? number_format((float) $r['prix_unitaire'], 2) . ' Ar' : '—' ?></td>
					<td><?= htmlspecialchars($r['motif'] ?? '') ?></td>
					<td><?= htmlspecialchars($r['date_mouvement']) ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	</div>
	<?php if ($totalPages > 1): ?>
		<nav class="pagination-nav" aria-label="Pagination des entrées de stock">
			<p class="small text-center">Page <?= $page ?> sur <?= $totalPages ?> · <?= $total ?> entrée(s)</p>
			<div style="display:flex; gap:0.35rem; justify-content:center; flex-wrap:wrap;">
				<?php if ($page > 1): ?><a class="btn ghost" href="/entrees?page=<?= $page - 1 ?>" rel="prev">Précédent</a><?php endif; ?>
				<?php for ($number = 1; $number <= $totalPages; $number++): ?>
					<a class="<?= $number === $page ? 'btn' : 'btn ghost' ?>" href="/entrees?page=<?= $number ?>"<?= $number === $page ? ' aria-current="page"' : '' ?>><?= $number ?></a>
				<?php endfor; ?>
				<?php if ($page < $totalPages): ?><a class="btn ghost" href="/entrees?page=<?= $page + 1 ?>" rel="next">Suivant</a><?php endif; ?>
			</div>
		</nav>
	<?php endif; ?>
<?php endif; ?>
