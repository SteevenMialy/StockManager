<?php
$token = $token ?? '';
$tokenError = $tokenError ?? null;
$errors = $errors ?? [];
$csrfToken = $csrf_token ?? '';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <!-- Le jeton est dans l'URL : il ne doit pas fuiter dans l'en-tête Referer. -->
    <meta name="referrer" content="no-referrer">
    <title>Nouveau mot de passe - StockManager</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="bg-body-tertiary">
<main class="container min-vh-100 d-flex align-items-center justify-content-center">
    <div class="card shadow-sm login-card"><div class="card-body p-4">
        <div class="text-center mb-4"><i class="bi bi-shield-lock text-primary display-5"></i><h1 class="h3 mt-2">Nouveau mot de passe</h1></div>
        <?php if ($tokenError !== null): ?>
            <div class="alert alert-danger" role="alert"><i class="bi bi-exclamation-circle me-1"></i><?= $escape($tokenError) ?></div>
            <a class="btn btn-primary w-100" href="/mot-de-passe-oublie"><i class="bi bi-arrow-repeat me-1"></i>Faire une nouvelle demande</a>
        <?php else: ?>
            <?php if ($errors !== []): ?>
                <div class="alert alert-danger" role="alert">
                    <ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= $escape((string) $error) ?></li><?php endforeach; ?></ul>
                </div>
            <?php endif; ?>
            <form method="post" action="/reinitialiser/<?= $escape($token) ?>">
                <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
                <div class="mb-3"><label class="form-label" for="password">Nouveau mot de passe</label><input class="form-control" id="password" type="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password"><div class="form-text">8 caractères minimum.</div></div>
                <div class="mb-3"><label class="form-label" for="password_confirmation">Confirmer le mot de passe</label><input class="form-control" id="password_confirmation" type="password" name="password_confirmation" minlength="8" maxlength="72" required autocomplete="new-password"></div>
                <button class="btn btn-primary w-100" type="submit"><i class="bi bi-check-lg me-1"></i>Enregistrer le mot de passe</button>
            </form>
        <?php endif; ?>
        <p class="text-center text-secondary mt-3 mb-0"><a href="/login">Retour à la connexion</a></p>
    </div></div>
</main>
</body>
</html>
