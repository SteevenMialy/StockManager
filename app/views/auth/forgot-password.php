<?php
$error = $error ?? null;
$notice = $notice ?? null;
$email = $email ?? '';
$csrfToken = $csrf_token ?? '';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Mot de passe oublié - StockManager</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="bg-body-tertiary">
<main class="container min-vh-100 d-flex align-items-center justify-content-center">
    <div class="card shadow-sm login-card"><div class="card-body p-4">
        <div class="text-center mb-4"><i class="bi bi-key text-primary display-5"></i><h1 class="h3 mt-2">Mot de passe oublié</h1><p class="text-secondary">Saisissez l'adresse e-mail de votre compte pour recevoir un lien de réinitialisation.</p></div>
        <?php if ($notice !== null): ?><div class="alert alert-success" role="status"><i class="bi bi-envelope-check me-1"></i><?= $escape($notice) ?></div><?php endif; ?>
        <?php if ($error !== null): ?><div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-circle me-1"></i><?= $escape($error) ?></div><?php endif; ?>
        <form method="post" action="/mot-de-passe-oublie">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="mb-3"><label class="form-label" for="email">E-mail</label><input class="form-control" id="email" type="email" name="email" value="<?= $escape($email) ?>" maxlength="254" required autocomplete="email"></div>
            <button class="btn btn-primary w-100" type="submit"><i class="bi bi-send me-1"></i>Envoyer le lien</button>
        </form>
        <p class="text-center text-secondary mt-3 mb-0"><a href="/login">Retour à la connexion</a></p>
    </div></div>
</main>
</body>
</html>
