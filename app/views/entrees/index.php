<?php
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
					<td><?= $r['prix_unitaire'] !== null ? number_format((float) $r['prix_unitaire'], 2) . ' €' : '—' ?></td>
					<td><?= htmlspecialchars($r['motif'] ?? '') ?></td>
					<td><?= htmlspecialchars($r['date_mouvement']) ?></td>
				</tr>
			<?php endforeach; ?>
		</tbody>
	</table>
	</div>
	<p class="small">Dernières entrées affichées (50 max).</p>
<?php endif; ?>
