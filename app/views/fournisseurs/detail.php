<?php $f = $fournisseur; ?>
<?php $canManage = in_array($user['role'] ?? '', ['admin', 'gestionnaire'], true); ?>
<?php $isAdmin = ($user['role'] ?? '') === 'admin'; ?>
<?php $canViewCosts = $canManage; ?>
<div class="form" style="max-width:640px;">
	<h2 style="margin-top:0;">Fournisseur — <?= htmlspecialchars($f['nom']) ?></h2>
	<div class="stock-table-wrap stock-table-wrap--compact">
	<table style="width:auto; margin-bottom:1rem;">
		<tr><th style="width:140px;">Nom</th><td><?= htmlspecialchars($f['nom']) ?></td></tr>
		<tr><th>Contact</th><td><?= htmlspecialchars($f['contact'] ?? '') ?></td></tr>
		<tr><th>Téléphone</th><td><?= htmlspecialchars($f['telephone'] ?? '') ?></td></tr>
		<tr><th>Adresse</th><td><?= htmlspecialchars($f['adresse'] ?? '') ?></td></tr>
		<tr><th>Créé le</th><td><?= htmlspecialchars($f['date_creation'] ?? '') ?></td></tr>
	</table>
	</div>
	<div class="actions" style="gap:0.5rem;">
		<?php if ($canManage): ?>
			<a href="/fournisseurs/<?= (int) $f['id_fournisseur'] ?>/modifier" class="btn">Modifier</a>
		<?php endif; ?>
		<?php if ($isAdmin): ?>
			<form action="/fournisseurs/<?= (int) $f['id_fournisseur'] ?>/supprimer" method="post" style="display:inline;" onsubmit="return confirm('Supprimer ce fournisseur ? Cette action est irréversible.');">
				<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
				<button type="submit" class="btn danger">Supprimer</button>
			</form>
		<?php endif; ?>
		<a href="/fournisseurs" class="btn ghost">Retour à la liste</a>
	</div>
</div>

<?php if (!empty($historique)): ?>
	<div style="max-width:900px;">
		<h3>Historique des entrées de stock associées</h3>
		<div class="stock-table-wrap">
		<table>
			<thead>
				<tr>
					<th>Produit</th>
					<th>Quantité</th>
					<?php if ($canViewCosts): ?><th>Prix unitaire</th><?php endif; ?>
					<th>Motif</th>
					<th>Date</th>
				</tr>
			</thead>
			<tbody>
				<?php foreach ($historique as $m): ?>
					<tr>
						<td><?= htmlspecialchars($m['reference']) ?> — <?= htmlspecialchars($m['produit']) ?></td>
						<td><?= (int) $m['quantite'] ?></td>
						<?php if ($canViewCosts): ?><td><?= $m['prix_unitaire'] !== null ? number_format((float) $m['prix_unitaire'], 2) . ' €' : '—' ?></td><?php endif; ?>
						<td><?= htmlspecialchars($m['motif'] ?? '') ?></td>
						<td><?= htmlspecialchars($m['date_mouvement']) ?></td>
					</tr>
				<?php endforeach; ?>
			</tbody>
		</table>
		</div>
	</div>
<?php else: ?>
	<div class="empty">Aucune entrée de stock associée à ce fournisseur.</div>
<?php endif; ?>
