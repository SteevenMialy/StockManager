<?php
$user = $user ?? [];
$errors = $errors ?? [];
$flash = $flash ?? null;
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$pageTitle = 'Mon profil';
$breadcrumb = 'Mon profil';
require __DIR__ . '/../partials/admin_shell_start.php';
?>
<div class="row justify-content-center"><div class="col-lg-8"><div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title"><i class="bi bi-person-circle me-2"></i>Mon profil</h3></div>
    <form method="post" action="/profil">
        <div class="card-body">
            <?php if ($flash !== null): ?><div class="alert alert-success" role="status"><i class="bi bi-check-circle me-1"></i><?= $escape((string) $flash['message']) ?></div><?php endif; ?>
            <?php if ($errors !== []): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= $escape((string) $error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
            <input type="hidden" name="csrf_token" value="<?= $escape((string) $csrf_token) ?>">
            <div class="mb-3"><label class="form-label" for="nom">Nom</label><input class="form-control" id="nom" type="text" name="nom" maxlength="100" value="<?= $escape((string) ($user['nom'] ?? '')) ?>" required></div>
            <div class="mb-3"><label class="form-label" for="email">E-mail</label><input class="form-control" id="email" type="email" value="<?= $escape((string) ($user['email'] ?? '')) ?>" disabled></div>
            <div class="mb-3"><label class="form-label" for="role">Rôle</label><input class="form-control" id="role" type="text" value="<?= $escape((string) ($user['role'] ?? '')) ?>" disabled><div class="form-text">Le rôle est géré par l’administrateur.</div></div>
            <hr><h5>Changer le mot de passe (facultatif)</h5>
            <div class="mb-3"><label class="form-label" for="ancien_mot_de_passe">Ancien mot de passe</label><input class="form-control" id="ancien_mot_de_passe" type="password" name="ancien_mot_de_passe" autocomplete="current-password"></div>
            <div class="mb-3"><label class="form-label" for="nouveau_mot_de_passe">Nouveau mot de passe</label><input class="form-control" id="nouveau_mot_de_passe" type="password" name="nouveau_mot_de_passe" minlength="8" autocomplete="new-password"></div>
            <div><label class="form-label" for="confirmation_mot_de_passe">Confirmation</label><input class="form-control" id="confirmation_mot_de_passe" type="password" name="confirmation_mot_de_passe" minlength="8" autocomplete="new-password"></div>
        </div>
        <div class="card-footer"><button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i>Enregistrer les modifications</button></div>
    </form>
</div></div></div>
<?php require __DIR__ . '/../partials/admin_shell_end.php'; ?>
