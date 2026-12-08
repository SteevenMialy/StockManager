<?php
/** @var \flight\Engine $app */
/** @var array $flash */
/** @var string $title */
/** @var string $active */
/** @var array $user */
?>
<!DOCTYPE html>
<html lang="fr">
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0">
	<title><?= htmlspecialchars($title ?? 'StockManager') ?> — StockManager</title>
	<style>
		* { box-sizing: border-box; }
		body { font-family: system-ui, -apple-system, Segoe UI, Roboto, sans-serif; margin: 0; background: #f4f6f8; color: #1f2937; }
		a { color: #2563eb; text-decoration: none; }
		a:hover { text-decoration: underline; }
		.bar { background: #111827; color: #fff; }
		.bar .inner { max-width: 1000px; margin: 0 auto; padding: 0.75rem 1rem; display: flex; align-items: center; gap: 1.5rem; flex-wrap: wrap; }
		.bar .brand { font-weight: 700; font-size: 1.15rem; }
		.bar .nav { display: flex; gap: 1rem; margin-left: auto; flex-wrap: wrap; align-items: center; }
		.bar .nav a { color: #e5e7eb; padding: 0.4rem 0.7rem; border-radius: 4px; }
		.bar .nav a:hover, .bar .nav a.active { background: #374151; color: #fff; text-decoration: none; }
		.bar .nav a.active { font-weight: 600; }
		.user { font-size: 0.9rem; opacity: 0.9; }
		.container { max-width: 1000px; margin: 0 auto; padding: 1.5rem 1rem; }
		h1 { font-size: 1.4rem; margin: 0 0 1rem 0; }
		.flash { padding: 0.85rem 1rem; border-radius: 6px; margin-bottom: 1rem; font-size: 0.95rem; }
		.flash.success { background: #ecfdf5; color: #065f46; border: 1px solid #a7f3d0; }
		.flash.error { background: #fef2f2; color: #991b1b; border: 1px solid #fecaca; }
		.flash.info { background: #eff6ff; color: #1e40af; border: 1px solid #bfdbfe; }
		table { width: 100%; border-collapse: collapse; background: #fff; border-radius: 8px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
		th, td { text-align: left; padding: 0.75rem 1rem; border-bottom: 1px solid #e5e7eb; }
		th { background: #f3f4f6; font-weight: 600; font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em; color: #374151; }
		tr:last-child td { border-bottom: none; }
		tr:hover td { background: #f9fafb; }
		.btn { display: inline-block; padding: 0.5rem 1rem; background: #2563eb; color: #fff; border-radius: 6px; font-size: 0.9rem; }
		.btn:hover { background: #1d4ed8; text-decoration: none; }
		.btn.ghost { background: #f3f4f6; color: #111827; }
		.btn.ghost:hover { background: #e5e7eb; }
		.btn.danger { background: #dc2626; }
		.btn.danger:hover { background: #b91c1c; }
		.form { background: #fff; padding: 1.5rem; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); max-width: 520px; }
		.form label { display: block; font-size: 0.85rem; font-weight: 600; margin-bottom: 0.35rem; color: #374151; }
		.form input, .form select, .form textarea { width: 100%; padding: 0.55rem; border: 1px solid #d1d5db; border-radius: 6px; font-size: 0.95rem; margin-bottom: 1rem; background: #fff; }
		.form input:focus, .form select:focus { outline: 2px solid #2563eb; border-color: #2563eb; }
		.form .row { display: grid; grid-template-columns: 1fr 1fr; gap: 1rem; }
		.form .actions { margin-top: 1rem; display: flex; gap: 0.75rem; }
		.empty { text-align: center; padding: 2rem; color: #6b7280; }
		.badge { display: inline-block; padding: 0.15rem 0.6rem; border-radius: 999px; font-size: 0.75rem; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; }
		.badge.ok { background: #dcfce7; color: #166534; }
		.badge.watch { background: #fef3c7; color: #92400e; }
		.badge.alert { background: #fee2e2; color: #991b1b; }
		.badge.none { background: #e5e7eb; color: #374151; }
		.kpi { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 1rem; margin-bottom: 1.5rem; }
		.kpi .card { background: #fff; padding: 1rem 1.25rem; border-radius: 8px; box-shadow: 0 1px 3px rgba(0,0,0,0.08); }
		.kpi .v { font-size: 1.75rem; font-weight: 700; color: #111827; }
		.kpi .l { font-size: 0.8rem; color: #6b7280; margin-top: 0.2rem; }
		.confirm { background: #fff3cd; color: #856404; border: 1px solid #ffeeba; }
		.text-right { text-align: right; }
		.small { font-size: 0.85rem; color: #6b7280; }
		.required::after { content: " *"; color: #dc2626; }
	</style>
</head>
<body>
	<nav class="bar">
		<div class="inner">
			<div class="brand">&#9733; StockManager</div>
			<div class="nav">
				<?php $menu = [
					['url' => '/', 'label' => 'Tableau de bord', 'roles' => ['admin','utilisateur']],
					['url' => '/fournisseurs', 'label' => 'Fournisseurs', 'roles' => ['admin','utilisateur']],
					['url' => '/produits', 'label' => 'Produits', 'roles' => ['admin','utilisateur']],
					['url' => '/entrees', 'label' => 'Entrées de stock', 'roles' => ['admin','utilisateur']],
					['url' => '/sorties', 'label' => 'Sorties de stock', 'roles' => ['admin','utilisateur']],
					['url' => '/stock', 'label' => 'État du stock', 'roles' => ['admin','utilisateur']],
					['url' => '/mouvements', 'label' => 'Mouvements', 'roles' => ['admin','utilisateur']],
					['url' => '/categories', 'label' => 'Catégories', 'roles' => ['admin','utilisateur']],
					['url' => '/profil', 'label' => 'Profil', 'roles' => ['admin','utilisateur']],
				]; ?>
				<?php foreach ($menu as $item): 
					$allowed = $user ? in_array($user['role'], $item['roles']) : false;
					if (!$allowed) continue;
					$isActive = ($active === $item['url']) || ($item['url'] !== '/' && strpos($active, $item['url']) === 0);
				?>
					<a href="<?= htmlspecialchars($item['url']) ?>" class="<?= $isActive ? 'active' : '' ?>"><?= htmlspecialchars($item['label']) ?></a>
				<?php endforeach; ?>
				<?php if ($user): ?>
					<a href="/logout" class="btn ghost" style="padding:0.35rem 0.7rem; font-size:0.85rem;">Déconnexion</a>
					<span class="user"><?= htmlspecialchars($user['nom'] ?? '') ?> (<?= htmlspecialchars($user['role'] ?? '') ?>)</span>
				<?php else: ?>
					<a href="/login" class="btn">Connexion</a>
				<?php endif; ?>
			</div>
		</div>
	</nav>

	<div class="container">
		<?php foreach ($flash as $type => $messages): foreach ($messages as $msg): ?>
			<div class="flash <?= htmlspecialchars($type) ?>"><?= htmlspecialchars($msg) ?></div>
		<?php endforeach; endforeach; ?>

		<?php if (isset($breadcrumb)): ?>
			<nav class="breadcrumb" style="margin-bottom:1rem; font-size:0.85rem; color:#6b7280;">
				<?php foreach ($breadcrumb as $b): ?>
					<?= $b['url'] ? '<a href="'.$b['url'].'">'.htmlspecialchars($b['label']).'</a>' : htmlspecialchars($b['label']) ?>
					<?php if (end($breadcrumb) !== $b): ?> <span style="color:#9ca3af;">›</span> <?php endif; ?>
				<?php endforeach; ?>
			</nav>
		<?php endif; ?>

		<?php if ($title): ?>
			<h1><?= htmlspecialchars($title) ?></h1>
		<?php endif; ?>

		<?= $content ?>
	</div>
</body>
</html>
