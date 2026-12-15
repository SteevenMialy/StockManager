<?php
$name = $name ?? '';
$email = $email ?? '';
$errors = $errors ?? [];
$csrfToken = $csrf_token ?? '';
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$cspNonce = \Flight::get('csp_nonce');
?>
<!doctype html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Inscription - StockManager</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.13.2/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="/assets/app.css">
</head>
<body class="bg-body-tertiary">
<main class="container min-vh-100 d-flex align-items-center justify-content-center py-4">
    <div class="card shadow-sm login-card"><div class="card-body p-4">
        <div class="text-center mb-4"><i class="bi bi-box-seam text-primary display-5"></i><h1 class="h3 mt-2">Créer un compte visiteur</h1><p class="text-secondary">Inscrivez-vous pour consulter la boutique et passer vos commandes.</p></div>
        <?php if ($errors !== []): ?>
            <div class="alert alert-danger" role="alert">
                <ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= $escape((string) $error) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>
        <form method="post" action="/inscription">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <div class="mb-3"><label class="form-label" for="nom">Nom</label><input class="form-control" id="nom" type="text" name="nom" value="<?= $escape($name) ?>" maxlength="100" required autocomplete="name"></div>
            <div class="mb-3"><label class="form-label" for="email">E-mail</label><input class="form-control" id="email" type="email" name="email" value="<?= $escape($email) ?>" maxlength="254" required autocomplete="email"></div>
            <div class="mb-3"><label class="form-label" for="password">Mot de passe</label><input class="form-control" id="password" type="password" name="password" minlength="8" maxlength="72" required autocomplete="new-password"><div class="form-text">8 caractères minimum.</div></div>
            <div class="mb-3"><label class="form-label" for="password_confirmation">Confirmer le mot de passe</label><input class="form-control" id="password_confirmation" type="password" name="password_confirmation" minlength="8" maxlength="72" required autocomplete="new-password"></div>
            <button class="btn btn-primary w-100" type="submit"><i class="bi bi-person-plus me-1"></i>Créer mon compte</button>
        </form>
        <p class="text-center text-secondary mt-3 mb-0">Vous avez déjà un compte ? <a href="/login">Se connecter</a></p>
    </div></div>
</main>
<script nonce="<?= htmlspecialchars((string) $cspNonce, ENT_QUOTES, 'UTF-8') ?>" src="/assets/app.js"></script>
</body>
</html>
