<?php
$v = $values;
$added = !empty($added);
?>
<div class="form">
	<h2 style="margin-top:0;">Nouvelle entrée de stock</h2>
	<?php if ($added): ?>
		<div class="flash success">Entrée enregistrée avec succès.</div>
	<?php endif; ?>
	<?php if (!empty($errors)): ?>
		<div class="flash error"><?= htmlspecialchars(implode('<br>', $errors)) ?></div>
	<?php endif; ?>
	<form method="post" action="" data-resilient>
		<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>"><?= \app\utils\Idempotency::field() ?>
		<div class="row">
			<div>
				<label class="required">Produit</label>
				<select name="id_produit" required>
					<option value="">Choisir un produit</option>
					<?php foreach ($produits as $p): ?>
						<option value="<?= (int) $p['id_produit'] ?>" <?= $v['id_produit'] == $p['id_produit'] ? 'selected' : '' ?>><?= htmlspecialchars($p['reference']) ?> — <?= htmlspecialchars($p['nom']) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
			<div>
				<label class="required">Quantité</label>
				<input type="number" name="quantite" min="1" required value="<?= htmlspecialchars($v['quantite']) ?>">
			</div>
		</div>
		<div class="row">
			<div>
				<label class="required">Prix unitaire (Ar)</label>
				<input type="number" name="prix_unitaire" step="0.01" min="0" required value="<?= htmlspecialchars($v['prix_unitaire']) ?>">
			</div>
			<div>
				<label>Fournisseur</label>
				<select name="id_fournisseur">
					<option value="">Aucun</option>
					<?php foreach ($fournisseurs as $f): ?>
						<option value="<?= (int) $f['id_fournisseur'] ?>" <?= $v['id_fournisseur'] == $f['id_fournisseur'] ? 'selected' : '' ?>><?= htmlspecialchars($f['nom']) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>
		<div class="row">
			<div>
				<label>Motif</label>
				<input type="text" name="motif" placeholder="ex. Réapprovisionnement" value="<?= htmlspecialchars($v['motif']) ?>">
			</div>
			<div>
				<label>Date du mouvement</label>
				<input type="datetime-local" name="date_mouvement" required value="<?= htmlspecialchars($v['date_mouvement']) ?>">
			</div>
		</div>
		<div class="actions">
			<button type="submit" class="btn">Enregistrer l'entrée</button>
			<a href="/entrees" class="btn ghost">Annuler</a>
		</div>
	</form>
</div>
