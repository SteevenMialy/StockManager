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
</head>
<body>
    <main>
        <h1>Connexion à StockManager</h1>
        <?php if ($error !== null): ?>
            <p role="alert"><?= $escape($error) ?></p>
        <?php endif; ?>
        <form method="post" action="/login">
            <input type="hidden" name="csrf_token" value="<?= $escape($csrfToken) ?>">
            <p>
                <label for="email">E-mail</label>
                <input id="email" type="email" name="email" value="<?= $escape($email) ?>" required autocomplete="username">
            </p>
            <p>
                <label for="password">Mot de passe</label>
                <input id="password" type="password" name="password" required autocomplete="current-password">
            </p>
            <button type="submit">Se connecter</button>
        </form>
    </main>
</body>
</html>
