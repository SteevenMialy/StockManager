<?php
$success = $success ?? false;
$message = $message ?? '';
$isLoggedIn = $isLoggedIn ?? false;
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Le jeton est dans l'URL : il ne doit pas fuiter dans l'en-tête Referer. -->
    <meta name="referrer" content="no-referrer">
    <title>Vérification de l'adresse e-mail - StockManager</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="bg-body-tertiary">
<main class="container min-vh-100 d-flex align-items-center justify-content-center">
    <div class="card shadow-sm login-card"><div class="card-body p-4">
        <div class="text-center mb-4"><i class="bi <?= $success ? 'bi-envelope-check text-success' : 'bi-envelope-x text-danger' ?> display-5"></i><h1 class="h3 mt-2">Vérification de l'adresse e-mail</h1></div>
        <div class="alert alert-<?= $success ? 'success' : 'danger' ?>" role="<?= $success ? 'status' : 'alert' ?>">
            <i class="bi <?= $success ? 'bi-check-circle' : 'bi-exclamation-circle' ?> me-1"></i><?= $escape($message) ?>
        </div>
        <?php if ($isLoggedIn): ?>
            <a class="btn btn-primary w-100" href="/profil"><i class="bi bi-person-circle me-1"></i>Aller à mon profil</a>
        <?php else: ?>
            <a class="btn btn-primary w-100" href="/login"><i class="bi bi-box-arrow-in-right me-1"></i>Se connecter</a>
        <?php endif; ?>
    </div></div>
</main>
</body>
</html>
