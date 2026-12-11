<?php
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$currentUser = $_SESSION['user'] ?? null;
$isActive = static function (string $path) use ($currentPath): string {
    return $currentPath === $path || ($path !== '/' && strpos($currentPath, $path . '/') === 0) ? ' aria-current="page"' : '';
};
?>
<nav aria-label="Navigation principale">
    <a href="/"<?= $isActive('/') ?>>Accueil</a>
    <?php if ($currentUser !== null): ?>
        <a href="/dashboard"<?= $isActive('/dashboard') ?>>Tableau de bord</a>
        <a href="/categories"<?= $isActive('/categories') ?>>Catégories</a>
        <?php if (($currentUser['role'] ?? '') === 'admin'): ?>
            <a href="/admin"<?= $isActive('/admin') ?>>Administration</a>
        <?php endif; ?>
        <span>Connecté : <?= htmlspecialchars((string) $currentUser['nom'], ENT_QUOTES, 'UTF-8') ?></span>
        <form class="d-inline" method="post" action="/logout">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(\app\utils\Csrf::token(), ENT_QUOTES, 'UTF-8') ?>">
            <button type="submit">Se déconnecter</button>
        </form>
    <?php else: ?>
        <a href="/login"<?= $isActive('/login') ?>>Se connecter</a>
    <?php endif; ?>
</nav>
