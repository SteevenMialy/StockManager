<?php
$category = $category ?? [];
$errors = $errors ?? [];
$escape = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
$id = $category['id'] ?? null;
$action = $id === null ? '/categories' : '/categories/' . (int) $id;
$pageTitle = $title ?? 'Categorie';
$breadcrumb = $pageTitle;
require __DIR__ . '/../partials/admin_shell_start.php';
?>
<div class="row justify-content-center"><div class="col-lg-8"><div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title"><i class="bi bi-tag me-2"></i><?= $escape((string) $pageTitle) ?></h3></div>
    <form method="post" action="<?= $escape($action) ?>">
        <div class="card-body">
            <?php if ($errors !== []): ?><div class="alert alert-danger" role="alert"><ul class="mb-0"><?php foreach ($errors as $error): ?><li><?= $escape((string) $error) ?></li><?php endforeach; ?></ul></div><?php endif; ?>
            <input type="hidden" name="csrf_token" value="<?= $escape((string) $csrf_token) ?>">
            <div class="mb-3"><label class="form-label" for="nom">Nom</label><input class="form-control" id="nom" type="text" name="nom" maxlength="100" value="<?= $escape((string) ($category['nom'] ?? '')) ?>" required autofocus></div>
            <div class="form-check"><input class="form-check-input" id="actif" type="checkbox" name="actif" value="1"<?= (int) ($category['actif'] ?? 1) === 1 ? ' checked' : '' ?>><label class="form-check-label" for="actif">Catégorie active</label></div>
        </div>
        <div class="card-footer d-flex gap-2"><button class="btn btn-primary" type="submit"><i class="bi bi-check-lg me-1"></i>Enregistrer</button><a class="btn btn-outline-secondary" href="/categories">Annuler</a></div>
    </form>
</div></div></div>
<?php require __DIR__ . '/../partials/admin_shell_end.php'; ?>
