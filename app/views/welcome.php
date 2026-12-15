<?php
$pageTitle = $pageTitle ?? 'Administration';
$breadcrumb = $breadcrumb ?? $pageTitle;
$message = $message ?? 'Bienvenue dans StockManager.';
require __DIR__ . '/partials/admin_shell_start.php';
?>
<div class="card"><div class="card-body"><div class="d-flex align-items-center gap-3"><i class="bi bi-check-circle-fill text-success fs-1"></i><div><h4 class="mb-1"><?= htmlspecialchars((string) $message, ENT_QUOTES, 'UTF-8') ?></h4><p class="text-secondary mb-0">Utilisez le menu pour gérer votre stock.</p></div></div></div></div>
<?php require __DIR__ . '/partials/admin_shell_end.php'; ?>
