<?php
$user = $user ?? [];
$errors = $errors ?? [];
$flash = $flash ?? null;
$newEmail = $newEmail ?? '';
$isVerified = ($user['email_verified_at'] ?? null) !== null;
$pendingEmail = $user['email_en_attente'] ?? null;
$preferences = $preferences ?? ['langue' => 'fr', 'notifications' => true];
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$pageTitle = t('profile.title');
$breadcrumb = t('profile.title');
require __DIR__ . '/../partials/admin_shell_start.php';
?>
<div class="row justify-content-center"><div class="col-lg-8"><div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title"><i class="bi bi-person-circle me-2"></i><?= $escape(t('profile.title')) ?></h3></div>
    <form method="post" action="/profil">
        <div class="card-body">
            <?php if ($flash !== null): ?><?php $flashType = in_array($flash['type'] ?? '', ['success', 'warning', 'danger'], true) ? $flash['type'] : 'success'; ?><div class="alert alert-<?= $flashType ?>" role="status"><i class="bi <?= $flashType === 'success' ? 'bi-check-circle' : 'bi-exclamation-triangle' ?> me-1"></i><?= $escape((string) $flash['message']) ?></div><?php endif; ?>
            <?php if ($errors !== []): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= $escape((string) $error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
            <input type="hidden" name="csrf_token" value="<?= $escape((string) $csrf_token) ?>">
            <div class="mb-3"><label class="form-label" for="nom"><?= $escape(t('profile.name')) ?></label><input class="form-control" id="nom" type="text" name="nom" maxlength="100" value="<?= $escape((string) ($user['nom'] ?? '')) ?>" required></div>
            <div class="mb-3"><label class="form-label" for="email"><?= $escape(t('profile.email')) ?></label><input class="form-control" id="email" type="email" value="<?= $escape((string) ($user['email'] ?? '')) ?>" disabled>
                <div class="form-text"><?php if ($isVerified): ?><span class="text-success"><i class="bi bi-patch-check me-1"></i><?= $escape(t('profile.email_verified')) ?></span><?php else: ?><span class="text-danger"><i class="bi bi-exclamation-triangle me-1"></i><?= $escape(t('profile.email_unverified')) ?></span><?php endif; ?> · <?= $escape(t('profile.email_change_hint')) ?></div></div>
            <div class="mb-3"><label class="form-label" for="role"><?= $escape(t('profile.role')) ?></label><input class="form-control" id="role" type="text" value="<?= $escape((string) ($user['role'] ?? '')) ?>" disabled><div class="form-text"><?= $escape(t('profile.role_hint')) ?></div></div>
            <hr><h5><?= $escape(t('profile.password_title')) ?></h5>
            <div class="mb-3"><label class="form-label" for="ancien_mot_de_passe"><?= $escape(t('profile.old_password')) ?></label><input class="form-control" id="ancien_mot_de_passe" type="password" name="ancien_mot_de_passe" autocomplete="current-password"></div>
            <div class="mb-3"><label class="form-label" for="nouveau_mot_de_passe"><?= $escape(t('profile.new_password')) ?></label><input class="form-control" id="nouveau_mot_de_passe" type="password" name="nouveau_mot_de_passe" minlength="8" autocomplete="new-password"></div>
            <div><label class="form-label" for="confirmation_mot_de_passe"><?= $escape(t('profile.confirm_password')) ?></label><input class="form-control" id="confirmation_mot_de_passe" type="password" name="confirmation_mot_de_passe" minlength="8" autocomplete="new-password"></div>
        </div>
        <div class="card-footer"><button class="btn btn-primary" type="submit"><i class="bi bi-save me-1"></i><?= $escape(t('profile.save')) ?></button></div>
    </form>
</div>

<div class="card card-outline card-info mt-4" id="preferences">
    <div class="card-header"><h3 class="card-title"><i class="bi bi-sliders me-2"></i><?= $escape(t('prefs.title')) ?></h3></div>
    <form method="post" action="/profil/preferences">
        <div class="card-body">
            <input type="hidden" name="csrf_token" value="<?= $escape((string) $csrf_token) ?>">
            <div class="mb-3"><label class="form-label" for="langue"><?= $escape(t('prefs.language')) ?></label>
                <select class="form-select" id="langue" name="langue">
                    <?php foreach (\app\utils\Lang::SUPPORTED as $code => $label): ?>
                        <option value="<?= $escape($code) ?>" lang="<?= $escape($code) ?>"<?= $preferences['langue'] === $code ? ' selected' : '' ?>><?= $escape($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="notifications" name="notifications" value="1"<?= $preferences['notifications'] ? ' checked' : '' ?>>
                <label class="form-check-label" for="notifications"><?= $escape(t('prefs.notifications')) ?></label>
                <div class="form-text"><?= $escape(t('prefs.notifications_hint')) ?></div>
            </div>
        </div>
        <div class="card-footer"><button class="btn btn-info" type="submit"><i class="bi bi-check2-circle me-1"></i><?= $escape(t('prefs.save')) ?></button></div>
    </form>
</div>

<div class="card card-outline card-secondary mt-4" id="adresse-email">
    <div class="card-header"><h3 class="card-title"><i class="bi bi-envelope me-2"></i>Adresse e-mail</h3></div>
    <div class="card-body">
        <?php if (!$isVerified): ?>
            <div class="alert alert-warning" role="status">
                <p class="mb-2"><i class="bi bi-exclamation-triangle me-1"></i>Votre adresse <strong><?= $escape((string) ($user['email'] ?? '')) ?></strong> n'est pas encore vérifiée. Ouvrez le lien reçu par e-mail. En attendant, vous pouvez consulter l'application, mais pas enregistrer d'action (commande, modification…).</p>
                <form method="post" action="/verifier-email/renvoyer" class="m-0">
                    <input type="hidden" name="csrf_token" value="<?= $escape((string) $csrf_token) ?>">
                    <button class="btn btn-warning btn-sm" type="submit"><i class="bi bi-send me-1"></i>Renvoyer le lien</button>
                </form>
            </div>
        <?php elseif ($pendingEmail !== null): ?>
            <div class="alert alert-info" role="status">
                <p class="mb-2"><i class="bi bi-hourglass-split me-1"></i>Changement en attente vers <strong><?= $escape((string) $pendingEmail) ?></strong>. Votre adresse actuelle reste utilisée tant que la nouvelle n'est pas confirmée par le lien envoyé.</p>
                <div class="d-flex flex-wrap gap-2">
                    <form method="post" action="/verifier-email/renvoyer" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?= $escape((string) $csrf_token) ?>">
                        <button class="btn btn-outline-primary btn-sm" type="submit"><i class="bi bi-send me-1"></i>Renvoyer le lien</button>
                    </form>
                    <form method="post" action="/profil/email/annuler" class="m-0">
                        <input type="hidden" name="csrf_token" value="<?= $escape((string) $csrf_token) ?>">
                        <button class="btn btn-outline-secondary btn-sm" type="submit"><i class="bi bi-x-circle me-1"></i>Annuler le changement</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($isVerified): ?>
            <form method="post" action="/profil/email">
                <input type="hidden" name="csrf_token" value="<?= $escape((string) $csrf_token) ?>">
                <div class="mb-3"><label class="form-label" for="nouvel_email">Nouvelle adresse e-mail</label><input class="form-control" id="nouvel_email" type="email" name="nouvel_email" maxlength="254" value="<?= $escape($newEmail) ?>" required autocomplete="email"></div>
                <div class="mb-3"><label class="form-label" for="mot_de_passe_actuel">Mot de passe actuel</label><input class="form-control" id="mot_de_passe_actuel" type="password" name="mot_de_passe_actuel" required autocomplete="current-password"><div class="form-text">Demandé pour confirmer que c'est bien vous.</div></div>
                <button class="btn btn-outline-primary" type="submit"><i class="bi bi-envelope-arrow-up me-1"></i>Changer d'adresse</button>
            </form>
        <?php endif; ?>
    </div>
</div>
</div></div>
<?php require __DIR__ . '/../partials/admin_shell_end.php'; ?>
