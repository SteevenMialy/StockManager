<?php
$v = $values;
?>
<div class="form">
	<h2 style="margin-top:0;">Nouvelle sortie de stock</h2>
	<?php if (!empty($errors)): ?>
		<div class="flash error"><?= htmlspecialchars(implode('<br>', $errors)) ?></div>
	<?php endif; ?>
	<form method="post" action="/sorties" data-resilient>
		<input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf_token, ENT_QUOTES, 'UTF-8') ?>"><?= \app\utils\Idempotency::field() ?>
		<div class="row">
			<div>
				<label class="required">Produit</label>
				<select name="id_produit" required>
					<option value="">Choisir un produit</option>
					<?php foreach ($produits as $p): 
						$stock = $p['stock_actuel'] ?? null;
					?>
						<option value="<?= (int) $p['id_produit'] ?>" <?= $v['id_produit'] == $p['id_produit'] ? 'selected' : '' ?>>
							<?= htmlspecialchars($p['reference']) ?> — <?= htmlspecialchars($p['nom']) ?>
							<?php if ($stock !== null): ?> (stock : <?= (int) $stock ?>)<?php endif; ?>
						</option>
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
				<label>Motif</label>
				<select name="motif">
					<?php foreach ($motifs as $cle => $libelle): ?>
						<option value="<?= htmlspecialchars($cle) ?>" <?= $v['motif'] === $cle ? 'selected' : '' ?>><?= htmlspecialchars($libelle) ?></option>
					<?php endforeach; ?>
				</select>
			</div>
		</div>
		<div class="actions">
			<button type="submit" class="btn">Enregistrer la sortie</button>
			<a href="/stock" class="btn ghost">Voir l'état du stock</a>
		</div>
	</form>
</div>
