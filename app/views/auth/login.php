<?php
$error = $error ?? null;
$email = $email ?? '';
$csrfToken = $csrf_token ?? '';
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
</head>
<body class="bg-body-tertiary">
<main class="container min-vh-100 d-flex align-items-center justify-content-center">
    <div class="card shadow-sm login-card"><div class="card-body p-4">
        <div class="text-center mb-4"><i class="bi bi-box-seam text-primary display-5"></i><h1 class="h3 mt-2">StockManager</h1><p class="text-secondary">Connectez-vous à votre espace</p></div>
        <?php if ($error !== null): ?><div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-circle me-1"></i><?= $escape($error) ?></div><?php endif; ?>
        <form method="post" action="/login">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="mb-3"><label class="form-label" for="email">E-mail</label><input class="form-control" id="email" type="email" name="email" value="<?= $escape($email) ?>" required autocomplete="username"></div>
            <div class="mb-3"><label class="form-label" for="password">Mot de passe</label><input class="form-control" id="password" type="password" name="password" required autocomplete="current-password"></div>
            <button class="btn btn-primary w-100" type="submit"><i class="bi bi-box-arrow-in-right me-1"></i>Se connecter</button>
        </form>
    </div></div>
</main>
</body>
</html>
