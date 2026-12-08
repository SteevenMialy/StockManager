<?php
$p = $produit;
$stock = $p['stock_actuel'] ?? null;
$statut = $p['statut'] ?? 'Tous';
$badgeClass = $statut === 'Rupture' ? 'badge alert' : ($statut === 'En alerte' ? 'badge watch' : 'badge ok');
$isAdmin = ($user['role'] ?? '') === 'admin';
$canManage = in_array($user['role'] ?? '', ['admin', 'gestionnaire'], true);
?>
<div class="form" style="max-width:640px;">
	<h2 style="margin-top:0;">Produit — <?= htmlspecialchars($p['reference']) ?></h2>
	<div class="stock-table-wrap stock-table-wrap--compact">
	<table style="width:auto; margin-bottom:1rem;">
		<tr><th style="width:140px;">Référence</th><td><?= htmlspecialchars($p['reference']) ?></td></tr>
		<tr><th>Nom</th><td><?= htmlspecialchars($p['nom']) ?></td></tr>
		<tr><th>Catégorie</th><td><?= htmlspecialchars($p['categorie'] ?? '-') ?></td></tr>
		<tr><th>Description</th><td><?= nl2br(htmlspecialchars($p['description'] ?? '')) ?></td></tr>
		<?php if ($canManage): ?><tr><th>Prix achat</th><td><?= number_format((float) $p['prix_achat'], 2) ?> €</td></tr><?php endif; ?>
		<tr><th>Prix vente</th><td><?= number_format((float) $p['prix_vente'], 2) ?> €</td></tr>
		<tr><th>Stock actuel</th><td><span class="<?= $badgeClass ?>"><?= htmlspecialchars($statut) ?> — <?= $stock !== null ? (int) $stock : '?' ?> unité(s)</span></td></tr>
		<tr><th>Seuil d'alerte</th><td><?= (int) $p['seuil_alerte'] ?></td></tr>
		<tr><th>Créé le</th><td><?= htmlspecialchars($p['date_creation'] ?? '') ?></td></tr>
	</table>
	</div>
	<div class="actions" style="gap:0.5rem;">
		<a href="/produits" class="btn ghost">Retour à la liste</a>
		<?php if ($canManage): ?>
			<a href="/produits/<?= (int) $p['id_produit'] ?>/modifier" class="btn">Modifier</a>
		<?php endif; ?>
		<?php if ($isAdmin): ?>
			<form action="/produits/<?= (int) $p['id_produit'] ?>/supprimer" method="post" style="display:inline;" onsubmit="return confirm('Supprimer ce produit ? Interdit s\'il a des mouvements de stock.');">
				<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
				<button type="submit" class="btn danger">Supprimer</button>
			</form>
		<?php endif; ?>
	</div>
</div>

<?php if (!empty($historique)): ?>
	<div style="max-width:900px;">
		<h3>Historique des mouvements (50 derniers)</h3>
		<div class="stock-table-wrap">
		<table>
			<thead>
				<tr>
					<th>Type</th>
					<th>Quantité</th>
					<?php if ($canManage): ?><th>Prix unitaire</th><?php endif; ?>
					<th>Motif</th>
					<th>Date</th>
					<th>Utilisateur</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($historique as $m): 
					$signe = $m['type'] === 'entree' ? '+' : '−';
					$typeClass = $m['type'] === 'entree' ? 'badge ok' : 'badge alert';
				?>
					<tr>
						<td><span class="<?= $typeClass ?>"><?= htmlspecialchars($m['libelle']) ?></span></td>
						<td><?= $signe . (int) $m['quantite'] ?></td>
						<?php if ($canManage): ?><td><?= $m['prix_unitaire'] !== null ? number_format((float) $m['prix_unitaire'], 2) . ' €' : '—' ?></td><?php endif; ?>
						<td><?= htmlspecialchars($m['motif'] ?? '') ?></td>
						<td><?= htmlspecialchars($m['date_mouvement']) ?></td>
						<td><?= htmlspecialchars($m['utilisateur'] ?? '') ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		</div>
	</div>
<?php else: ?>
	<div class="empty">Aucun mouvement enregistré pour ce produit.</div>
<?php endif; ?>
