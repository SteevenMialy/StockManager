<?php
$pageTitle = 'Accès interdit';
$breadcrumb = 'Accès interdit';
$message = $message ?? 'Vous n’avez pas les droits nécessaires pour accéder à cette page.';
require __DIR__ . '/../partials/admin_shell_start.php';
?>
<div class="row justify-content-center"><div class="col-lg-6"><div class="card card-danger card-outline"><div class="card-body text-center py-5"><i class="bi bi-shield-lock text-danger display-3"></i><h2 class="mt-3">Accès interdit</h2><p class="text-secondary"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p><a class="btn btn-primary" href="/"><i class="bi bi-house me-1"></i>Retour à l’accueil</a></div></div></div></div>
<?php require __DIR__ . '/../partials/admin_shell_end.php'; ?>
