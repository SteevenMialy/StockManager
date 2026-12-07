<?php /** @var string $error */ ?>
<div class="form">
	<h2 style="margin-top:0;">Connexion</h2>
	<?php if ($error): ?>
		<div class="flash error"><?= htmlspecialchars($error) ?></div>
	<?php endif; ?>
	<form method="post" action="">
		<div class="row">
			<div>
				<label class="required">E-mail</label>
				<input type="email" name="email" required value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
			</div>
		</div>
		<div class="row">
			<div>
				<label class="required">Mot de passe</label>
				<input type="password" name="password" required autocomplete="current-password">
			</div>
		</div>
		<div class="actions">
			<button type="submit" class="btn">Se connecter</button>
		</div>
	</div>
	<p class="small">Comptes de démo : <code>admin@stockmanager.local</code> (admin) ou <code>utilisateur@stockmanager.local</code> (utilisateur) / mot de passe <code>password123</code>.</p>
