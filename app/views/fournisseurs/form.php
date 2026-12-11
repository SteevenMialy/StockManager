<?php
$v = $values;
$isEdit = $fournisseur !== null;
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
				<label class="required">Nom du fournisseur</label>
				<input type="text" name="nom" required value="<?= htmlspecialchars($v['nom']) ?>">
			</div>
			<div>
				<label>Contact</label>
				<input type="text" name="contact" placeholder="Nom du contact" value="<?= htmlspecialchars($v['contact']) ?>">
			</div>
		</div>
		<div class="row">
			<div>
				<label class="required">Téléphone</label>
				<input type="tel" name="telephone" required pattern="\+?[0-9\s\-\/\(\)]{6,20}" value="<?= htmlspecialchars($v['telephone']) ?>">
				<p class="small">Exemple : 01 40 00 00 01</p>
			</div>
		</div>
		<div>
			<label>Adresse</label>
			<textarea name="adresse" rows="3"><?= htmlspecialchars($v['adresse']) ?></textarea>
		</div>
		<div class="actions">
			<button type="submit" class="btn"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer le fournisseur' ?></button>
			<a href="/fournisseurs<?= $isEdit ? '/' . (int) $fournisseur['id_fournisseur'] : '' ?>" class="btn ghost">Annuler</a>
		</div>
	</form>
</div>
