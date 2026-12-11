<?php
$v = $values;
$isEdit = $produit !== null;
?>
<div class="form">
	<h2 style="margin-top:0;"><?= htmlspecialchars($title) ?></h2>
	<?php if (!empty($errors)): ?>
		<div class="flash error"><?= htmlspecialchars(implode('<br>', $errors)) ?></div>
	<?php endif; ?>
	<form method="post" action="">
		<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>">
		<div class="row">
			<div>
				<label class="required">Référence</label>
				<input type="text" name="reference" required value="<?= htmlspecialchars($v['reference']) ?>">
			</div>
			<div>
				<label class="required">Nom du produit</label>
				<input type="text" name="nom" required value="<?= htmlspecialchars($v['nom']) ?>">
			</div>
		</div>
		<div>
			<label>Description</label>
			<textarea name="description" rows="3"><?= htmlspecialchars($v['description']) ?></textarea>
		</div>
		<div class="row">
			<div>
				<label class="required">Catégorie</label>
				<select name="id_categorie" required>
					<option value="">Choisir une catégorie</option>
					<?php foreach ($cats as $cat): ?>
						<option value="<?= (int) $cat['id_categorie'] ?>" <?= $v['id_categorie'] == $cat['id_categorie'] ? 'selected' : '' ?>><?= htmlspecialchars($cat['nom']) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>
		<div class="row">
			<div>
				<label class="required">Prix d'achat (Ar)</label>
				<input type="number" name="prix_achat" step="0.01" min="0" required value="<?= htmlspecialchars($v['prix_achat']) ?>">
			</div>
			<div>
				<label class="required">Prix de vente (Ar)</label>
				<input type="number" name="prix_vente" step="0.01" min="0" required value="<?= htmlspecialchars($v['prix_vente']) ?>">
			</div>
		</div>
		<div class="row">
			<div>
				<label class="required">Seuil d'alerte</label>
				<input type="number" name="seuil_alerte" min="0" required value="<?= htmlspecialchars($v['seuil_alerte']) ?>">
				<p class="small">Alerte quand le stock descend à ce seuil ou en dessous.</p>
			</div>
		</div>
		<div class="actions">
			<button type="submit" class="btn"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer le produit' ?></button>
			<a href="/produits<?= $isEdit ? '/' . (int) $produit['id_produit'] : '' ?>" class="btn ghost">Annuler</a>
		</div>
	</form>
</div>
