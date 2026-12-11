<?php
$pageTitle = $title ?? 'StockManager';
$breadcrumb = $breadcrumb ?? $pageTitle;
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
require __DIR__ . '/partials/admin_shell_start.php';
?>
<div class="stock-content">
	<?php foreach (($flash ?? []) as $type => $messages): ?>
		<?php foreach ($messages as $message): ?>
			<div class="alert alert-<?= $escape($type === 'success' ? 'success' : ($type === 'error' ? 'danger' : 'info')) ?> alert-dismissible fade show" role="status">
				<?= $escape((string) $message) ?>
				<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Fermer"></button>
			</div>
		<?php endforeach; ?>
	<?php endforeach; ?>
	<?= $content ?>
</div>
<?php require __DIR__ . '/partials/admin_shell_end.php'; ?>
