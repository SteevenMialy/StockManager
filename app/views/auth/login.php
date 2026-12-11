<?php
$error = $error ?? null;
$email = $email ?? '';
$csrfToken = $csrf_token ?? '';
$notice = $notice ?? null;
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Connexion - StockManager</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/app.css">
    <?php $cspNonce = \Flight::get('csp_nonce'); ?>
</head>
<body class="bg-body-tertiary">
<main class="container min-vh-100 d-flex align-items-center justify-content-center">
    <div class="card shadow-sm login-card"><div class="card-body p-4">
        <div class="text-center mb-4"><i class="bi bi-box-seam text-primary display-5"></i><h1 class="h3 mt-2">StockManager</h1><p class="text-secondary">Connectez-vous à votre espace</p></div>
        <?php if ($notice !== null): ?><div class="alert alert-success" role="status"><i class="bi bi-check-circle me-1"></i><?= $escape((string) ($notice['message'] ?? '')) ?></div><?php endif; ?>
        <?php if ($error !== null): ?><div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-circle me-1"></i><?= $escape($error) ?></div><?php endif; ?>
        <form method="post" action="/login">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="mb-3"><label class="form-label" for="email">E-mail</label><input class="form-control" id="email" type="email" name="email" value="<?= $escape($email) ?>" required autocomplete="username"></div>
            <div class="mb-3"><label class="form-label" for="password">Mot de passe</label><input class="form-control" id="password" type="password" name="password" required autocomplete="current-password"><div class="text-end mt-1"><a class="small" href="/mot-de-passe-oublie">Mot de passe oublié ?</a></div></div>
            <div class="mb-3"><label class="form-label" for="demo-account">Compte de démonstration</label><select class="form-select" id="demo-account" data-demo-account><option value="admin" data-email="admin@stockmanager.local" data-password="ChangeMe123!" selected>Administrateur</option><option value="manager" data-email="manager@stockmanager.local" data-password="ChangeMe123!">Gestionnaire</option><option value="user" data-email="user@stockmanager.local" data-password="ChangeMe123!">Utilisateur</option></select><div class="form-text">Sélectionnez un rôle pour remplir les identifiants de test.</div></div>
            <button class="btn btn-primary w-100" type="submit"><i class="bi bi-box-arrow-in-right me-1"></i>Se connecter</button>
        </form>
        <p class="text-center text-secondary mt-3 mb-0">Pas encore de compte ? <a href="/inscription">Créer un compte</a></p>
    </div></div>
</main>
<script nonce="<?= htmlspecialchars((string) $cspNonce, ENT_QUOTES, 'UTF-8') ?>" src="/assets/app.js"></script>
</body>
</html>
